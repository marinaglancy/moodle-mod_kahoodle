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

#[\PHPUnit\Framework\Attributes\CoversClass(instance::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('kahoodle_add_instance')]
#[\PHPUnit\Framework\Attributes\CoversFunction('kahoodle_delete_instance')]
#[\PHPUnit\Framework\Attributes\CoversFunction('kahoodle_update_instance')]
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_kahoodle_activity_structure_step::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_kahoodle_activity_structure_step::class)]
/**
 * Tests for Kahoodle
 *
 * @package    mod_kahoodle
 * @category   test
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_kahoodle\local\game\instance
 * @covers     ::kahoodle_add_instance
 * @covers     ::kahoodle_delete_instance
 * @covers     ::kahoodle_update_instance
 * @covers     \backup_kahoodle_activity_structure_step
 * @covers     \restore_kahoodle_activity_structure_step
 */
final class instance_test extends \advanced_testcase {
    /**
     * Test create and delete module
     *
     * @return void
     */
    public function test_create_delete_module(): void {
        global $DB, $CFG;
        $this->resetAfterTest();

        // Disable recycle bin so we are testing module deletion and not backup.
        set_config('coursebinenable', 0, 'tool_recyclebin');

        // Create an instance of a module.
        $course = $this->getDataGenerator()->create_course();
        $mod = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('kahoodle', $mod->id);

        // Assert it was created.
        $this->assertNotEmpty(\context_module::instance($mod->cmid));
        $this->assertEquals($mod->id, $cm->instance);
        $this->assertEquals('kahoodle', $cm->modname);
        $this->assertEquals(1, $DB->count_records('kahoodle', ['id' => $mod->id]));
        $this->assertEquals(1, $DB->count_records('course_modules', ['id' => $cm->id]));

        // Verify default values for plugin-specific fields.
        $record = $DB->get_record('kahoodle', ['id' => $mod->id], '*', MUST_EXIST);
        $this->assertEquals(constants::DEFAULT_ALLOW_REPEAT, $record->allowrepeat);
        $this->assertEquals(constants::DEFAULT_LOBBY_DURATION, $record->lobbyduration);
        $this->assertEquals(constants::DEFAULT_QUESTION_PREVIEW_DURATION, $record->questionpreviewduration);
        $this->assertEquals(constants::DEFAULT_QUESTION_DURATION, $record->questionduration);
        $this->assertEquals(constants::DEFAULT_QUESTION_RESULTS_DURATION, $record->questionresultsduration);
        $this->assertEquals(constants::DEFAULT_MAX_POINTS, $record->maxpoints);
        $this->assertEquals(constants::DEFAULT_MIN_POINTS, $record->minpoints);

        // Delete module. course_delete_module() is deprecated since Moodle 5.2 in favour of cmactions::delete().
        if ($CFG->branch < 502) {
            course_delete_module($cm->id);
        } else {
            (new \core_courseformat\local\cmactions($course))->delete($cm->id);
        }
        $this->assertEquals(0, $DB->count_records('kahoodle', ['id' => $mod->id]));
        $this->assertEquals(0, $DB->count_records('course_modules', ['id' => $cm->id]));
    }

    /**
     * Test creating module with custom field values
     *
     * @return void
     */
    public function test_create_with_custom_values(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $mod = $this->getDataGenerator()->create_module('kahoodle', [
            'course' => $course->id,
            'allowrepeat' => 1,
            'lobbyduration' => 120,
            'questionpreviewduration' => 10,
            'questionduration' => 45,
            'questionresultsduration' => 15,
            'maxpoints' => 2000,
            'minpoints' => 750,
        ]);

        // Verify custom values were saved.
        $record = $DB->get_record('kahoodle', ['id' => $mod->id], '*', MUST_EXIST);
        $this->assertEquals(1, $record->allowrepeat);
        $this->assertEquals(120, $record->lobbyduration);
        $this->assertEquals(10, $record->questionpreviewduration);
        $this->assertEquals(45, $record->questionduration);
        $this->assertEquals(15, $record->questionresultsduration);
        $this->assertEquals(2000, $record->maxpoints);
        $this->assertEquals(750, $record->minpoints);
    }

