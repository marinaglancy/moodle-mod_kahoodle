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

namespace mod_kahoodle\local\entities;

use mod_kahoodle\constants;
use moodle_url;
use stdClass;

/**
 * Represents a question in a Kahoodle round
 *
 * @package    mod_kahoodle
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class round_question {
    /** @var stdClass The round question record */
    protected stdClass $data;
    /** @var round|null The round entity, lazy loaded */
    protected ?round $round = null;
    /** @var \mod_kahoodle\local\questiontypes\base|null The question type instance */
    protected ?\mod_kahoodle\local\questiontypes\base $type = null;
    /** @var int|null Number of the question as it is played, when the round has set it */
    protected ?int $questionnumber = null;

    /**
     * Protected constructor
     *
     * @param stdClass $data The round question record
     */
    protected function __construct(stdClass $data) {
        $this->data = $data;
    }

    /**
     * Get SQL to select all fields needed to create round question entity
     *
     * @return string
     */
    protected static function get_fields_sql(): string {
        $fields = array_merge(
            ["rq.id", "rq.roundid", "rq.questionversionid", "rq.sortorder", "rq.timecreated", "rq.timemodified"],
            array_map(fn($field) => "rq.$field", constants::FIELDS_ROUND_QUESTION),
            ["rq.displaystate", "qv.questionid", "qv.version"],
            array_map(fn($field) => "qv.$field", constants::FIELDS_QUESTION_VERSION),
            ["q.kahoodleid", "q.questiontype"],
            ['k.questionformat'] // Kahoodle field needed to determine question text format.
        );

        return 'SELECT ' . implode(', ', $fields) . '
            FROM {kahoodle_round_questions} rq
            JOIN {kahoodle_question_versions} qv ON rq.questionversionid = qv.id
            JOIN {kahoodle_questions} q ON qv.questionid = q.id
            JOIN {kahoodle} k ON q.kahoodleid = k.id';
    }

    /**
     * Create a round question instance from a round question ID
     *
     * @param int $id The round question ID
     * @return self
     */
    public static function create_from_round_question_id(int $id): self {
        global $DB;
        $record = $DB->get_record_sql(self::get_fields_sql() .
            ' WHERE rq.id = ?', [$id], MUST_EXIST);
        return new self($record);
    }

    /**
     * Create a round question instance from a question ID and optional round
     *
     * @param int $id The question ID
     * @param round|null $round Optional round entity
     * @return self
     */
    public static function create_from_question_id(int $id, ?round $round = null): self {
        global $DB;
        if (!$round) {
            $question = $DB->get_record('kahoodle_questions', ['id' => $id], 'id, kahoodleid', MUST_EXIST);
            $round = \mod_kahoodle\local\game\questions::get_last_round($question->kahoodleid);
        }
        $record = $DB->get_record_sql(self::get_fields_sql() .
            ' WHERE q.id = ? AND rq.roundid = ?', [$id, $round->get_id()], MUST_EXIST);
        $q = new self($record);
        $q->round = $round;
        return $q;
    }

    /**
     * Create an instance from a record where some fields may be missing, used in report formatters
     *
     * The record may contain fields from multiple tables (see get_fields_sql()):
     * - From kahoodle_round_questions: id, roundid, questionversionid, sortorder, timecreated, timemodified,
     *   questionpreviewduration, questionduration, questionresultsduration, maxpoints, minpoints
     * - From kahoodle_question_versions: questionid, version, questiontext, questionconfig
     * - From kahoodle_questions: kahoodleid, questiontype
     * - From kahoodle: questionformat
     *
     * @param stdClass $record Record with some or all of the fields listed above
     * @param round|null $round Optional round entity
     * @return round_question
     */
    public static function create_from_partial_record(stdClass $record, ?round $round = null): self {
        $q = new self($record);
        if ($round !== null) {
            $q->round = $round;
        }
        return $q;
    }

    /**
     * Get all round questions for a given round, in the order of the questions list
     *
     * @param round $round The round entity
     * @return round_question[]
     */
    public static function get_all_questions_for_round(round $round): array {
        global $DB;
        $records = $DB->get_records_sql(self::get_fields_sql() .
            ' WHERE rq.roundid = ? ORDER BY rq.sortorder ASC', [$round->get_id()]);
        $questions = [];
        foreach ($records as $record) {
            $q = new self($record);
            $q->round = $round;
            $questions[] = $q;
        }
        return $questions;
    }

    /**
     * Create a new round question instance for a given round and question type
     *
     * @param round $round The round entity
     * @param string|null $questiontype The question type
     * @return self
     */
    public static function new_for_round_and_type(round $round, ?string $questiontype = null): self {
        global $DB;
        $type = $questiontype !== null ?
            \mod_kahoodle\local\game\questions::get_question_type_instance_or_default($questiontype) :
            \mod_kahoodle\local\game\questions::get_default_question_type();

        $record = (object)[
            'id' => 0,
            'roundid' => $round->get_id(),
            'questionversionid' => 0,
            'sortorder' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
            'questionid' => 0,
            'version' => 0,
            'kahoodleid' => $round->get_kahoodleid(),
            'questiontype' => $type->get_type(),
            'questionformat' => $round->get_kahoodle()->questionformat,
            'displaystate' => null,
        ];
        foreach (constants::FIELDS_ROUND_QUESTION as $field) {
            $record->$field = null;
        }
        foreach (constants::FIELDS_QUESTION_VERSION as $field) {
            $record->$field = null;
        }
        $q = new self($record);
        $q->round = $round;
        $q->type = $type;
        return $q;
    }

    /**
     * Get the round entity for this question
     *
     * @return round
     */
    public function get_round(): round {
        if ($this->round === null) {
            $this->round = round::create_from_id($this->data->roundid);
        }
        return $this->round;
    }

    /**
     * Whether the type of this question is available on the site
     *
     * A question of a type that is not available, for example of tool_kahoodleplus when it is not installed,
     * is skipped in the game and can only be deleted.
     *
     * @return bool
     */
    public function has_question_type(): bool {
        return \mod_kahoodle\local\game\questions::get_question_type_instance("" . $this->data->questiontype) !== null;
    }

    /**
     * Throw an exception if the type of this question is not available on the site
     *
     * @throws \moodle_exception
     */
    public function require_question_type(): void {
        if (!$this->has_question_type()) {
            throw new \moodle_exception('questiontypemissing_error', 'mod_kahoodle', '', s($this->data->questiontype));
        }
    }

    /**
     * Get the question type instance for this question
     *
     * A question of a type that is not available gets the default type.
     *
     * @return \mod_kahoodle\local\questiontypes\base
     */
    public function get_question_type(): \mod_kahoodle\local\questiontypes\base {
        if ($this->type === null) {
            $this->type = \mod_kahoodle\local\game\questions::get_question_type_instance_or_default("" . $this->data->questiontype);
        }
        return $this->type;
    }

    /**
     * Get the round question ID
     *
     * @return int
     */
    public function get_id(): int {
        return $this->data->id;
    }

    /**
     * Get the question ID
     *
     * @return int
     */
    public function get_question_id(): int {
        return $this->data->questionid;
    }

    /**
     * Get the round question data record
     *
     * @return stdClass
     */
    public function get_data(): stdClass {
        return $this->data;
    }

    /**
     * State of the question that the round saved when it started, such as the order of shuffled answers
     *
     * @return array Empty when the round has not started or saved nothing
     */
    public function get_display_state(): array {
        $state = json_decode($this->data->displaystate ?? '', true);
        return is_array($state) ? $state : [];
    }

    /**
     * Number of the question in the round as it is played, starting from 1
     *
     * It is the place in the questions list, unless the round put the questions in a random order when it started.
     * The round numbers the questions again when it skips questions of a type that is not available.
     *
     * @return int
     */
    public function get_question_number(): int {
        return $this->questionnumber ?? (int)($this->get_display_state()['position'] ?? $this->data->sortorder);
    }

    /**
     * Set the number of the question as it is played
     *
     * @param int $questionnumber
     */
    public function set_question_number(int $questionnumber): void {
        $this->questionnumber = $questionnumber;
    }

    /**
     * In most cases we can use the page context and save on DB queries
     *
     * @return \context_module
     */
    public function guess_context(): \context_module {
        global $PAGE;
        if (
            $PAGE->context->contextlevel == CONTEXT_MODULE &&
                $PAGE->cm &&
                $PAGE->activityrecord->id == $this->data->kahoodleid &&
                $PAGE->cm->modname == 'kahoodle'
        ) {
            return $PAGE->context;
        } else {
            return $this->get_round()->get_context();
        }
    }

    /**
     * Full formatted question text for display
     *
     * @return string
     */
    public function display_question_text(): string {
        $data = $this->data;
        $text = $data->questiontext ?? '';
        $context = $this->guess_context();
        $options = ['context' => $context];
        if (defined('BEHAT_SITE_RUNNING') && BEHAT_SITE_RUNNING) {
            // In behat generators the filter cache is sometimes outdated.
            $options['filter'] = false;
        }

        if ($this->data->questionformat == constants::QUESTIONFORMAT_RICHTEXT) {
            // Rich text format.
            $text = file_rewrite_pluginfile_urls(
                $text,
                'pluginfile.php',
                $context->id,
                'mod_kahoodle',
                constants::FILEAREA_QUESTION_IMAGE,
                $data->questionversionid
            );
            $text = format_text($text, FORMAT_HTML, $options);
            return $text;
        }

        // Plain text format.
        $text = '<h3>' . format_text($text, FORMAT_MOODLE, $options) . '</h3>';
        return $text;
    }

    /**
     * Preview question text, used in a report
     *
     * @return string
     */
    public function preview_question_text(): string {
        $value = $this->data->questiontext;
        if ($value === null || $value === '') {
            return '';
        }
        $options = ['context' => $this->guess_context()];
        if (defined('BEHAT_SITE_RUNNING') && BEHAT_SITE_RUNNING) {
            // In behat generators the filter cache is sometimes outdated.
            $options['filter'] = false;
        }

        if ($this->data->questionformat != constants::QUESTIONFORMAT_RICHTEXT) {
            // Plain text, no need to rewrite URLs.
            return format_text($value, FORMAT_MOODLE, $options);
        }

        // TODO only take contents within the <h3> tag.
        $value = strip_tags($value, '<b><strong><i><em><u>'); // Strip most tags for preview.
        return format_text($value, FORMAT_HTML, $options);
    }

    /**
     * All files (normally images) used in this question
     *
     * @return \stored_file[]
     */
    public function get_question_files(): array {
        $fs = get_file_storage();
        return $fs->get_area_files(
            $this->guess_context()->id,
            'mod_kahoodle',
            constants::FILEAREA_QUESTION_IMAGE,
            $this->data->questionversionid,
            'filename',
            false
        );
    }

    /**
     * Preview question images, used in a report
     *
     * @return string
     */
    public function preview_question_images(): string {
        $isrichtext = $this->data->questionformat == constants::QUESTIONFORMAT_RICHTEXT;
        if ($isrichtext) {
            // Extract all file names from the question text.
            preg_match_all('/@@PLUGINFILE@@\/[^\s"\']+/', $this->data->questiontext, $matches);
            $filenames = array_map(fn($match) => urldecode(substr($match, strlen('@@PLUGINFILE@@'))), $matches[0]);
            if (!$filenames) {
                return '';
            }
        }
        $files = $this->get_question_files();
        if ($isrichtext) {
            // Filter only files that are referenced in the question text.
            $files = array_filter($files, fn($file) => in_array($file->get_filepath() . $file->get_filename(), $filenames));
        }

        // Return HTML with all images.
        $html = '';
        foreach ($files as $file) {
            $url = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            );
            $html .= \html_writer::empty_tag('img', [
                'src' => $url,
                // TODO define and use CSS class for the images.
                'style' => 'max-width:70px; max-height:70px; margin:2px;',
                'alt' => s($file->get_filename()),
            ]);
        }
        return $html;
    }

    /**
     * Stage duration in seconds
     *
     * @param string $stage Question stage (one of constants::STAGE_QUESTION_PREVIEW, STAGE_QUESTION, STAGE_QUESTION_RESULTS)
     * @return int
     */
    public function get_stage_duration(string $stage): int {
        if ($stage === constants::STAGE_QUESTION_PREVIEW) {
            return $this->data->questionpreviewduration ?? $this->get_round()->get_kahoodle()->questionpreviewduration;
        } else if ($stage === constants::STAGE_QUESTION) {
            return $this->data->questionduration ?? $this->get_round()->get_kahoodle()->questionduration;
        } else if ($stage === constants::STAGE_QUESTION_RESULTS) {
            return $this->data->questionresultsduration ?? $this->get_round()->get_kahoodle()->questionresultsduration;
        } else if ($stage === constants::STAGE_LEADERS) {
            // Live game shows leaderboard after each question, unless the question type says otherwise.
            // No leaderboard after the last question.
            return $this->get_question_type()->show_leaderboard($this) ? constants::DEFAULT_LEADERS_DURATION : 0;
        } else {
            return 0;
        }
    }

    /**
     * Maximum points for this question, 0 means it is not graded
     *
     * Questions of a type that is not graded always have 0.
     *
     * @return int
     */
    public function get_max_points(): int {
        if (!$this->get_question_type()->is_graded()) {
            return 0;
        }
        return $this->data->maxpoints ?? $this->get_round()->get_kahoodle()->maxpoints;
    }
}
