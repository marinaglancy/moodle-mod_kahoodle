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

namespace mod_kahoodle;

use mod_kahoodle\local\entities\round;
use mod_kahoodle\local\entities\round_question;
use mod_kahoodle\local\entities\statistics;
use mod_kahoodle\local\game\questions;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_kahoodle\local\entities\round::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_kahoodle\local\entities\round_question::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_kahoodle\output\landing::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_kahoodle\reportbuilder\local\systemreports\questions::class)]
/**
 * Tests for questions of a type that is not available on the site, for example of an uninstalled tool_kahoodleplus
 *
 * @package    mod_kahoodle
 * @category   test
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_kahoodle\local\entities\round
 * @covers     \mod_kahoodle\local\entities\round_question
 * @covers     \mod_kahoodle\output\landing
 * @covers     \mod_kahoodle\reportbuilder\local\systemreports\questions
 */
final class missing_question_type_test extends \advanced_testcase {
    /**
     * Create an activity with three questions, the second one of a type that does not exist
     *
     * @return array
     */
    protected function create_dataset(): array {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');

        /** @var \mod_kahoodle_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_kahoodle');
        $kahoodle = $generator->create_instance(['course' => $course->id]);
        $questions = [];
        foreach (['Q1', 'Q2', 'Q3'] as $text) {
            $questions[$text] = $generator->create_question([
                'kahoodleid' => $kahoodle->id,
                'questiontext' => $text,
                'questionconfig' => "A\n*B",
            ]);
        }
        $DB->set_field('kahoodle_questions', 'questiontype', 'missingtype', ['id' => $questions['Q2']->get_question_id()]);

        return [
            'kahoodle' => $kahoodle,
            'cm' => get_coursemodule_from_instance('kahoodle', $kahoodle->id),
            'teacher' => $teacher,
            'student' => $student,
            'roundid' => $questions['Q1']->get_round()->get_id(),
            'q2' => round_question::create_from_round_question_id($questions['Q2']->get_id()),
        ];
    }

    /**
     * The game skips the question, and the other questions are numbered without a gap
     */
    public function test_game_skips_question(): void {
        $this->resetAfterTest();
        $data = $this->create_dataset();

        $round = round::create_from_id($data['roundid']);
        $this->assertSame(2, $round->get_questions_count());
        $this->assertSame(1, $round->get_skipped_questions_count());
        $played = [];
        foreach ($round->get_all_stages() as $stage) {
            if ($stage->get_stage_name() === constants::STAGE_QUESTION) {
                $played[$stage->get_question_number()] = $stage->get_round_question()->get_data()->questiontext;
            }
        }
        $this->assertSame([1 => 'Q1', 2 => 'Q3'], $played);

        $this->assertFalse($data['q2']->has_question_type());
        // No debugging message, because a missing type is not a mistake in the code.
        $this->assertSame('multichoice', $data['q2']->get_question_type()->get_type());
    }

    /**
     * The question can not be edited or duplicated, only deleted
     */
    public function test_edit_duplicate_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $data = $this->create_dataset();
        $this->setUser($data['teacher']);

        try {
            questions::edit_question($data['q2'], (object)['questiontext' => 'Changed']);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('questiontypemissing_error', $e->errorcode);
        }
        try {
            questions::duplicate_question($data['q2']);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('questiontypemissing_error', $e->errorcode);
        }

        questions::delete_question($data['q2']);
        $this->assertFalse($DB->record_exists('kahoodle_questions', ['id' => $data['q2']->get_question_id()]));
    }

    /**
     * Teachers see a warning on the activity page, students do not
     */
    public function test_landing_warning(): void {
        global $PAGE;
        $this->resetAfterTest();
        $data = $this->create_dataset();
        $PAGE->set_url('/mod/kahoodle/view.php', ['id' => $data['cm']->id]);
        $PAGE->set_context(\context_module::instance($data['cm']->id));
        $output = $PAGE->get_renderer('mod_kahoodle');

        $this->setUser($data['teacher']);
        $result = (new output\landing(statistics::create_from_kahoodle_id($data['kahoodle']->id)))->export_for_template($output);
        $this->assertSame(get_string('questiontypesmissing_warning', 'mod_kahoodle'), $result->questiontypeswarning);

        $this->setUser($data['student']);
        $result = (new output\landing(statistics::create_from_kahoodle_id($data['kahoodle']->id)))->export_for_template($output);
        $this->assertObjectNotHasProperty('questiontypeswarning', $result);
    }

    /**
     * The questions page shows the type with a "Missing" badge, and only the delete action for it
     */
    public function test_questions_report(): void {
        global $PAGE;
        $this->resetAfterTest();
        $data = $this->create_dataset();
        $this->setUser($data['teacher']);
        $PAGE->set_url('/mod/kahoodle/questions.php', ['id' => $data['cm']->id]);
        $PAGE->set_cm($data['cm']);

        $report = \core_reportbuilder\system_report_factory::create(
            reportbuilder\local\systemreports\questions::class,
            \context_module::instance($data['cm']->id),
            'mod_kahoodle',
            '',
            0,
            ['roundid' => $data['roundid']]
        );
        $doc = new \DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">' . $report->output());
        $rows = [];
        foreach ((new \DOMXPath($doc))->query('//table//tbody/tr[not(contains(@class, "emptyrow"))]') as $tr) {
            $text = preg_replace('/\s+/', ' ', $tr->textContent);
            preg_match('/Q[123]/', $text, $matches);
            $actions = [];
            foreach ((new \DOMXPath($doc))->query('.//*[@data-action]', $tr) as $element) {
                $actions[] = $element->getAttribute('data-action');
            }
            $rows[$matches[0]] = ['text' => $text, 'actions' => $actions];
        }

        $this->assertStringContainsString('missingtype Missing', $rows['Q2']['text']);
        $this->assertNotContains('mod_kahoodle-edit-question', $rows['Q2']['actions']);
        $this->assertNotContains('mod_kahoodle-duplicate-question', $rows['Q2']['actions']);
        $this->assertContains('mod_kahoodle-delete-question', $rows['Q2']['actions']);

        $this->assertStringNotContainsString('Missing', $rows['Q1']['text']);
        $this->assertContains('mod_kahoodle-edit-question', $rows['Q1']['actions']);
        $this->assertContains('mod_kahoodle-duplicate-question', $rows['Q1']['actions']);
    }
}
