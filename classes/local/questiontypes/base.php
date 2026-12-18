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
use mod_kahoodle\local\game\questions;

/**
 * Class base
 *
 * @package    mod_kahoodle
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /**
     * Get the name of the question type
     *
     * @return string
     */
    public function get_type(): string {
        // Last part of the namespaced class name.
        $parts = explode('\\', static::class);
        return end($parts);
    }

    /**
     * Name of the question type
     *
     * @return string
     */
    abstract public function get_display_name(): string;

    /**
     * How the questionconfig of this type is written, for the descriptions of the web service functions
     *
     * One or two plain English sentences. Empty when the type needs no configuration.
     *
     * @return string
     */
    public function get_config_description(): string {
        return '';
    }

    /**
     * Display options of this question type, for the descriptions of the web service functions
     *
     * Plain English that names each option and the values it takes. Empty when the type has no display options.
     *
     * @return string
     */
    public function get_display_options_description(): string {
        return '';
    }

    /**
     * Display options of a new question
     *
     * The keys are the names of the options, which are also the names of their fields in the question form.
     *
     * @return array Option values keyed by option name, empty when the type has no display options
     */
    public function get_default_display_options(): array {
        return [];
    }

    /**
     * Display options of a question
     *
     * @param round_question $roundquestion
     * @return array Option values, with the same keys as get_default_display_options()
     */
    public function get_display_options(round_question $roundquestion): array {
        return [];
    }

    /**
     * Cleans display options that the question form or a web service function gives
     *
     * @param array $options Options as given, which can have any keys and values
     * @return array Only the options of this type that are given, with their values cleaned
     */
    public function clean_display_options(array $options): array {
        return [];
    }

    /**
     * Adds the plugin settings with the defaults of the display options for new questions
     *
     * @param \admin_settingpage $settings
     */
    public function add_default_settings(\admin_settingpage $settings): void {
    }

    /**
     * Display options of a question as stored for its version, not cleaned
     *
     * @param round_question $roundquestion
     * @return array
     */
    final protected function get_stored_display_options(round_question $roundquestion): array {
        $stored = json_decode($roundquestion->get_data()->displayoptions ?? '', true);
        return is_array($stored) ? $stored : [];
    }

    /**
     * State of a question that is saved for a round when the round starts, such as the order of the answers
     *
     * It is not saved again when the question is edited during the round, so the question looks the same to everybody
     * for the whole round and later in its results.
     *
     * The round saves it as JSON in kahoodle_round_questions.displaystate. The key "position" is the round's own, for
     * the place where the question is played when the questions are shuffled.
     *
     * @param round_question $roundquestion
     * @return array Empty when there is nothing to save
     */
    public function get_round_display_state(round_question $roundquestion): array {
        return [];
    }

    /**
     * Whether answers to questions of this type earn points
     *
     * Questions of a type that is not graded have no points fields, and their maximum points are 0.
     *
     * @return bool
     */
    public function is_graded(): bool {
        return true;
    }

    /**
     * Whether the game shows the leaderboard after this question
     *
     * There is never a leaderboard after the last question.
     *
     * @param round_question $roundquestion
     * @return bool
     */
    public function show_leaderboard(round_question $roundquestion): bool {
        return $roundquestion->get_max_points() > 0;
    }

    /**
     * Result of a participant's answer, which the results screen shows to the participant
     *
     * @param round_question $roundquestion
     * @param \stdClass $response Record from kahoodle_responses
     * @return string One of constants::RESULT_CORRECT, RESULT_PARTIAL, RESULT_INCORRECT, RESULT_RECEIVED
     */
    public function get_result_status(round_question $roundquestion, \stdClass $response): string {
        return $response->iscorrect ? constants::RESULT_CORRECT : constants::RESULT_INCORRECT;
    }

    /**
     * Text that the results screen shows to a participant for the result of their answer
     *
     * @param round_question $roundquestion
     * @param string $status One of constants::RESULT_CORRECT, RESULT_PARTIAL, RESULT_INCORRECT, RESULT_RECEIVED
     * @return string
     */
    public function get_result_text(round_question $roundquestion, string $status): string {
        return match ($status) {
            constants::RESULT_CORRECT => get_string('correct', 'mod_kahoodle'),
            constants::RESULT_PARTIAL => get_string('partiallycorrect', 'mod_kahoodle'),
            constants::RESULT_INCORRECT => get_string('incorrect', 'mod_kahoodle'),
            default => get_string('answerreceived', 'mod_kahoodle'),
        };
    }

    /**
     * Returns the name of the template for this question type and role/stage (either type-specific or basic)
     *
     * Type-specific templates are in questiontypes/TYPE/ROLE_STAGE.mustache, first in the plugin of the question type,
     * then in mod_kahoodle, so that a type in another plugin that replaces a type of the same name in mod_kahoodle
     * only needs the templates it changes.
     *
     * @param string $role Role of the user (facilitator/participant)
     * @param string $stage Stage name (question preview/question/results)
     * @return string
     */
    public function get_template(string $role, string $stage): string {
        // Mdlcode uses: template 'mod_kahoodle/questiontypes/multichoice/facilitator_question'.
        // Mdlcode uses: template 'mod_kahoodle/questiontypes/multichoice/facilitator_results'.
        // Mdlcode uses: template 'mod_kahoodle/questiontypes/multichoice/participant_question'.
        $components = array_unique([strtok(static::class, '\\'), 'mod_kahoodle']);
        foreach ($components as $component) {
            $template = $component . '/questiontypes/' . $this->get_type() . '/' . $role . '_' . $stage;
            try {
                \core\output\mustache_template_finder::get_template_filepath($template);
                return $template;
            // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
            } catch (\moodle_exception $e) {
                // Template not found, try the next place or use fallback.
            }
        }
        // Mdlcode returns: template.
        // Mdlcode assume-optional: $this->get_type() ['multiplechoice'].
        // Mdlcode assume: $role ['facilitator', 'participant'].
        return 'mod_kahoodle/' . $role . '/' . $stage;
    }

    /**
     * Sanitizes the data before adding/editing a question.
     *
     * @param round_question $roundquestion
     * @param \stdClass $data
     * @return void
     */
    final public function sanitize_data(round_question $roundquestion, \stdClass $data): void {
        $this->pack_display_options($roundquestion, $data);
        $allowedfields = array_merge(
            constants::FIELDS_QUESTION_VERSION,
            constants::FIELDS_ROUND_QUESTION,
            ['imagedraftitemid']
        );
        $datafields = array_keys(get_object_vars($data));
        foreach ($datafields as $field) {
            if (!in_array($field, $allowedfields, true)) {
                unset($data->{$field});
            }
        }

        // Validate numeric fields — throw on first error.
        $validationerrors = questions::validate_question_data($data, $roundquestion);
        if (!empty($validationerrors)) {
            $firstfield = array_key_first($validationerrors);
            throw new \moodle_exception('errorgeneral', 'mod_kahoodle', '', $firstfield . ': ' . $validationerrors[$firstfield]);
        }

        // Sanitize questionduration: 0 means "use default".
        if (isset($data->questionduration) && $data->questionduration !== null && (int)$data->questionduration === 0) {
            unset($data->questionduration);
        }

        // Clean questiontext if set. Use format based on kahoodle's questionformat setting.
        $kahoodle = $roundquestion->get_round()->get_kahoodle();
        if (isset($data->questiontext) && $data->questiontext !== null) {
            $format = ($kahoodle->questionformat == constants::QUESTIONFORMAT_RICHTEXT) ? FORMAT_HTML : FORMAT_MOODLE;
            $data->questiontext = clean_text($data->questiontext, $format);
        }

        $this->sanitize_question_config_data($roundquestion, $data);
    }

    /**
     * Store the display options given as JSON (web services) or as separate fields (the form) as JSON
     *
     * Options that are not given keep their stored values, and a new question takes the type's defaults. The question
     * type cleans the given values. When nothing changes, displayoptions is left out, so that editing the question
     * does not make a new version.
     *
     * @param round_question $roundquestion
     * @param \stdClass $data
     */
    private function pack_display_options(round_question $roundquestion, \stdClass $data): void {
        $given = [];
        if (isset($data->displayoptions) && $data->displayoptions !== '') {
            $given = json_decode($data->displayoptions, true);
            if (!is_array($given)) {
                $error = get_string('error_displayoptions', 'mod_kahoodle');
                throw new \moodle_exception('errorgeneral', 'mod_kahoodle', '', 'displayoptions: ' . $error);
            }
        }
        unset($data->displayoptions);

        $isnew = !$roundquestion->get_id();
        $current = $isnew ? $this->get_default_display_options() : $this->get_display_options($roundquestion);
        foreach (array_keys($current) as $name) {
            if (isset($data->$name)) {
                $given[$name] = $data->$name;
            }
        }
        $options = array_replace($current, $this->clean_display_options($given));
        if ($current && ($isnew || $options !== $current)) {
            $data->displayoptions = json_encode($options);
        }
    }

    /**
     * Type-specific data sanitization
     *
     * @param round_question $roundquestion
     * @param \stdClass $data
     * @return void
     */
    abstract public function sanitize_question_config_data(round_question $roundquestion, \stdClass $data): void;

    /**
     * Define question type specific form elements
     *
     * @param round_question $roundquestion
     * @param \MoodleQuickForm $mform
     * @return void
     */
    abstract public function question_form_definition(round_question $roundquestion, \MoodleQuickForm $mform): void;

    /**
     * Move question type specific form elements once the whole form is defined
     *
     * Called from the form's after_definition(), so that a type can move the elements it added in
     * question_form_definition() to the "Question behavior" section, see move_form_element_after().
     *
     * @param round_question $roundquestion
     * @param \MoodleQuickForm $mform
     * @return void
     */
    public function question_form_after_definition(round_question $roundquestion, \MoodleQuickForm $mform): void {
    }

    /**
     * Moves a form element right after another one; nothing happens when one of them does not exist
     *
     * @param string $elementname The element to move
     * @param string $prevelement The element it comes after
     * @param \MoodleQuickForm $mform
     * @return void
     */
    protected function move_form_element_after(string $elementname, string $prevelement, \MoodleQuickForm $mform): void {
        if (!$mform->elementExists($prevelement) || !$mform->elementExists($elementname)) {
            return;
        }
        $element = $mform->removeElement($elementname, false);
        // The removed element leaves a gap in the list, so insert before the next element that is still there.
        $previndex = $mform->_elementIndex[$prevelement];
        foreach (array_keys($mform->_elements) as $index) {
            if ($index > $previndex) {
                $mform->insertElementBefore($element, $mform->_elements[$index]->getName());
                return;
            }
        }
        $mform->addElement($element);
    }

    /**
     * Values of the type-specific form elements, from the stored question
     *
     * @param round_question $roundquestion
     * @return array
     */
    public function question_form_set_data(round_question $roundquestion): array {
        return ['questionconfig' => $roundquestion->get_data()->questionconfig ?? null];
    }

    /**
     * The questionconfig of the question, from the submitted type-specific form elements
     *
     * @param \stdClass $data Data submitted in the question form
     * @return string|null
     */
    public function question_form_get_config(\stdClass $data): ?string {
        return !empty($data->questionconfig) ? $data->questionconfig : null;
    }

    /**
     * Question type specific form validation
     *
     * @param round_question $roundquestion
     * @param array $data
     * @param array $files
     * @return array errors
     */
    abstract public function question_form_validation(round_question $roundquestion, array $data, array $files): array;

    /**
     * Export question type specific data for templates
     *
     * This method returns an array of data specific to this question type
     * that will be JSON-encoded and passed to the template via JavaScript.
     * The JS will decode it and merge with the main template data.
     *
     * Note: the round question's round may be an instance of
     * {@see \mod_kahoodle\local\entities\statistics} (a pseudo-round representing
     * aggregated data across all completed rounds). Question types should handle
     * this case when retrieving response data (e.g. aggregate responses across
     * all rounds instead of a single round).
     *
     * @param round_question $roundquestion real round question or a stub
     * @param string $stage (one of constants::STAGE_QUESTION_PREVIEW, constants::STAGE_QUESTION, constants::STAGE_QUESTION_RESULTS)
     * @param bool $mockresults Whether to generate mock results data (used when a teacher edits the questions)
     * @return array
     */
    abstract public function export_template_data(round_question $roundquestion, string $stage, bool $mockresults = false): array;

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
    abstract public function export_template_data_participant(
        participant $participant,
        round_question $roundquestion,
        string $stage
    ): array;

    /**
     * Normalise a participant's answer before it is validated and stored
     *
     * Different spellings of the same answer must be stored the same way,
     * otherwise they are counted as different answers in the results.
     *
     * @param round_question $roundquestion The question
     * @param string $response The participant's answer as it was sent from the browser
     * @return string
     */
    public function normalise_response(round_question $roundquestion, string $response): string {
        return $response;
    }

    /**
     * Validate a participant's answer
     *
     * @param round_question $roundquestion The question
     * @param string $response The participant's answer
     * @return bool|null True if correct, false if incorrect or the question has no correct answer, null if invalid
     */
    abstract public function validate_answer(round_question $roundquestion, string $response): ?bool;

    /**
     * The share of the points that a participant's answer earns
     *
     * By default all of them when validate_answer() says that the answer is correct. A type that gives partial points
     * returns less than 1 for a partly correct answer; only an answer with 1 counts as correct.
     *
     * @param round_question $roundquestion The question
     * @param string $response The participant's answer, as normalise_response() returns it
     * @return float|null From 0 to 1, null if the answer is invalid
     */
    public function get_answer_fraction(round_question $roundquestion, string $response): ?float {
        $iscorrect = $this->validate_answer($roundquestion, $response);
        return $iscorrect === null ? null : (float)$iscorrect;
    }

    /**
     * Format response for display in reports
     *
     * @param string|null $response
     * @param round_question $roundquestion
     * @return string|null
     */
    abstract public function format_response(?string $response, round_question $roundquestion): ?string;
}
