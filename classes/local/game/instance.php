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

namespace mod_kahoodle\local\game;

use mod_kahoodle\constants;
use mod_kahoodle\local\entities\participant;
use mod_kahoodle\local\entities\round;
use mod_kahoodle\local\entities\statistics;
use moodle_exception;

/**
 * API class for Kahoodle instance management
 *
 * @package    mod_kahoodle
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class instance {
    /**
     * Create a new Kahoodle instance
     *
     * @param \stdClass $moduleinstance Instance data
     * @param int|null $coursemoduleid Optional course module ID for completion event
     * @return int New instance ID
     */
    public static function create_instance(\stdClass $moduleinstance, ?int $coursemoduleid = null): int {
        global $DB;

        $moduleinstance->timecreated = time();
        $moduleinstance->timemodified = time();
        self::pack_display_options($moduleinstance, self::get_default_display_options());

        $id = $DB->insert_record('kahoodle', $moduleinstance);

        // Update completion date event if course module ID is provided.
        if ($coursemoduleid) {
            $completiontimeexpected = !empty($moduleinstance->completionexpected) ? $moduleinstance->completionexpected : null;
            \core_completion\api::update_completion_date_event(
                $coursemoduleid,
                'kahoodle',
                $id,
                $completiontimeexpected
            );
        }

        return $id;
    }

    /**
     * Update an existing Kahoodle instance
     *
     * @param \stdClass $moduleinstance Instance data (must include id field)
     * @param int|null $coursemoduleid Optional course module ID for completion event
     * @return bool True on success
     */
    public static function update_instance(\stdClass $moduleinstance, ?int $coursemoduleid = null): bool {
        global $DB;

        $moduleinstance->timemodified = time();
        self::pack_display_options($moduleinstance, constants::DISPLAY_OPTIONS);

        $DB->update_record('kahoodle', $moduleinstance);

        // Update completion date event if course module ID is provided.
        if ($coursemoduleid) {
            $completiontimeexpected = !empty($moduleinstance->completionexpected) ? $moduleinstance->completionexpected : null;
            \core_completion\api::update_completion_date_event(
                $coursemoduleid,
                'kahoodle',
                $moduleinstance->id,
                $completiontimeexpected
            );
        }

        return true;
    }

    /**
     * Display options of an activity, with the defaults for the ones that are not stored
     *
     * @param \stdClass $kahoodle The activity record, or the module data with the displayoptions field
     * @param int[] $defaults Values for the options that are not stored
     * @return int[] Values keyed as in constants::DISPLAY_OPTIONS
     */
    public static function get_display_options(\stdClass $kahoodle, array $defaults = constants::DISPLAY_OPTIONS): array {
        $stored = json_decode($kahoodle->displayoptions ?? '', true);
        $options = [];
        foreach ($defaults as $name => $default) {
            $options[$name] = (int)(bool)($stored[$name] ?? $default);
        }
        return $options;
    }

    /**
     * Display options for a new activity, as set in the plugin settings
     *
     * @return int[] Values keyed as in constants::DISPLAY_OPTIONS
     */
    public static function get_default_display_options(): array {
        $config = get_config('mod_kahoodle');
        $options = [];
        foreach (constants::DISPLAY_OPTIONS as $name => $default) {
            $options[$name] = (int)(bool)($config->$name ?? $default);
        }
        return $options;
    }

    /**
     * Store the display options given as separate fields, as the form and the web services give them, as JSON
     *
     * Options that are not given keep their stored value, or take the default when nothing is stored.
     *
     * @param \stdClass $moduleinstance Instance data
     * @param int[] $defaults Values for the options that are neither given nor stored
     */
    protected static function pack_display_options(\stdClass $moduleinstance, array $defaults): void {
        $options = self::get_display_options($moduleinstance, $defaults);
        foreach (array_keys($options) as $name) {
            if (isset($moduleinstance->$name)) {
                $options[$name] = (int)(bool)$moduleinstance->$name;
            }
        }
        $moduleinstance->displayoptions = json_encode($options);
    }

    /**
     * Delete a Kahoodle instance
     *
     * @param int $id Instance ID
     * @return bool True on success, false if instance not found
     */
    public static function delete_instance(int $id): bool {
        global $DB;

        $record = $DB->get_record('kahoodle', ['id' => $id]);
        if (!$record) {
            return false;
        }

        // Delete all calendar events.
        $events = $DB->get_records('event', ['modulename' => 'kahoodle', 'instance' => $record->id]);
        foreach ($events as $event) {
            \calendar_event::load($event)->delete();
        }

        // Get all rounds for this instance.
        $rounds = $DB->get_records('kahoodle_rounds', ['kahoodleid' => $id], '', 'id');
        if ($rounds) {
            $roundids = array_keys($rounds);
            [$insql, $params] = $DB->get_in_or_equal($roundids);

            // Get all participants for these rounds.
            $participants = $DB->get_records_select('kahoodle_participants', "roundid $insql", $params, '', 'id');
            if ($participants) {
                $participantids = array_keys($participants);
                [$pinsql, $pparams] = $DB->get_in_or_equal($participantids);

                // Delete all responses for these participants.
                $DB->delete_records_select('kahoodle_responses', "participantid $pinsql", $pparams);
            }

            // Delete all participants for these rounds.
            $DB->delete_records_select('kahoodle_participants', "roundid $insql", $params);

            // Delete all round questions for these rounds.
            $DB->delete_records_select('kahoodle_round_questions', "roundid $insql", $params);

            // Delete all rounds.
            $DB->delete_records_select('kahoodle_rounds', "id $insql", $params);
        }

        // Get all questions for this instance.
        $questions = $DB->get_records('kahoodle_questions', ['kahoodleid' => $id], '', 'id');
        if ($questions) {
            $questionids = array_keys($questions);
            [$qinsql, $qparams] = $DB->get_in_or_equal($questionids);

            // Delete all question versions.
            $DB->delete_records_select('kahoodle_question_versions', "questionid $qinsql", $qparams);

            // Delete all questions.
            $DB->delete_records_select('kahoodle_questions', "id $qinsql", $qparams);
        }

        // Delete the instance.
        $DB->delete_records('kahoodle', ['id' => $id]);

        return true;
    }

    /**
     * Get all rounds for a Kahoodle activity, creates a new one if none exist
     *
     * @param int $kahoodleid The Kahoodle activity ID
     * @param int $limit
     * @param \stdClass|null $kahoodle Optional Kahoodle activity record, if known
     * @param \cm_info|null $cm Optional course module, if known
     * @return round[] Array of round entities indexed by their IDs, ordered by non-archived first, then by timecreated DESC
     */
    public static function get_all_rounds(
        int $kahoodleid,
        int $limit = 0,
        ?\stdClass $kahoodle = null,
        ?\cm_info $cm = null
    ): array {
        global $DB;

        $kahoodleid = $kahoodle ? $kahoodle->id : $kahoodleid;

        // Get all rounds for this kahoodle, ordered by creation time (newest first).
        // In the same query we validate that kahoodle itself exists.
        $order = '
            CASE WHEN currentstage = :preparation THEN 0 ELSE CASE WHEN currentstage <> :archived THEN 1 ELSE 2 END END,
            timecreated DESC,
            id DESC';
        $rounds = $DB->get_records_sql(
            "SELECT r.* from {kahoodle} k
            LEFT JOIN {kahoodle_rounds} r ON r.kahoodleid = k.id
            WHERE k.id = :kahoodleid
            ORDER BY $order",
            [
                'kahoodleid' => $kahoodleid,
                'preparation' => constants::STAGE_PREPARATION,
                'archived' => constants::STAGE_ARCHIVED,
            ],
            0,
            $limit
        );
        if (empty($rounds)) {
            // Kahoodle does not exist. Throw exception.
            $DB->get_record('kahoodle', ['id' => $kahoodleid], '*', MUST_EXIST);
        }

        $round = reset($rounds);
        if (empty($round->id)) {
            // No rounds yet, create one.
            $record = new \stdClass();
            $record->kahoodleid = $kahoodleid;
            $record->name = get_string('roundname', 'mod_kahoodle', 1);
            $record->currentstage = constants::STAGE_PREPARATION;
            $record->currentquestion = null;
            $record->stagestarttime = null;

            $record->timecreated = time();
            $record->timestarted = null;
            $record->timecompleted = null;
            $record->timemodified = time();

            $record->id = $DB->insert_record('kahoodle_rounds', $record);
            $rounds = [$record->id => $record];

            // Trigger round created event.
            if (!$cm) {
                [$course, $cm] = get_course_and_cm_from_instance($kahoodleid, 'kahoodle');
            }
            $event = \mod_kahoodle\event\round_created::create([
                'objectid' => $record->id,
                'context' => \context_module::instance($cm->id),
                'other' => [
                    'kahoodleid' => $kahoodleid,
                ],
            ]);
            $event->trigger();
        }

        return array_map(function ($record) use ($kahoodle, $cm) {
            return round::create_from_object($record, $kahoodle, $cm);
        }, $rounds);
    }
}
