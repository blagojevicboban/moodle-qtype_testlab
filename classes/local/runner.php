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
 * Grading of JavaScript unit tests on the CodeLab runner.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local;

/**
 * Sends the grading program of filter_testlab to POST /run of a CodeLab runner.
 *
 * The program is runtime/host.js; the parser, the framework and the response go to its standard input, which has no
 * size limit of its own (the program may have at most 65536 characters).
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class runner {
    /** CPU seconds of one grading. */
    protected const CPU_SECONDS = 10;

    /** Seconds before a run refused as busy is sent once more. */
    protected const BUSY_PAUSE = 3;

    /** The scripts of filter_testlab the program needs. */
    protected const SOURCES = [
        'acorn' => 'thirdparty/acorn/acorn.js',
        'transform' => 'runtime/transform.js',
        'build' => 'runtime/build.js',
        'cover' => 'runtime/cover.js',
        'jest' => 'runtime/jest.js',
        'service' => 'runtime/service.js',
        'web' => 'runtime/web.js',
        'load' => 'runtime/load.js',
    ];

    /** @var callable|null Stands in for the server in unit tests: (check, config, files) => result or null. */
    public static $fake = null;

    /**
     * The address of the runner as http(s), '' when it is not set or not safe.
     *
     * @return string
     */
    public static function url(): string {
        $url = rtrim(trim((string) get_config('qtype_testlab', 'runnerurl')), '/');
        return self::is_safe_url($url) ? preg_replace('~^ws~i', 'http', $url) : '';
    }

    /**
     * Encrypted addresses anywhere; unencrypted ones only on this computer or in a private network.
     *
     * @param string $url
     * @return bool
     */
    public static function is_safe_url(string $url): bool {
        if (preg_match('~^(https|wss)://[^/\s]+~i', $url)) {
            return true;
        }
        if (!preg_match('~^(http|ws)://~i', $url)) {
            return false;
        }
        $host = trim(strtolower((string) parse_url($url, PHP_URL_HOST)), '[]');
        if ($host === '') {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }
        return strpos($host, '.') === false;
    }

    /**
     * Whether responses can be graded.
     *
     * @return bool
     */
    public static function is_configured(): bool {
        return self::$fake !== null || (self::url() !== '' && trim((string) get_config('qtype_testlab', 'runnersecret')) !== '');
    }

    /**
     * Grade the files of a response. Results are cached, so that a review does not run the tests again.
     *
     * @param string $check jest_suite, jest_impl, api_test, web_test or load_find
     * @param \stdClass $config the scenario of the question
     * @param array $files editable path => content
     * @return array|null the result of testlabBuild.judge(), null when the runner could not grade
     */
    public static function grade(string $check, \stdClass $config, array $files): ?array {
        if (!self::is_configured()) {
            return null;
        }
        if (self::$fake !== null) {
            return call_user_func(self::$fake, $check, $config, $files);
        }
        $sources = self::sources();
        $input = json_encode(
            ['sources' => $sources, 'check' => $check, 'config' => $config, 'files' => (object) $files],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        $program = file_get_contents(self::directory() . '/runtime/host.js');
        $cache = \cache::make('qtype_testlab', 'results');
        $key = sha1($program . $input);
        $result = $cache->get($key);
        if (is_array($result)) {
            return $result;
        }
        $body = json_encode(['lang' => 'javascript', 'code' => $program, 'stdin' => $input, 'cputime' => self::CPU_SECONDS]);
        $answer = self::post($body);
        if (($answer['status'] ?? '') === 'busy') {
            sleep(self::BUSY_PAUSE);
            $answer = self::post($body);
        }
        $result = self::parse($answer);
        if ($result !== null) {
            $cache->set($key, $result);
        }
        return $result;
    }

    /**
     * The result in the answer of the runner. The status does not matter: a warning of Node.js on the standard error
     * makes it "runtime" although the result is complete.
     *
     * @param array|null $answer decoded answer of POST /run
     * @return array|null
     */
    public static function parse(?array $answer): ?array {
        $lines = explode("\n", trim((string) ($answer['stdout'] ?? '')));
        $result = json_decode((string) end($lines), true);
        if (
            !is_array($result) || !isset($result['check'], $result['fraction'], $result['report'])
            || !is_numeric($result['fraction']) || $result['fraction'] < 0 || $result['fraction'] > 1
        ) {
            return null;
        }
        return $result;
    }

    /**
     * The folder of filter_testlab.
     *
     * @return string
     */
    protected static function directory(): string {
        return \core_component::get_component_directory('filter_testlab');
    }

    /**
     * The scripts the program reads from its standard input.
     *
     * @return string[]
     */
    protected static function sources(): array {
        return array_map(fn($path) => file_get_contents(self::directory() . '/' . $path), self::SOURCES);
    }

    /**
     * Send one signed run: base64url(HMAC-SHA256(secret, time + "\n" + nonce + "\n" + body)), as tiny_codelab does.
     *
     * @param string $body
     * @return array|null the decoded answer, null when the runner did not answer
     */
    protected static function post(string $body): ?array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $time = (string) time();
        $nonce = random_string(24);
        $secret = trim((string) get_config('qtype_testlab', 'runnersecret'));
        $signature = hash_hmac('sha256', $time . "\n" . $nonce . "\n" . $body, $secret, true);
        // The runner is often on a private address, which the blocked hosts of Moodle refuse. Its address comes only
        // from the settings of the administrator.
        $curl = new \curl(['ignoresecurity' => true]);
        $curl->setHeader([
            'Content-Type: application/json',
            'X-CodeLab-Site: ' . substr(sha1($CFG->wwwroot), 0, 12),
            'X-CodeLab-Time: ' . $time,
            'X-CodeLab-Nonce: ' . $nonce,
            'X-CodeLab-Signature: ' . rtrim(strtr(base64_encode($signature), '+/', '-_'), '='),
        ]);
        $response = $curl->post(self::url() . '/run', $body, [
            'CURLOPT_TIMEOUT' => 45 + 3 * self::CPU_SECONDS,
            'CURLOPT_CONNECTTIMEOUT' => 10,
        ]);
        if ($curl->get_errno()) {
            debugging('qtype_testlab: CodeLab runner: ' . $curl->error, DEBUG_DEVELOPER);
            return null;
        }
        $answer = json_decode((string) $response, true);
        return is_array($answer) ? $answer : null;
    }
}
