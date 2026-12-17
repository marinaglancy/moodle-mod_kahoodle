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
use mod_kahoodle\local\entities\statistics;

/**
 * Class multichoice
 *
 * @package    mod_kahoodle
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class multichoice extends base {
    /**
     * Name of the question type
     *
     * @return string
     */
    public function get_display_name(): string {
        return get_string('questiontype_multichoice', 'mod_kahoodle');
    }

    /**
     * How the questionconfig of this type is written, for the descriptions of the web service functions
     *
     * @return string
     */
    public function get_config_description(): string {
        return 'the answers, one per line, 2 to 8 of them; put * before the one correct answer, ' .
            'for example "Paris\n*Rome\nMadrid". Once participants have answered the question, ' .
            'the number of answers and which one is correct cannot change.';
    }

    /**
     * Display options of multiple choice questions, for the descriptions of the web service functions
     *
     * @return string
     */
    public function get_display_options_description(): string {
        return '"shuffleanswers": 1 shows the answers in a random order, a new one in each round, ' .
            '0 shows them in the order they are written.';
    }

    /**
     * Display options of a new multiple choice question, from the plugin settings
     *
     * @return int[]
     */
    public function get_default_display_options(): array {
        return ['shuffleanswers' => (int)!empty(get_config('mod_kahoodle', 'multichoice_shuffleanswers'))];
    }

    /**
     * Display options of a multiple choice question; an option that is not stored is off
     *
     * @param round_question $roundquestion
     * @return int[]
     */
    public function get_display_options(round_question $roundquestion): array {
        $stored = $this->get_stored_display_options($roundquestion);
        return array_replace(['shuffleanswers' => 0], $this->clean_display_options($stored));
    }

    /**
     * Cleans the display options of a multiple choice question
     *
     * @param array $options
     * @return int[]
     */
    public function clean_display_options(array $options): array {
        $cleaned = [];
        // A value that is not a single value, such as a list in the JSON of a web service, is ignored.
        if (isset($options['shuffleanswers']) && is_scalar($options['shuffleanswers'])) {
            $cleaned['shuffleanswers'] = (int)clean_param($options['shuffleanswers'], PARAM_BOOL);
        }
        return $cleaned;
    }

    /**
     * Adds the plugin setting for shuffling the answers of new multiple choice questions
     *
     * @param \admin_settingpage $settings
     */
    public function add_default_settings(\admin_settingpage $settings): void {
        $settings->add(new \admin_setting_configcheckbox(
            'mod_kahoodle/multichoice_shuffleanswers',
            get_string('shuffleanswers', 'mod_kahoodle'),
            get_string('shuffleanswers_help', 'mod_kahoodle'),
            0
        ));
    }

    /**
     * The order of the answers in the round, when they are shuffled
     *
     * @param round_question $roundquestion
     * @return array
     */
    public function get_round_display_state(round_question $roundquestion): array {
        if (!$this->get_display_options($roundquestion)['shuffleanswers']) {
            return [];
        }
        $order = array_keys($this->get_answers_options($roundquestion->get_data()->questionconfig));
        shuffle($order);
        return ['order' => $order];
    }

    /**
     * Type-specific data sanitization
     *
     * @param round_question $roundquestion
     * @param \stdClass $data
     * @return void
     */
    public function sanitize_question_config_data(round_question $roundquestion, \stdClass $data): void {
        $options = $this->parse_answers_options($data->questionconfig ?? null);
        if (empty($options) && $roundquestion->get_id()) {
            // For updates we can just unset the field and not update it.
            unset($data->questionconfig);
            return;
        }

        if (count($options) < 2 || count($options) > 8) {
            throw new \moodle_exception('multichoice_needtwooptions', 'mod_kahoodle');
        }
        $this->check_correct_options($options);

        // If editing an existing question with responses, validate compatible changes.
        if (
            $roundquestion->get_id() &&
                \mod_kahoodle\local\game\questions::question_has_responses($roundquestion->get_question_id())
        ) {
            $currentoptions = $this->get_answers_options($roundquestion->get_data()->questionconfig);
            if (count($options) !== count($currentoptions)) {
                throw new \moodle_exception('multichoice_cannotchangeoptioncount', 'mod_kahoodle');
            }
            $currentcorrect = array_keys(array_filter($currentoptions, fn($o) => $o['iscorrect']));
            $newoptions = $this->get_answers_options($data->questionconfig);
            $newcorrect = array_keys(array_filter($newoptions, fn($o) => $o['iscorrect']));
            if ($currentcorrect !== $newcorrect) {
                throw new \moodle_exception('multichoice_cannotchangecorrectanswer', 'mod_kahoodle');
            }
        }

        $options = array_map(fn($o) => ($o['iscorrect'] ? '*' : '') . clean_param($o['text'], PARAM_TEXT), $options);

        $data->questionconfig = join("\n", $options);
    }

    /**
     * Checks which answer options are marked as correct: exactly one of them
     *
     * @param array $options Answer options as they are written, see parse_answers_options()
     * @throws \moodle_exception
     */
    protected function check_correct_options(array $options): void {
        if (count(array_filter($options, fn($o) => $o['iscorrect'])) !== 1) {
            throw new \moodle_exception('multichoice_needonecorrectoption', 'mod_kahoodle');
        }
    }

    /**
     * Define question type specific form elements
     *
     * @param round_question $roundquestion
     * @param \MoodleQuickForm $mform
     * @return void
     */
    public function question_form_definition(round_question $roundquestion, \MoodleQuickForm $mform): void {
        global $OUTPUT;
        // A question written with tool_kahoodleplus can have several correct answers.
        $written = $this->parse_answers_options($roundquestion->get_data()->questionconfig ?? null);
        if (count(array_filter($written, fn($o) => $o['iscorrect'])) > 1) {
            $warning = get_string('multichoice_needonecorrectoption', 'mod_kahoodle');
            $mform->addElement('html', $OUTPUT->notification($warning, 'warning', false));
        }
        $mform->addElement('textarea', 'questionconfig', get_string('multichoice_answers', 'mod_kahoodle'), [
            'rows' => 5,
            'cols' => 50,
        ]);
        $mform->setType('questionconfig', PARAM_RAW);
        $mform->addHelpButton('questionconfig', 'multichoice_answers', 'mod_kahoodle');
        $mform->addRule('questionconfig', get_string('required'), 'required', null, 'client');

        $this->add_shuffle_answers_element($mform);
    }

    /**
     * Adds the "Shuffle answers" checkbox to the question form
     *
     * @param \MoodleQuickForm $mform
     * @return void
     */
    protected function add_shuffle_answers_element(\MoodleQuickForm $mform): void {
        $mform->addElement(
            'advcheckbox',
            'shuffleanswers',
            get_string('shuffleanswers', 'mod_kahoodle'),
            get_string('shuffleanswers_help', 'mod_kahoodle')
        );
    }

    /**
     * Moves "Shuffle answers" to the start of the "Question behavior" section
     *
     * @param round_question $roundquestion
     * @param \MoodleQuickForm $mform
     * @return void
     */
    public function question_form_after_definition(round_question $roundquestion, \MoodleQuickForm $mform): void {
        $this->move_form_element_after('shuffleanswers', 'behaviorheader', $mform);
    }

    /**
     * Question type specific form validation
     *
     * @param round_question $roundquestion
     * @param array $data
     * @param array $files
     * @return array errors
     */
    public function question_form_validation(round_question $roundquestion, array $data, array $files): array {
        $errors = [];

        try {
            $dataobj = (object)$data;
            $this->sanitize_question_config_data($roundquestion, $dataobj);
            if (empty($dataobj->questionconfig)) {
                $errors['questionconfig'] = get_string('required');
            }
        } catch (\moodle_exception $e) {
            $errors['questionconfig'] = $e->getMessage();
        }

        return $errors;
    }

    /**
     * Export question type specific data for templates
     *
     * @param round_question $roundquestion
     * @param string $stage (one of constants::STAGE_QUESTION_PREVIEW, constants::STAGE_QUESTION, constants::STAGE_QUESTION_RESULTS)
     * @param bool $mockresults Whether to generate mock results data (used when a teacher edits the questions)
     * @return array
     */
    public function export_template_data(round_question $roundquestion, string $stage, bool $mockresults = false): array {
        $options = [];

        if ($stage == constants::STAGE_QUESTION_PREVIEW) {
            // In preview stage, we do not show answers.
            return [];
        }

        $answers = $this->get_answers_options($roundquestion->get_data()->questionconfig);
        if (empty($answers)) {
            return [
                'options' => $options,
                'optioncount' => 0,
                'manyoptions' => false,
            ];
        }

        $letters = constants::MULTICHOICE_SYMBOLS;
        $context = $roundquestion->guess_context();

        if ($stage == constants::STAGE_QUESTION_RESULTS) {
            $answerscount = $this->get_answers_count($roundquestion, $mockresults);
            $maxanswerscount = max(1, ...$answerscount);
        }

        foreach ($this->get_display_order($roundquestion, count($answers)) as $position => $index) {
            $answer = $answers[$index];
            $option = [
                'optionnumber' => $index + 1,
                'position' => $position + 1,
                'letter' => $letters[$position] ?? (string)($position + 1),
                'text' => format_string($answer['text'], true, ['context' => $context]),
            ];
            if ($stage == constants::STAGE_QUESTION_RESULTS) {
                $option['iscorrect'] = $answer['iscorrect'];
                $option['count'] = $answerscount[$index];
                $heightpercent = (int)round(100.0 * $answerscount[$index] / $maxanswerscount);
                $option['heightpercent'] = $heightpercent;
                $option['isshort'] = $heightpercent < 25;
            }
            $options[] = $option;
        }

        return [
            'options' => $options,
            'optioncount' => count($options),
            'manyoptions' => count($options) > 4,
        ];
    }

    /**
     * Export question type specific data for templates
     *
     * This method returns an array of data specific to this question type
     * that will be JSON-encoded and passed to the template via JavaScript.
     * The JS will decode it and merge with the main template data.
     *
     * @param participant $participant The participant
     * @param round_question $roundquestion
     * @param string $stage (one of constants::STAGE_QUESTION_PREVIEW, constants::STAGE_QUESTION, constants::STAGE_QUESTION_RESULTS)
     * @return array
     */
    public function export_template_data_participant(
        participant $participant,
        round_question $roundquestion,
        string $stage
    ): array {
        $options = [];

        if ($stage == constants::STAGE_QUESTION_PREVIEW) {
            // In preview stage, we do not show answers.
            return [];
        }

        $answers = $this->get_answers_options($roundquestion->get_data()->questionconfig);
        if (empty($answers)) {
            return [
                'options' => $options,
                'optioncount' => 0,
                'manyoptions' => false,
            ];
        }

        $letters = constants::MULTICHOICE_SYMBOLS;

        // Participants answer by the place of the option, see normalise_response().
        for ($position = 1; $position <= count($answers); $position++) {
            $options[] = [
                'optionnumber' => $position,
                'position' => $position,
                'letter' => $letters[$position - 1] ?? (string)$position,
            ];
        }

        return [
            'options' => $options,
            'optioncount' => count($options),
            'manyoptions' => count($options) > 4,
        ];
    }

    /**
     * Order in which the answer options are shown
     *
     * Shuffled answers follow the order saved for the round when it started. The statistics of all rounds keep the
     * order in which the options were entered.
     *
     * @param round_question $roundquestion
     * @param int $count Number of answer options
     * @return int[] Indexes of the options, in the order they are shown
     */
    protected function get_display_order(round_question $roundquestion, int $count): array {
        $order = range(0, $count - 1);
        if ($roundquestion->get_round() instanceof statistics) {
            return $order;
        }
        $saved = $roundquestion->get_display_state()['order'] ?? null;
        if (!is_array($saved)) {
            return $order;
        }
        $saved = array_map('intval', $saved);
        $sorted = $saved;
        sort($sorted);
        // An edit during the round can change the number of options; then they are shown as entered.
        return $sorted === $order ? $saved : $order;
    }

    /**
     * Answer options as the game uses them: only the first option marked as correct is correct
     *
     * Questions written with tool_kahoodleplus can have several correct answers. Without it, the first one counts.
     *
     * @param string|null $questionconfig
     * @return array{iscorrect: bool, text: string}[]
     */
    protected function get_answers_options(?string $questionconfig): array {
        $options = $this->parse_answers_options($questionconfig);
        $hascorrect = false;
        foreach ($options as $index => $option) {
            if ($option['iscorrect'] && $hascorrect) {
                $options[$index]['iscorrect'] = false;
            }
            $hascorrect = $hascorrect || $option['iscorrect'];
        }
        return $options;
    }

    /**
     * Answer options as they are written, with each option that starts with an asterisk marked as correct
     *
     * @param string|null $questionconfig
     * @return array{iscorrect: bool, text: string}[]
     */
    protected function parse_answers_options(?string $questionconfig): array {
        $lines = preg_split('/\r\n|\r|\n/', $questionconfig ?? '', -1, PREG_SPLIT_NO_EMPTY);
        $lines = array_filter(array_map(fn($o) => trim("" . $o), $lines), fn($o) => strlen($o) > 0);
        $options = [];
        foreach ($lines as $line) {
            $text = trim($line);
            $iscorrect = str_starts_with($text, '*');
            $text = $iscorrect ? substr($text, 1) : $text;
            $options[] = [
                'text' => $text,
                'iscorrect' => $iscorrect,
            ];
        }
        return $options;
    }

    /**
     * Returns the number of participants answers for each answer option
     *
     * @param round_question $roundquestion
     * @param bool $mockresults
     * @return int[]
     */
    protected function get_answers_count(round_question $roundquestion, bool $mockresults = false): array {
        global $DB;

        $answers = $this->get_answers_options($roundquestion->get_data()->questionconfig);
        $answerscount = array_fill(0, count($answers), 0);

        if ($mockresults) {
            // Generate some mock results for teacher preview.
            for ($i = 0; $i < count($answers); $i++) {
                $answerscount[$i] = rand(0, 10);
            }
            return $answerscount;
        }

        // Get actual response counts from database.
        if ($roundquestion->get_round() instanceof statistics) {
            // The roundquestion object is a mock object, in fact, we want all
            // responses to this question in all rounds where it was used.
            $questionid = $roundquestion->get_data()->questionid;
            $sql = "SELECT resp.response, COUNT(*) as cnt
                    FROM {kahoodle_responses} resp
                    JOIN {kahoodle_round_questions} rq ON rq.id = resp.roundquestionid
                    JOIN {kahoodle_rounds} r ON r.id = rq.roundid
                    JOIN {kahoodle_question_versions} qv ON qv.id = rq.questionversionid
                    WHERE qv.questionid = :questionid
                    AND (r.currentstage = :stagerevision OR r.currentstage = :stagearchived)
                GROUP BY resp.response";
            $params = [
                'questionid' => $questionid,
                'stagerevision' => constants::STAGE_REVISION,
                'stagearchived' => constants::STAGE_ARCHIVED,
            ];
        } else {
            // Responses from this round only.
            $sql = "SELECT resp.response, COUNT(*) as cnt
                FROM {kahoodle_responses} resp
                WHERE resp.roundquestionid = :roundquestionid
            GROUP BY resp.response";
            $params = ['roundquestionid' => $roundquestion->get_id()];
        }

        $records = $DB->get_records_sql($sql, $params);
        foreach ($records as $record) {
            // A response lists several options when participants could choose several (tool_kahoodleplus).
            foreach (explode(',', (string)$record->response) as $optionnumber) {
                $index = (int)$optionnumber - 1;
                if (isset($answerscount[$index])) {
                    // Add up, because responses saved before they were normalised may spell an option differently.
                    $answerscount[$index] += (int)$record->cnt;
                }
            }
        }

        return $answerscount;
    }

    /**
     * The number of the option a participant chose, from its place on their screen
     *
     * With shuffled answers the participant's page numbers the options by where they are shown, so that it does not
     * tell the order in which they were entered. Spellings such as "01" or "1 " become "1".
     *
     * @param round_question $roundquestion The question
     * @param string $response The place of the chosen option on the participant's screen (1-based) as a string
     * @return string The option number (1-based) as a string, "0" if there is no such place
     */
    public function normalise_response(round_question $roundquestion, string $response): string {
        $count = count($this->get_answers_options($roundquestion->get_data()->questionconfig));
        $order = $this->get_display_order($roundquestion, $count);
        $index = $order[(int)$response - 1] ?? -1;
        return (string)($index + 1);
    }

    /**
     * Validate a participant's answer for multichoice questions
     *
     * @param round_question $roundquestion The question
     * @param string $response The option number (1-based) as a string
     * @return bool|null True if correct, false if incorrect, null if invalid
     */
    public function validate_answer(round_question $roundquestion, string $response): ?bool {
        $optionnumber = (int)$response;
        $options = $this->get_answers_options($roundquestion->get_data()->questionconfig);

        // Invalid option number - return null to indicate invalid answer.
        if ($optionnumber < 1 || $optionnumber > count($options)) {
            return null;
        }

        // Return whether the selected option is correct.
        return $options[$optionnumber - 1]['iscorrect'];
    }

    /**
     * Format response for display in reports
     *
     * @param string|null $response
     * @param round_question $roundquestion
     * @return string|null
     */
    public function format_response(?string $response, round_question $roundquestion): ?string {
        if (!$response) {
            return null;
        }

        $options = $this->get_answers_options($roundquestion->get_data()->questionconfig);
        $texts = [];
        // A response lists several options when participants could choose several (tool_kahoodleplus).
        foreach (explode(',', $response) as $optionnumber) {
            $optionnumber = (int)$optionnumber;
            // Invalid option number - return null to indicate no answer.
            if ($optionnumber < 1 || $optionnumber > count($options)) {
                return null;
            }
            $texts[] = format_string($options[$optionnumber - 1]['text']);
        }
        return join('; ', $texts);
    }
}
