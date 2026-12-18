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

/**
 * Settings for the mod_kahoodle
 *
 * @package    mod_kahoodle
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configstoredfile(
        'mod_kahoodle/allavatars',
        get_string('allavatars', 'mod_kahoodle'),
        get_string('allavatars_desc', 'mod_kahoodle'),
        'allavatars',
        0,
        ['maxfiles' => -1, 'subdirs' => true]
    ));

    $settings->add(new admin_setting_heading(
        'mod_kahoodle/defaultsettings',
        get_string('defaultsettings', 'mod_kahoodle'),
        get_string('defaultsettings_desc', 'mod_kahoodle')
    ));
    foreach (\mod_kahoodle\constants::DISPLAY_OPTIONS as $name => $default) {
        $settings->add(new admin_setting_configcheckbox(
            'mod_kahoodle/' . $name,
            get_string($name, 'mod_kahoodle'),
            get_string($name . '_help', 'mod_kahoodle'),
            $default
        ));
    }

    $settings->add(new admin_setting_heading(
        'mod_kahoodle/defaultquestionsettings',
        get_string('defaultquestionsettings', 'mod_kahoodle'),
        get_string('defaultquestionsettings_desc', 'mod_kahoodle')
    ));
    foreach (\mod_kahoodle\local\game\questions::get_question_types() as $type) {
        $type->add_default_settings($settings);
    }
}
