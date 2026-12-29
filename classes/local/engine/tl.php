<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * TL, the small language of the programs under test.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Twin of filter_testlab/engine/tl: the same parser, interpreter, limits and error codes.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tl {
    /** Most steps of one run. */
    public const MAX_STEPS = 20000;

    /** Deepest chain of calls. */
    public const MAX_CALLS = 50;

    /** Largest array. */
    public const MAX_ITEMS = 1000;

    /** Deepest nesting of the source. */
    private const MAX_NESTING = 100;

    /** Reserved words. */
    private const KEYWORDS = ['fn', 'let', 'if', 'else', 'while', 'return', 'len'];

    /** One token at the offset. */
    private const TOKEN = '~\G(?:([ \t\r\n]+|//[^\n]*)|([0-9]+)|([A-Za-z_][A-Za-z0-9_]*)'
        . '|(==|!=|<=|>=|&&|\|\||[-+*/%<>!=(){}[\],;]))~';

    /** Binary operators from the weakest level to the strongest. */
    private const LEVELS = [['||'], ['&&'], ['==', '!='], ['<', '<=', '>', '>='], ['+', '-'], ['*', '/', '%']];

    /** @var array[] Tokens being parsed. */
    private array $tokens = [];

    /** @var int Next token. */
    private int $position = 0;

    /** @var int Nesting of the parser. */
    private int $depth = 0;

    /** @var array Functions of the running program by name. */
    private array $functions = [];

    /** @var int Steps of the run. */
    private int $steps = 0;

    /** @var int Calls that have not returned. */
    private int $calls = 0;

    /** @var array|null Keys of what the run covers, null when it is not asked for. */
    private ?array $hits = null;

    /** @var array|null Per-decision condition evaluations for MC/DC, null when not asked for. */
    private ?array $evals = null;

    /** @var array[] Stack of condition maps for nested decision evaluations. */
    private array $condstack = [];

    /** @var array The line that last set each variable of the running call. */
    private array $defs = [];

    /** @var array|null Decisions of the function under test, null once a loop ran twice. */
    private ?array $path = [];

    /**
     * Parse a program. The first function is the one under test.
     *
     * @param string $source
     * @return array with the keys program (array or null) and error (array of code and line, or null)
     */
    public static function parse(string $source): array {
        try {
            $parser = new self();
            $parser->tokenize($source);
            $program = $parser->functions_of_tokens();
            $byname = array_column($program, null, 'name');
            foreach ($program as $function) {
                self::check_calls($function['body'], $byname);
            }
            return ['program' => $program, 'error' => null];
        } catch (tl_error $e) {
            return ['program' => null, 'error' => ['code' => $e->tlcode, 'line' => $e->tlline]];
        }
    }

    /**
     * Run the first function of a program.
     *
     * @param array $program from parse()
     * @param int[] $args one signed 32-bit integer for every parameter
     * @param array|null $hits when an array, gets the keys of what the run covers as its keys; the program must then
     *     come from coverage::analyse()
     * @param array|null $evals when an array, receives the different evaluations of each decision for MC/DC, each one once
     * @return string the outcome: the value in JSON, or error:code
     */
    public static function run(array $program, array $args, ?array &$hits = null, ?array &$evals = null): string {
        $machine = new self();
        $machine->hits = $hits;
        $machine->evals = $evals;
        $machine->functions = array_column($program, null, 'name');
        try {
            if (count($args) !== count($program[0]['params'])) {
                throw new tl_error('arguments');
            }
            $result = json_encode($machine->call($program[0], array_values($args)));
            if ($machine->hits !== null && $machine->path !== null) {
                $machine->hits['p' . coverage::path_key($machine->path)] = true;
            }
        } catch (tl_error $e) {
            $result = 'error:' . $e->tlcode;
        }
        $hits = $machine->hits;
        $evals = $machine->evals;
        return $result;
    }

    /**
     * Split the source into tokens.
     *
     * @param string $source
     */
    private function tokenize(string $source): void {
        $line = 1;
        $offset = 0;
        $length = strlen($source);
        while ($offset < $length) {
            if (!preg_match(self::TOKEN, $source, $match, 0, $offset)) {
                throw new tl_error('syntax', $line);
            }
            $text = $match[0];
            $offset += strlen($text);
            if (($match[1] ?? '') !== '') {
                $line += substr_count($text, "\n");
                continue;
            }
            $type = 'symbol';
            if (($match[2] ?? '') !== '') {
                $type = 'number';
            } else if (($match[3] ?? '') !== '') {
                $type = in_array($text, self::KEYWORDS, true) ? 'keyword' : 'name';
            }
            $this->tokens[] = ['type' => $type, 'text' => $text, 'line' => $line];
        }
        $this->tokens[] = ['type' => 'end', 'text' => '', 'line' => $line];
    }

    /**
     * The next token without taking it.
     *
     * @return array
     */
    private function peek(): array {
        return $this->tokens[min($this->position, count($this->tokens) - 1)];
    }

    /**
     * Stop parsing.
     *
     * @param string $code
     * @return never
     */
    private function stop(string $code = 'syntax'): never {
        throw new tl_error($code, $this->peek()['line']);
    }

    /**
     * Whether the next token is a keyword or symbol.
     *
     * @param string $text
     * @return bool
     */
    private function is(string $text): bool {
        $token = $this->peek();
        return $token['type'] !== 'number' && $token['type'] !== 'name' && $token['text'] === $text;
    }

    /**
     * Take the next token when it is the expected one.
     *
     * @param string $text
     * @return bool
     */
    private function accept(string $text): bool {
        if (!$this->is($text)) {
            return false;
        }
        $this->position++;
        return true;
    }

    /**
     * The next token must be this one.
     *
     * @param string $text
     */
    private function expect(string $text): void {
        if (!$this->accept($text)) {
            $this->stop();
        }
    }

    /**
     * The next token must be a name.
     *
     * @return string
     */
    private function name(): string {
        if ($this->peek()['type'] !== 'name') {
            $this->stop();
        }
        return $this->tokens[$this->position++]['text'];
    }

    /**
     * Parse one level deeper.
     *
     * @param callable $parse
     * @return array
     */
    private function nested(callable $parse): array {
        if (++$this->depth > self::MAX_NESTING) {
            $this->stop();
        }
        $node = $parse();
        $this->depth--;
        return $node;
    }

    /**
     * Expressions up to a closing token.
     *
     * @param string $close
     * @return array
     */
    private function items(string $close): array {
        $items = [];
        if (!$this->accept($close)) {
            do {
                $items[] = $this->expression();
            } while ($this->accept(','));
            $this->expect($close);
        }
        return $items;
    }

    /**
     * A number, variable, call, len, array or parenthesised expression.
     *
     * @return array
     */
    private function primary(): array {
        $token = $this->peek();
        $line = $token['line'];
        if ($token['type'] === 'number') {
            if ((float) $token['text'] > fixed::MAX) {
                $this->stop();
            }
            $this->position++;
            return ['t' => 'num', 'value' => (int) $token['text'], 'line' => $line];
        }
        if ($token['type'] === 'name') {
            $this->position++;
            return $this->accept('(')
                ? ['t' => 'call', 'name' => $token['text'], 'args' => $this->items(')'), 'line' => $line]
                : ['t' => 'var', 'name' => $token['text'], 'line' => $line];
        }
        if ($this->accept('len')) {
            $this->expect('(');
            $of = $this->expression();
            $this->expect(')');
            return ['t' => 'len', 'of' => $of, 'line' => $line];
        }
        if ($this->accept('[')) {
            return ['t' => 'arr', 'items' => $this->items(']'), 'line' => $line];
        }
        $this->expect('(');
        $inner = $this->expression();
        $this->expect(')');
        return $inner;
    }

    /**
     * Unary operators and indexing.
     *
     * @return array
     */
    private function unary(): array {
        return $this->nested(function () {
            $line = $this->peek()['line'];
            if ($this->accept('-')) {
                return ['t' => 'neg', 'of' => $this->unary(), 'line' => $line];
            }
            if ($this->accept('!')) {
                return ['t' => 'not', 'of' => $this->unary(), 'line' => $line];
            }
            $node = $this->primary();
            $indexes = 0;
            while ($this->is('[')) {
                if (++$indexes > self::MAX_NESTING) {
                    $this->stop();
                }
                $this->position++;
                $at = $this->expression();
                $this->expect(']');
                $node = ['t' => 'idx', 'of' => $node, 'at' => $at, 'line' => $line];
            }
            return $node;
        });
    }

    /**
     * The binary operators of one level and of the stronger ones.
     *
     * @param int $level
     * @return array
     */
    private function binary(int $level): array {
        if ($level === count(self::LEVELS)) {
            return $this->unary();
        }
        $node = $this->binary($level + 1);
        $count = 0;
        while (array_filter(self::LEVELS[$level], fn($op) => $this->is($op))) {
            // A long chain makes a deep tree.
            if (++$count > self::MAX_NESTING) {
                $this->stop();
            }
            $token = $this->tokens[$this->position++];
            $right = $this->binary($level + 1);
            $node = ['t' => 'bin', 'op' => $token['text'], 'left' => $node, 'right' => $right, 'line' => $token['line']];
        }
        return $node;
    }

    /**
     * An expression.
     *
     * @return array
     */
    private function expression(): array {
        return $this->nested(fn() => $this->binary(0));
    }

    /**
     * An expression in parentheses.
     *
     * @return array
     */
    private function condition(): array {
        $this->expect('(');
        $node = $this->expression();
        $this->expect(')');
        return $node;
    }

    /**
     * Statements in braces.
     *
     * @return array
     */
    private function block(): array {
        return $this->nested(function () {
            $this->expect('{');
            $statements = [];
            while (!$this->accept('}')) {
                $statements[] = $this->statement();
            }
            return $statements;
        });
    }

    /**
     * The rest of an if statement.
     *
     * @param int $line
     * @return array
     */
    private function if_statement(int $line): array {
        return $this->nested(function () use ($line) {
            $cond = $this->condition();
            $then = $this->block();
            $other = null;
            if ($this->accept('else')) {
                $at = $this->peek()['line'];
                $other = $this->accept('if') ? [$this->if_statement($at)] : $this->block();
            }
            return ['t' => 'if', 'cond' => $cond, 'then' => $then, 'other' => $other, 'line' => $line];
        });
    }

    /**
     * One statement.
     *
     * @return array
     */
    private function statement(): array {
        $line = $this->peek()['line'];
        if ($this->accept('if')) {
            return $this->if_statement($line);
        }
        if ($this->accept('while')) {
            $cond = $this->condition();
            return ['t' => 'while', 'cond' => $cond, 'body' => $this->block(), 'line' => $line];
        }
        if ($this->accept('return')) {
            $node = ['t' => 'ret', 'value' => $this->expression(), 'line' => $line];
        } else if ($this->accept('let')) {
            $target = $this->name();
            $this->expect('=');
            $node = ['t' => 'let', 'name' => $target, 'value' => $this->expression(), 'line' => $line];
        } else {
            $target = $this->name();
            if ($this->accept('[')) {
                $at = $this->expression();
                $this->expect(']');
                $this->expect('=');
                $node = ['t' => 'seti', 'name' => $target, 'at' => $at, 'value' => $this->expression(), 'line' => $line];
            } else {
                $this->expect('=');
                $node = ['t' => 'set', 'name' => $target, 'value' => $this->expression(), 'line' => $line];
            }
        }
        $this->expect(';');
        return $node;
    }

    /**
     * The functions of the program.
     *
     * @return array
     */
    private function functions_of_tokens(): array {
        $functions = [];
        do {
            $line = $this->peek()['line'];
            $this->expect('fn');
            $own = $this->name();
            $this->expect('(');
            $params = [];
            if (!$this->accept(')')) {
                do {
                    $params[] = $this->name();
                } while ($this->accept(','));
                $this->expect(')');
            }
            if (in_array($own, array_column($functions, 'name'), true) || count(array_unique($params)) !== count($params)) {
                throw new tl_error('duplicate', $line);
            }
            $functions[] = ['name' => $own, 'params' => $params, 'body' => $this->block(), 'line' => $line];
        } while ($this->peek()['type'] !== 'end');
        return $functions;
    }

    /**
     * Check that every call names a function of the program with the right number of arguments.
     *
     * @param mixed $node any part of the tree
     * @param array $byname
     */
    private static function check_calls($node, array $byname): void {
        if (!is_array($node)) {
            return;
        }
        if (($node['t'] ?? null) === 'call') {
            if (!isset($byname[$node['name']])) {
                throw new tl_error('unknown_function', $node['line']);
            }
            if (count($byname[$node['name']]['params']) !== count($node['args'])) {
                throw new tl_error('arguments', $node['line']);
            }
        }
        foreach ($node as $value) {
            self::check_calls($value, $byname);
        }
    }

    /**
     * Count a step.
     */
    private function tick(): void {
        if (++$this->steps > self::MAX_STEPS) {
            throw new tl_error('step_limit');
        }
    }

    /**
     * A value that must be a number.
     *
     * @param mixed $value
     * @return int
     */
    private static function int($value): int {
        return is_int($value) ? $value : throw new tl_error('type');
    }

    /**
     * A value that must be an array.
     *
     * @param mixed $value
     * @return array
     */
    private static function arr($value): array {
        return is_array($value) ? $value : throw new tl_error('type');
    }

    /**
     * A variable that must have a value.
     *
     * @param array $scope
     * @param string $name
     * @return int|array
     */
    private static function lookup(array $scope, string $name) {
        return $scope[$name] ?? throw new tl_error('unknown_name');
    }

    /**
     * An index that must be inside the array.
     *
     * @param array $items
     * @param int $at
     * @return int
     */
    private static function index(array $items, int $at): int {
        return $at >= 0 && $at < count($items) ? $at : throw new tl_error('index');
    }

    /**
     * Note one covered item.
     *
     * @param string $key
     */
    private function hit(string $key): void {
        if ($this->hits !== null) {
            $this->hits[$key] = true;
        }
    }

    /**
     * Note that a variable was read.
     *
     * @param string $name
     * @param int $line
     */
    private function used(string $name, int $line): void {
        if ($this->hits !== null) {
            $this->hits["d$name:{$this->defs[$name]}:$line"] = true;
        }
    }

    /**
     * Note the outcome of a decision.
     *
     * @param array $node if or while
     * @param int $value of its condition
     */
    private function decide(array $node, int $value): void {
        if ($this->hits !== null) {
            $this->hit('b' . $node['s'] . ($value ? 'T' : 'F'));
            if ($this->path !== null && $this->calls === 1) {
                $this->path[] = ['s' => $node['s'], 'value' => (bool) $value];
            }
        }
    }

    /**
     * Give a variable its value.
     *
     * @param array $node
     * @param array $scope
     * @param int|array $value
     */
    private function assign(array $node, array &$scope, $value): void {
        $scope[$node['name']] = $value;
        $this->defs[$node['name']] = $node['line'];
    }

    /**
     * The value of an expression, noted when it is a condition.
     *
     * @param array $node
     * @param array $scope
     * @return int|array
     */
    private function evaluate(array $node, array &$scope) {
        $value = $this->compute($node, $scope);
        if (isset($node['c']) && is_int($value)) {
            $this->hit('k' . $node['c'] . ($value ? 'T' : 'F'));
            $depth = count($this->condstack);
            if ($depth > 0) {
                $this->condstack[$depth - 1][$node['c']] = (bool) $value;
            }
        }
        return $value;
    }

    /**
     * Evaluate a decision condition and record its atomic condition values when MC/DC is requested.
     *
     * @param array $node if or while
     * @param array $scope
     * @return int
     */
    private function eval_decision(array $node, array &$scope): int {
        if ($this->evals === null) {
            return self::int($this->evaluate($node['cond'], $scope));
        }
        $this->condstack[] = [];
        try {
            $yes = self::int($this->evaluate($node['cond'], $scope));
            $conds = array_pop($this->condstack);
            $key = $node['s'] . ':' . (int) (bool) $yes . ':' . json_encode($conds, JSON_FORCE_OBJECT);
            $this->evals[$key] ??= ['s' => $node['s'], 'out' => (bool) $yes, 'conds' => $conds];
            return $yes;
        } catch (\Throwable $e) {
            array_pop($this->condstack);
            throw $e;
        }
    }

    /**
     * Work out the value of an expression.
     *
     * @param array $node
     * @param array $scope
     * @return int|array
     */
    private function compute(array $node, array &$scope) {
        $this->tick();
        switch ($node['t']) {
            case 'num':
                return $node['value'];
            case 'var':
                $found = self::lookup($scope, $node['name']);
                $this->used($node['name'], $node['line']);
                return $found;
            case 'arr':
                if (count($node['items']) > self::MAX_ITEMS) {
                    throw new tl_error('array_limit');
                }
                $items = [];
                foreach ($node['items'] as $item) {
                    $items[] = self::int($this->evaluate($item, $scope));
                }
                return $items;
            case 'idx':
                $items = self::arr($this->evaluate($node['of'], $scope));
                return $items[self::index($items, self::int($this->evaluate($node['at'], $scope)))];
            case 'len':
                return count(self::arr($this->evaluate($node['of'], $scope)));
            case 'neg':
                return fixed::neg(self::int($this->evaluate($node['of'], $scope)));
            case 'not':
                return self::int($this->evaluate($node['of'], $scope)) ? 0 : 1;
            case 'call':
                $values = [];
                foreach ($node['args'] as $arg) {
                    $values[] = $this->evaluate($arg, $scope);
                }
                return $this->call($this->functions[$node['name']], $values);
            default:
                return $this->operator($node, $scope);
        }
    }

    /**
     * The value of a binary operator.
     *
     * @param array $node
     * @param array $scope
     * @return int
     */
    private function operator(array $node, array &$scope): int {
        $op = $node['op'];
        $left = self::int($this->evaluate($node['left'], $scope));
        if ($op === '&&') {
            return $left && self::int($this->evaluate($node['right'], $scope)) ? 1 : 0;
        }
        if ($op === '||') {
            return $left || self::int($this->evaluate($node['right'], $scope)) ? 1 : 0;
        }
        $right = self::int($this->evaluate($node['right'], $scope));
        if (!$right && ($op === '/' || $op === '%')) {
            throw new tl_error('division_by_zero');
        }
        return match ($op) {
            '==' => (int) ($left === $right),
            '!=' => (int) ($left !== $right),
            '<' => (int) ($left < $right),
            '<=' => (int) ($left <= $right),
            '>' => (int) ($left > $right),
            '>=' => (int) ($left >= $right),
            '+' => fixed::add($left, $right),
            '-' => fixed::sub($left, $right),
            '*' => fixed::mul($left, $right),
            '/' => fixed::div($left, $right),
            '%' => fixed::rem($left, $right),
        };
    }

    /**
     * Run statements.
     *
     * @param array $statements
     * @param array $scope
     * @return int|array|null the value of a return statement, null when the block ran to its end
     */
    private function statements(array $statements, array &$scope) {
        foreach ($statements as $node) {
            $result = $this->execute($node, $scope);
            if ($result !== null) {
                return $result;
            }
        }
        return null;
    }

    /**
     * Run one statement.
     *
     * @param array $node
     * @param array $scope
     * @return int|array|null
     */
    private function execute(array $node, array &$scope) {
        $this->tick();
        if ($this->hits !== null) {
            $this->hits['s' . $node['s']] = true;
        }
        switch ($node['t']) {
            case 'ret':
                return $this->evaluate($node['value'], $scope);
            case 'let':
                $this->assign($node, $scope, $this->evaluate($node['value'], $scope));
                break;
            case 'set':
                self::lookup($scope, $node['name']);
                $this->assign($node, $scope, $this->evaluate($node['value'], $scope));
                break;
            case 'seti':
                // Arrays are values: changing one never changes another variable.
                $items = self::arr(self::lookup($scope, $node['name']));
                $this->used($node['name'], $node['line']);
                $at = self::index($items, self::int($this->evaluate($node['at'], $scope)));
                $items[$at] = self::int($this->evaluate($node['value'], $scope));
                $this->assign($node, $scope, $items);
                break;
            case 'if':
                $yes = $this->eval_decision($node, $scope);
                $this->decide($node, $yes);
                if ($yes) {
                    return $this->statements($node['then'], $scope);
                }
                return $node['other'] !== null ? $this->statements($node['other'], $scope) : null;
            default:
                $yes = $this->eval_decision($node, $scope);
                $this->decide($node, $yes);
                $rounds = 0;
                while ($yes) {
                    $result = $this->statements($node['body'], $scope);
                    if ($result !== null) {
                        return $result;
                    }
                    $this->tick();
                    $yes = $this->eval_decision($node, $scope);
                    if ($this->hits !== null) {
                        $this->hit('b' . $node['s'] . ($yes ? 'T' : 'F'));
                    }
                    if ($yes && ++$rounds && $this->calls === 1) {
                        $this->path = null;
                    }
                }
        }
        return null;
    }

    /**
     * Call a function.
     *
     * @param array $function
     * @param array $values of the parameters
     * @return int|array
     */
    private function call(array $function, array $values) {
        if (++$this->calls > self::MAX_CALLS) {
            throw new tl_error('depth_limit');
        }
        $scope = $function['params'] ? array_combine($function['params'], $values) : [];
        $outer = $this->defs;
        $this->defs = array_fill_keys($function['params'], $function['line']);
        $result = $this->statements($function['body'], $scope);
        $this->defs = $outer;
        $this->calls--;
        return $result ?? throw new tl_error('no_return');
    }
}
