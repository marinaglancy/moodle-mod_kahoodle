<?php
// This file is part of mod_kahoodle plugin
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

namespace mod_kahoodle\local\questiontypes;

use mod_kahoodle\constants;
use mod_kahoodle\local\entities\participant;
use mod_kahoodle\local\entities\round_question;
use mod_kahoodle\local\game\progress;
use mod_kahoodle\local\game\questions;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_kahoodle\local\questiontypes\multichoice::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_kahoodle\local\questiontypes\base::class)]
/**
 * Tests for multichoice question type and base class sanitization
 *
 * @covers     \mod_kahoodle\local\questiontypes\multichoice
 * @covers     \mod_kahoodle\local\questiontypes\base
 * @package    mod_kahoodle
 * @category   test
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class multichoice_test extends \advanced_testcase {
    /**
     * Get the Kahoodle plugin generator
     *
     * @return \mod_kahoodle_generator
     */
    protected function get_generator(): \mod_kahoodle_generator {
        return $this->getDataGenerator()->get_plugin_generator('mod_kahoodle');
    }

    /**
     * Create a kahoodle with a question and return the round_question entity
     *
     * @param string $config Question config string
     * @return round_question
     */
    protected function create_question_with_config(string $config): round_question {
        $course = $this->getDataGenerator()->create_course();
        $kahoodle = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);
        return $this->get_generator()->create_question([
            'kahoodleid' => $kahoodle->id,
            'questiontext' => 'Test question',
            'questionconfig' => $config,
        ]);
    }

    /**
     * Test sanitize_question_config_data with valid configuration
     */
    public function test_sanitize_valid_config(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("Apple\n*Banana\nCherry");

        // The config should be sanitized and stored.
        $data = $rq->get_data();
        $this->assertStringContainsString('*Banana', $data->questionconfig);
        $this->assertStringContainsString('Apple', $data->questionconfig);
        $this->assertStringContainsString('Cherry', $data->questionconfig);
    }

    /**
     * Test sanitize rejects fewer than 2 options
     */
    public function test_sanitize_too_few_options(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $kahoodle = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);

        $this->expectException(\moodle_exception::class);
        $this->get_generator()->create_question([
            'kahoodleid' => $kahoodle->id,
            'questiontext' => 'Test',
            'questionconfig' => "*OnlyOne",
        ]);
    }

    /**
     * Test sanitize rejects more than 8 options
     */
    public function test_sanitize_too_many_options(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $kahoodle = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);

        $options = array_map(fn($i) => "Option $i", range(1, 9));
        $options[0] = '*' . $options[0];

        $this->expectException(\moodle_exception::class);
        $this->get_generator()->create_question([
            'kahoodleid' => $kahoodle->id,
            'questiontext' => 'Test',
            'questionconfig' => implode("\n", $options),
        ]);
    }

    /**
     * Test sanitize rejects no correct option
     */
    public function test_sanitize_no_correct_option(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $kahoodle = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);

        $this->expectException(\moodle_exception::class);
        $this->get_generator()->create_question([
            'kahoodleid' => $kahoodle->id,
            'questiontext' => 'Test',
            'questionconfig' => "A\nB\nC",
        ]);
    }

    /**
     * Test sanitize rejects multiple correct options
     */
    public function test_sanitize_multiple_correct_options(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("*A\nB\nC");

        // The type of mod_kahoodle itself: tool_kahoodleplus, when it is installed, replaces it and allows this.
        $mc = new multichoice();
        $this->expectExceptionMessage(get_string('multichoice_needonecorrectoption', 'mod_kahoodle'));
        $mc->sanitize_question_config_data($rq, (object)['questionconfig' => "*A\n*B\nC"]);
    }

    /**
     * Test sanitize with empty config on existing question unsets the field
     */
    public function test_sanitize_empty_config_on_update(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $data = (object)['questionconfig' => ''];
        // On existing question (has ID), empty config should be unset.
        $mc->sanitize_question_config_data($rq, $data);
        $this->assertObjectNotHasProperty('questionconfig', $data);
    }

    /**
     * Test export_template_data returns empty for preview stage
     */
    public function test_export_template_data_preview_stage(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $result = $mc->export_template_data($rq, constants::STAGE_QUESTION_PREVIEW);
        $this->assertEmpty($result);
    }

    /**
     * Test export_template_data for question stage
     */
    public function test_export_template_data_question_stage(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("Apple\n*Banana\nCherry");

        $mc = new multichoice();
        $result = $mc->export_template_data($rq, constants::STAGE_QUESTION);

        $this->assertCount(3, $result['options']);
        $this->assertEquals(3, $result['optioncount']);
        $this->assertFalse($result['manyoptions']);
        $this->assertEquals('A', $result['options'][0]['letter']);
        $this->assertEquals('Apple', $result['options'][0]['text']);
        // In question stage, iscorrect should NOT be present.
        $this->assertArrayNotHasKey('iscorrect', $result['options'][0]);
    }

    /**
     * Test export_template_data formats the option text
     */
    public function test_export_template_data_formats_text(): void {
        global $DB;
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("Apple\n*Banana");

        // The option text may contain HTML if it was not saved through the API (for example, restored from a backup).
        $DB->set_field(
            'kahoodle_question_versions',
            'questionconfig',
            "<b>Apple</b>\n*Banana & Cherry",
            ['id' => $rq->get_data()->questionversionid]
        );
        $rq = round_question::create_from_round_question_id($rq->get_id());

        $mc = new multichoice();
        $result = $mc->export_template_data($rq, constants::STAGE_QUESTION);
        $this->assertEquals('Apple', $result['options'][0]['text']);
        $this->assertEquals('Banana &amp; Cherry', $result['options'][1]['text']);
    }

    /**
     * Test export_template_data for results stage
     */
    public function test_export_template_data_results_stage(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("Apple\n*Banana\nCherry");

        $mc = new multichoice();
        $result = $mc->export_template_data($rq, constants::STAGE_QUESTION_RESULTS);

        $this->assertCount(3, $result['options']);
        // In results stage, iscorrect and count should be present.
        $this->assertArrayHasKey('iscorrect', $result['options'][0]);
        $this->assertFalse($result['options'][0]['iscorrect']);
        $this->assertTrue($result['options'][1]['iscorrect']);
        $this->assertArrayHasKey('count', $result['options'][0]);
        $this->assertArrayHasKey('heightpercent', $result['options'][0]);
    }

    /**
     * Test export_template_data with mock results
     */
    public function test_export_template_data_results_mock(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $result = $mc->export_template_data($rq, constants::STAGE_QUESTION_RESULTS, true);

        // Mock results should populate answer counts.
        $this->assertCount(3, $result['options']);
        foreach ($result['options'] as $option) {
            $this->assertArrayHasKey('count', $option);
        }
    }

    /**
     * Test manyoptions flag for 5+ options
     */
    public function test_export_template_data_many_options(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\nB\nC\nD\n*E");

        $mc = new multichoice();
        $result = $mc->export_template_data($rq, constants::STAGE_QUESTION);

        $this->assertTrue($result['manyoptions']);
        $this->assertEquals(5, $result['optioncount']);
    }

    /**
     * Test export_template_data_participant returns empty for preview stage
     */
    public function test_export_template_data_participant_preview(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        // Create a participant.
        $user = $this->getDataGenerator()->create_user();
        $round = $rq->get_round();
        $participantid = $this->get_generator()->create_participant([
            'roundid' => $round->get_id(),
            'userid' => $user->id,
        ]);
        $participant = $round->get_participant_by_id($participantid);

        $mc = new multichoice();
        $result = $mc->export_template_data_participant($participant, $rq, constants::STAGE_QUESTION_PREVIEW);
        $this->assertEmpty($result);
    }

    /**
     * Test export_template_data_participant for question stage (letters only, no text)
     */
    public function test_export_template_data_participant_question(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("Apple\n*Banana\nCherry");

        $user = $this->getDataGenerator()->create_user();
        $round = $rq->get_round();
        $participantid = $this->get_generator()->create_participant([
            'roundid' => $round->get_id(),
            'userid' => $user->id,
        ]);
        $participant = $round->get_participant_by_id($participantid);

        $mc = new multichoice();
        $result = $mc->export_template_data_participant($participant, $rq, constants::STAGE_QUESTION);

        $this->assertCount(3, $result['options']);
        $this->assertEquals('A', $result['options'][0]['letter']);
        // Participant options should NOT contain text (only letters).
        $this->assertArrayNotHasKey('text', $result['options'][0]);
    }

    /**
     * Test export_template_data for results stage adds up responses that spell the same option differently
     */
    public function test_export_template_data_results_counts(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("Apple\n*Banana\nCherry");

        // Responses saved before they were normalised may spell the same option differently.
        foreach (['2', '02', '2 ', '1'] as $response) {
            $user = $this->getDataGenerator()->create_user();
            $participantid = $this->get_generator()->create_participant([
                'roundid' => $rq->get_round()->get_id(),
                'userid' => $user->id,
            ]);
            $this->get_generator()->create_response([
                'participantid' => $participantid,
                'roundquestionid' => $rq->get_id(),
                'response' => $response,
            ]);
        }

        $mc = new multichoice();
        $result = $mc->export_template_data($rq, constants::STAGE_QUESTION_RESULTS);
        $this->assertEquals([1, 3, 0], array_column($result['options'], 'count'));
    }

    /**
     * Test that shuffled answers are shown in the same order to the facilitator and the participants,
     * while the answers, their texts and counts keep their option numbers
     */
    public function test_export_template_data_shuffled(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $kahoodle = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);
        $rq = $this->get_generator()->create_question([
            'kahoodleid' => $kahoodle->id,
            'questiontext' => 'Test question',
            'questionconfig' => "A1\n*A2\nA3\nA4\nA5\nA6\nA7\nA8",
            'displayoptions' => json_encode(['shuffleanswers' => 1]),
        ]);
        progress::start_game($rq->get_round());
        $rq = round_question::create_from_round_question_id($rq->get_id());
        $user = $this->getDataGenerator()->create_user();
        $participantid = $this->get_generator()->create_participant([
            'roundid' => $rq->get_round()->get_id(),
            'userid' => $user->id,
        ]);
        $this->get_generator()->create_response([
            'participantid' => $participantid,
            'roundquestionid' => $rq->get_id(),
            'response' => '2',
        ]);
        $participant = $rq->get_round()->get_participant_by_id($participantid);

        $mc = new multichoice();
        $question = $mc->export_template_data($rq, constants::STAGE_QUESTION);
        $results = $mc->export_template_data($rq, constants::STAGE_QUESTION_RESULTS);
        $participantdata = $mc->export_template_data_participant($participant, $rq, constants::STAGE_QUESTION);

        // The chance that eight options keep their order is one in 40320.
        $order = array_column($question['options'], 'optionnumber');
        $this->assertNotEquals(range(1, 8), $order);
        $this->assertEqualsCanonicalizing(range(1, 8), $order);
        $this->assertEquals($order, array_column($results['options'], 'optionnumber'));
        // Participants answer by the place on their screen, and the server maps it back to the option.
        $this->assertEquals(range(1, 8), array_column($participantdata['options'], 'optionnumber'));
        foreach ($order as $i => $optionnumber) {
            $this->assertSame((string)$optionnumber, $mc->normalise_response($rq, (string)($i + 1)));
        }
        $this->assertSame('0', $mc->normalise_response($rq, '9'));

        // Colours and letters follow the place where an option is shown.
        $this->assertEquals(range(1, 8), array_column($participantdata['options'], 'position'));
        $this->assertEquals(array_slice(constants::MULTICHOICE_SYMBOLS, 0, 8), array_column($question['options'], 'letter'));

        foreach ($results['options'] as $option) {
            $this->assertEquals('A' . $option['optionnumber'], $option['text']);
            $this->assertEquals($option['optionnumber'] == 2, $option['iscorrect']);
            $this->assertEquals($option['optionnumber'] == 2 ? 1 : 0, $option['count']);
        }
    }

    /**
     * New questions take the display options from the plugin settings, and the round saves the order of the answers
     */
    public function test_display_options(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('multichoice_shuffleanswers', 1, 'mod_kahoodle');
        $course = $this->getDataGenerator()->create_course();
        $kahoodle = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);
        $shuffled = $this->get_generator()->create_question(['kahoodleid' => $kahoodle->id, 'questiontext' => 'One']);
        $kept = $this->get_generator()->create_question(['kahoodleid' => $kahoodle->id, 'questiontext' => 'Two',
            'displayoptions' => json_encode(['shuffleanswers' => 0])]);
        $mc = new multichoice();
        $this->assertEquals(['shuffleanswers' => 1], $mc->get_display_options($shuffled));
        $this->assertEquals(['shuffleanswers' => 0], $mc->get_display_options($kept));

        // A question without stored options does not shuffle.
        $DB->set_field('kahoodle_question_versions', 'displayoptions', null, ['id' => $kept->get_data()->questionversionid]);
        $kept = round_question::create_from_round_question_id($kept->get_id());
        $this->assertEquals(['shuffleanswers' => 0], $mc->get_display_options($kept));

        // The question type cleans the given options and ignores the ones it does not have.
        questions::edit_question($kept, (object)['displayoptions' => '{"shuffleanswers":"yes","colour":"red"}']);
        $kept = round_question::create_from_round_question_id($kept->get_id());
        $stored = json_decode($kept->get_data()->displayoptions);
        $this->assertSame(1, $stored->shuffleanswers);
        $this->assertObjectNotHasProperty('colour', $stored);
        questions::edit_question($kept, (object)['shuffleanswers' => 0]);
        $kept = round_question::create_from_round_question_id($kept->get_id());
        $this->assertEquals(['shuffleanswers' => 0], $mc->get_display_options($kept));
        $DB->set_field('kahoodle_question_versions', 'displayoptions', null, ['id' => $kept->get_data()->questionversionid]);
        $kept = round_question::create_from_round_question_id($kept->get_id());

        // Saving the same option again does not change the question.
        questions::edit_question($kept, (object)['shuffleanswers' => 0]);
        $versionid = $kept->get_data()->questionversionid;
        $this->assertNull($DB->get_field('kahoodle_question_versions', 'displayoptions', ['id' => $versionid]));

        // The round saves an order for the shuffled question only.
        progress::start_game($shuffled->get_round());
        $state = $DB->get_field('kahoodle_round_questions', 'displaystate', ['id' => $shuffled->get_id()]);
        $this->assertEqualsCanonicalizing([0, 1, 2], json_decode($state, true)['order']);
        $this->assertNull($DB->get_field('kahoodle_round_questions', 'displaystate', ['id' => $kept->get_id()]));

        // Changing the option during the round does not change the order of the round.
        $shuffled = round_question::create_from_round_question_id($shuffled->get_id());
        questions::edit_question($shuffled, (object)['shuffleanswers' => 0]);
        $this->assertEquals($state, $DB->get_field('kahoodle_round_questions', 'displaystate', ['id' => $shuffled->get_id()]));

        // The next round starts without a saved order.
        $newround = $shuffled->get_round()->duplicate();
        $saved = $DB->count_records_select('kahoodle_round_questions', 'roundid = ? AND displaystate IS NOT NULL', [
            $newround->get_id(),
        ]);
        $this->assertEquals(0, $saved);
    }

    /**
     * Display option values that are not single values, such as lists, are ignored
     */
    public function test_display_options_not_scalar(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");
        $mc = new multichoice();
        $this->assertSame([], $mc->clean_display_options(['shuffleanswers' => [1]]));
        $this->assertSame([], $mc->clean_display_options(['shuffleanswers' => null]));

        questions::edit_question($rq, (object)['displayoptions' => '{"shuffleanswers":1}']);
        $rq = round_question::create_from_round_question_id($rq->get_id());
        questions::edit_question($rq, (object)['displayoptions' => '{"shuffleanswers":{"a":0}}']);
        $rq = round_question::create_from_round_question_id($rq->get_id());
        $this->assertSame(1, $mc->get_display_options($rq)['shuffleanswers']);
    }

    /**
     * Display options given as anything but a JSON object are refused
     */
    public function test_display_options_invalid(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");
        $this->expectException(\moodle_exception::class);
        questions::edit_question($rq, (object)['displayoptions' => '1']);
    }

    /**
     * Test normalise_response
     */
    public function test_normalise_response(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $this->assertSame('1', $mc->normalise_response($rq, '1'));
        $this->assertSame('1', $mc->normalise_response($rq, '01'));
        $this->assertSame('1', $mc->normalise_response($rq, '1 '));
        $this->assertSame('1', $mc->normalise_response($rq, ' 1'));
        $this->assertSame('1', $mc->normalise_response($rq, '1x'));
        $this->assertSame('3', $mc->normalise_response($rq, '3'));
        $this->assertSame('0', $mc->normalise_response($rq, 'abc'));
        $this->assertSame('0', $mc->normalise_response($rq, '4'));
    }

    /**
     * Test validate_answer with correct option
     */
    public function test_validate_answer_correct(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $this->assertTrue($mc->validate_answer($rq, '2'));
    }

    /**
     * Test validate_answer with incorrect option
     */
    public function test_validate_answer_incorrect(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $this->assertFalse($mc->validate_answer($rq, '1'));
        $this->assertFalse($mc->validate_answer($rq, '3'));
    }

    /**
     * Test validate_answer with invalid option number
     */
    public function test_validate_answer_invalid(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $this->assertNull($mc->validate_answer($rq, '0'));
        $this->assertNull($mc->validate_answer($rq, '4'));
        $this->assertNull($mc->validate_answer($rq, '-1'));
    }

    /**
     * Test format_response with valid option number
     */
    public function test_format_response_valid(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("Apple\n*Banana\nCherry");

        $mc = new multichoice();
        $this->assertEquals('Apple', $mc->format_response('1', $rq));
        $this->assertEquals('Banana', $mc->format_response('2', $rq));
        $this->assertEquals('Cherry', $mc->format_response('3', $rq));
    }

    /**
     * Test format_response with null input
     */
    public function test_format_response_null(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $this->assertNull($mc->format_response(null, $rq));
    }

    /**
     * Test format_response with invalid option number
     */
    public function test_format_response_invalid(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $this->assertNull($mc->format_response('0', $rq));
        $this->assertNull($mc->format_response('4', $rq));
    }

    /**
     * Create a question with a response so that edit restrictions apply
     *
     * @param string $config Question config string
     * @return round_question
     */
    protected function create_question_with_response(string $config): round_question {
        $rq = $this->create_question_with_config($config);
        $user = $this->getDataGenerator()->create_user();
        $round = $rq->get_round();
        $participantid = $this->get_generator()->create_participant([
            'roundid' => $round->get_id(),
            'userid' => $user->id,
        ]);
        $this->get_generator()->create_response([
            'participantid' => $participantid,
            'roundquestionid' => $rq->get_id(),
        ]);
        return $rq;
    }

    /**
     * Test sanitize allows compatible changes when question has responses
     */
    public function test_sanitize_with_responses_compatible(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_response("Apple\n*Banana\nCherry");

        $mc = new multichoice();
        // Same option count, same correct position - just text changed.
        $data = (object)['questionconfig' => "Red\n*Blue\nGreen"];
        $mc->sanitize_question_config_data($rq, $data);
        $this->assertStringContainsString('*Blue', $data->questionconfig);
    }

    /**
     * Test sanitize rejects changed option count when question has responses
     */
    public function test_sanitize_with_responses_option_count_changed(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_response("A\n*B\nC");

        $mc = new multichoice();
        $data = (object)['questionconfig' => "A\n*B"];
        $this->expectException(\moodle_exception::class);
        $mc->sanitize_question_config_data($rq, $data);
    }

    /**
     * Test sanitize rejects changed correct position when question has responses
     */
    public function test_sanitize_with_responses_correct_position_changed(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_response("A\n*B\nC");

        $mc = new multichoice();
        $data = (object)['questionconfig' => "*A\nB\nC"];
        $this->expectException(\moodle_exception::class);
        $mc->sanitize_question_config_data($rq, $data);
    }

    /**
     * Test sanitize allows option count change when question has no responses
     */
    public function test_sanitize_without_responses_option_count_changed(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $data = (object)['questionconfig' => "A\n*B"];
        $mc->sanitize_question_config_data($rq, $data);
        $this->assertStringContainsString('*B', $data->questionconfig);
    }

    /**
     * Test question_form_validation with valid data
     */
    public function test_question_form_validation_valid(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $errors = $mc->question_form_validation($rq, ['questionconfig' => "X\n*Y\nZ"], []);
        $this->assertEmpty($errors);
    }

    /**
     * Test question_form_validation with invalid data
     */
    public function test_question_form_validation_invalid(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $errors = $mc->question_form_validation($rq, ['questionconfig' => "OnlyOne"], []);
        $this->assertArrayHasKey('questionconfig', $errors);
    }

    /**
     * Test base sanitize_data strips unknown fields
     */
    public function test_base_sanitize_strips_unknown_fields(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $data = (object)[
            'questiontext' => 'Updated text',
            'questionconfig' => "X\n*Y\nZ",
            'unknownfield' => 'should be removed',
            'anotherfield' => 123,
        ];
        $mc->sanitize_data($rq, $data);
        $this->assertObjectNotHasProperty('unknownfield', $data);
        $this->assertObjectNotHasProperty('anotherfield', $data);
        $this->assertObjectHasProperty('questiontext', $data);
    }

    /**
     * Test base sanitize_data throws on maxpoints less than minpoints
     */
    public function test_base_sanitize_validates_points(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $data = (object)[
            'questionconfig' => "A\n*B\nC",
            'maxpoints' => 100,
            'minpoints' => 500,
        ];
        $this->expectException(\moodle_exception::class);
        $mc->sanitize_data($rq, $data);
    }

    /**
     * Test base sanitize_data throws on negative durations
     */
    public function test_base_sanitize_negative_durations(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $data = (object)[
            'questionconfig' => "A\n*B\nC",
            'questionduration' => -10,
        ];
        $this->expectException(\moodle_exception::class);
        $mc->sanitize_data($rq, $data);
    }

    /**
     * Test base sanitize_data unsets questionduration of zero (use default)
     */
    public function test_base_sanitize_zero_duration_unsets(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");

        $mc = new multichoice();
        $data = (object)[
            'questionconfig' => "A\n*B\nC",
            'questionduration' => 0,
        ];
        $mc->sanitize_data($rq, $data);
        $this->assertObjectNotHasProperty('questionduration', $data);
    }

    /**
     * Test get_type returns the correct type identifier
     */
    public function test_get_type(): void {
        $mc = new multichoice();
        $this->assertEquals('multichoice', $mc->get_type());
    }

    /**
     * Test get_display_name returns a non-empty string
     */
    public function test_get_display_name(): void {
        $mc = new multichoice();
        $this->assertNotEmpty($mc->get_display_name());
    }

    /**
     * Test get_template returns valid template paths
     */
    public function test_get_template(): void {
        $mc = new multichoice();

        // These specific templates exist for multichoice.
        $template = $mc->get_template('facilitator', 'question');
        $this->assertStringContainsString('mod_kahoodle', $template);

        $template = $mc->get_template('facilitator', 'results');
        $this->assertStringContainsString('mod_kahoodle', $template);

        $template = $mc->get_template('participant', 'question');
        $this->assertStringContainsString('mod_kahoodle', $template);
    }

    /**
     * Store answers as tool_kahoodleplus can write them, with several correct ones
     *
     * @param round_question $rq
     * @param string $config
     * @return round_question The question, loaded again
     */
    protected function set_question_config(round_question $rq, string $config): round_question {
        global $DB;
        $DB->set_field('kahoodle_question_versions', 'questionconfig', $config, ['id' => $rq->get_data()->questionversionid]);
        return round_question::create_from_round_question_id($rq->get_id());
    }

    /**
     * Without tool_kahoodleplus, only the first of several correct answers counts
     */
    public function test_several_correct_answers_first_counts(): void {
        $this->resetAfterTest();
        $rq = $this->set_question_config($this->create_question_with_config("A\n*B\nC"), "A\n*B\n*C");

        $mc = new multichoice();
        $this->assertTrue($mc->validate_answer($rq, '2'));
        $this->assertFalse($mc->validate_answer($rq, '3'));
        $this->assertSame(1.0, $mc->get_answer_fraction($rq, '2'));
        $this->assertSame(0.0, $mc->get_answer_fraction($rq, '3'));
        $this->assertNull($mc->get_answer_fraction($rq, '4'));
        $results = $mc->export_template_data($rq, constants::STAGE_QUESTION_RESULTS);
        $this->assertSame([false, true, false], array_column($results['options'], 'iscorrect'));
    }

    /**
     * Without tool_kahoodleplus, the form warns about several correct answers and saves only one
     */
    public function test_several_correct_answers_form(): void {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("A\n*B\nC");
        $mc = new multichoice();
        $warning = get_string('multichoice_needonecorrectoption', 'mod_kahoodle');
        $formhtml = function (round_question $rq) use ($mc): string {
            $mform = new \MoodleQuickForm('question', 'post', '');
            $mc->question_form_definition($rq, $mform);
            $html = '';
            foreach ($mform->_elements as $element) {
                $html .= $element instanceof \HTML_QuickForm_html ? $element->_text : '';
            }
            return $html;
        };
        $this->assertStringNotContainsString($warning, $formhtml($rq));

        $rq = $this->set_question_config($rq, "A\n*B\n*C");
        $this->assertStringContainsString($warning, $formhtml($rq));
        $errors = $mc->question_form_validation($rq, ['questionconfig' => "A\n*B\n*C"], []);
        $this->assertSame(get_string('multichoice_needonecorrectoption', 'mod_kahoodle'), $errors['questionconfig']);
        $this->assertEmpty($mc->question_form_validation($rq, ['questionconfig' => "A\n*B\nC"], []));
    }

    /**
     * Without tool_kahoodleplus, a question with several correct answers and responses keeps the one that counted
     */
    public function test_several_correct_answers_with_responses(): void {
        $this->resetAfterTest();
        $rq = $this->set_question_config($this->create_question_with_response("A\n*B\nC"), "A\n*B\n*C");

        $mc = new multichoice();
        $data = (object)['questionconfig' => "A\n*B\nC"];
        $mc->sanitize_question_config_data($rq, $data);
        $this->assertSame("A\n*B\nC", $data->questionconfig);

        $this->expectExceptionMessage(get_string('multichoice_cannotchangecorrectanswer', 'mod_kahoodle'));
        $mc->sanitize_question_config_data($rq, (object)['questionconfig' => "A\nB\n*C"]);
    }

    /**
     * Responses that list several options, saved by tool_kahoodleplus, are shown and counted
     */
    public function test_responses_with_several_options(): void {
        $this->resetAfterTest();
        $rq = $this->create_question_with_config("Apple\n*Banana\nCherry");

        $mc = new multichoice();
        $this->assertSame('Apple; Cherry', $mc->format_response('1,3', $rq));
        $this->assertNull($mc->format_response('1,4', $rq));

        foreach (['1,3', '3', '2'] as $response) {
            $user = $this->getDataGenerator()->create_user();
            $participantid = $this->get_generator()->create_participant([
                'roundid' => $rq->get_round()->get_id(),
                'userid' => $user->id,
            ]);
            $this->get_generator()->create_response([
                'participantid' => $participantid,
                'roundquestionid' => $rq->get_id(),
                'response' => $response,
            ]);
        }
        $result = $mc->export_template_data($rq, constants::STAGE_QUESTION_RESULTS);
        $this->assertSame([1, 1, 2], array_column($result['options'], 'count'));
    }

    /**
     * Form elements move right after another one, also into the gap a removed element leaves, and to the end
     */
    public function test_move_form_element_after(): void {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        $mform = new \MoodleQuickForm('question', 'post', '');
        foreach (['a', 'b', 'c', 'd'] as $name) {
            $mform->addElement('text', $name, $name);
        }
        $move = new \ReflectionMethod(multichoice::class, 'move_form_element_after');
        $order = function () use ($mform): string {
            return join('', array_map(fn($element) => $element->getName(), $mform->_elements));
        };

        $move->invoke(new multichoice(), 'd', 'a', $mform);
        $this->assertSame('adbc', $order());
        // Already in place.
        $move->invoke(new multichoice(), 'd', 'a', $mform);
        $this->assertSame('adbc', $order());
        // After the last element.
        $move->invoke(new multichoice(), 'a', 'c', $mform);
        $this->assertSame('dbca', $order());
        // Into the place of the element that moved.
        $move->invoke(new multichoice(), 'b', 'd', $mform);
        $this->assertSame('dbca', $order());
        $move->invoke(new multichoice(), 'd', 'b', $mform);
        $this->assertSame('bdca', $order());
        // An element that does not exist.
        $move->invoke(new multichoice(), 'b', 'x', $mform);
        $move->invoke(new multichoice(), 'x', 'b', $mform);
        $this->assertSame('bdca', $order());
    }
}
