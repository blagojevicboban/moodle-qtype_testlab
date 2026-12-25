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

namespace qtype_testlab;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Moodle XML of the TestLab question type.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_testlab
 */
final class xml_test extends \advanced_testcase {
    /**
     * A question saves, exports and imports again with the same fields.
     */
    public function test_xml_round_trip(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question_category();
        $fields = [
            'checktype' => 'cases',
            'config' => "x & <y>\n> z </p> <p>",
            'solution' => "x & <y>\n> z </p> <p>",
        ];
        // The form of earlier versions: plain elements.
        $xml = '<?xml version="1.0" encoding="UTF-8"?><quiz><question type="testlab"><name><text>Name</text></name>'
            . '<questiontext format="html"><text>Text</text></questiontext>';
        foreach ($fields as $name => $value) {
            $xml .= "<{$name}>x</{$name}>";
        }
        $xml .= '</question></quiz>';
        $questions = (new \qformat_xml())->readquestions([$xml]);
        $this->assertCount(1, $questions);
        $question = reset($questions);
        foreach ($fields as $name => $value) {
            $this->assertSame('x', $question->$name, $name);
            $question->$name = $value;
        }
        $question->category = $category->id . ',' . $category->contextid;
        $question->context = \context::instance_by_id($category->contextid);
        $saved = \question_bank::get_qtype('testlab')->save_question(
            (object) ['category' => $category->id, 'qtype' => 'testlab'],
            $question
        );

        $loaded = \question_bank::load_question_data($saved->id);
        $exported = '<?xml version="1.0" encoding="UTF-8"?><quiz>' . (new \qformat_xml())->writequestion($loaded) . '</quiz>';
        $again = (new \qformat_xml())->readquestions([$exported]);
        $again = reset($again);
        foreach ($fields as $name => $value) {
            $this->assertSame($value, $again->$name, $name);
        }
    }
}