    /**
     * Test updating module instance
     *
     * @return void
     */
    public function test_update_module(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $mod = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('kahoodle', $mod->id);

        // Prepare data for update.
        $moduleinfo = new \stdClass();
        $moduleinfo->coursemodule = $cm->id;
        $moduleinfo->course = $course->id;
        $moduleinfo->modulename = 'kahoodle';
        $moduleinfo->instance = $mod->id;
        $moduleinfo->name = $mod->name;
        $moduleinfo->introeditor = [
            'text' => $mod->intro,
            'format' => $mod->introformat,
            'itemid' => 0,
        ];
        $moduleinfo->visible = $cm->visible;
        $moduleinfo->section = $cm->section;
        $moduleinfo->allowrepeat = 1;
        $moduleinfo->lobbyduration = 180;
        $moduleinfo->maxpoints = 1500;

        // Update using the proper Moodle API.
        update_moduleinfo($cm, $moduleinfo, $course);

        // Verify the updates.
        $record = $DB->get_record('kahoodle', ['id' => $mod->id], '*', MUST_EXIST);
        $this->assertEquals(1, $record->allowrepeat);
        $this->assertEquals(180, $record->lobbyduration);
        $this->assertEquals(1500, $record->maxpoints);
    }

    /**
     * New activities take their display options from the plugin settings, existing ones keep theirs
     */
    public function test_default_display_options(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $old = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id]);
        $DB->set_field('kahoodle', 'displayoptions', null, ['id' => $old->id]);

        set_config('showanswercount', 1, 'mod_kahoodle');
        set_config('shufflequestions', 1, 'mod_kahoodle');
        $expected = ['showanswercount' => 1, 'shufflequestions' => 1] + constants::DISPLAY_OPTIONS;
        $this->assertEquals($expected, instance::get_default_display_options());

        // A new activity takes the site defaults, except for the options it is given.
        $new = $this->getDataGenerator()->create_module('kahoodle', ['course' => $course->id, 'shufflequestions' => 0]);
        $record = $DB->get_record('kahoodle', ['id' => $new->id]);
        $this->assertEquals(['shufflequestions' => 0] + $expected, instance::get_display_options($record));

        // An activity without stored options keeps the built-in defaults, also when it is updated.
        $record = $DB->get_record('kahoodle', ['id' => $old->id]);
        $this->assertEquals(constants::DISPLAY_OPTIONS, instance::get_display_options($record));
        instance::update_instance((object)['id' => $old->id, 'autoadvance' => 1]);
        $record = $DB->get_record('kahoodle', ['id' => $old->id]);
        $this->assertEquals(['autoadvance' => 1] + constants::DISPLAY_OPTIONS, instance::get_display_options($record));
    }

    /**
     * Test module backup and restore by duplicating it
     *
     * @return void
     */
    public function test_backup_restore(): void {
        global $DB, $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();

        // Create a module with custom values.
        $course = $this->getDataGenerator()->create_course();
        $mod = $this->getDataGenerator()->create_module(
            'kahoodle',
            [
                'course' => $course->id,
                'name' => 'My test module',
                'allowrepeat' => 1,
                'lobbyduration' => 90,
                'questionpreviewduration' => 8,
                'questionduration' => 40,
                'questionresultsduration' => 12,
                'maxpoints' => 1500,
                'minpoints' => 600,
            ]
        );
        $cm = get_coursemodule_from_instance('kahoodle', $mod->id);

        // Call duplicate_module - it will backup and restore this module.
        // duplicate_module() is deprecated since Moodle 5.2 in favour of cmactions::duplicate().
        if ($CFG->branch < 502) {
            $cmnew = duplicate_module($course, $cm);
        } else {
            $cmnew = (new \core_courseformat\local\cmactions($course))->duplicate($cm->id);
        }

        $this->assertNotNull($cmnew);
        $this->assertGreaterThan($cm->id, $cmnew->id);
        $this->assertGreaterThan($mod->id, $cmnew->instance);
        $this->assertEquals('kahoodle', $cmnew->modname);

        // Verify all fields were backed up and restored correctly.
        $newrecord = $DB->get_record('kahoodle', ['id' => $cmnew->instance], '*', MUST_EXIST);
        $this->assertEquals('My test module (copy)', $newrecord->name);
        $this->assertEquals(1, $newrecord->allowrepeat);
        $this->assertEquals(90, $newrecord->lobbyduration);
        $this->assertEquals(8, $newrecord->questionpreviewduration);
        $this->assertEquals(40, $newrecord->questionduration);
        $this->assertEquals(12, $newrecord->questionresultsduration);
        $this->assertEquals(1500, $newrecord->maxpoints);
        $this->assertEquals(600, $newrecord->minpoints);
    }
}
