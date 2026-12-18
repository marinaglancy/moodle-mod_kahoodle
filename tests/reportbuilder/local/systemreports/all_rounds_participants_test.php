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

namespace mod_kahoodle\reportbuilder\local\systemreports;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_kahoodle\reportbuilder\local\systemreports\all_rounds_participants::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_kahoodle\reportbuilder\local\entities\round::class)]
/**
 * Tests for the all rounds participants system report
 *
 * @package    mod_kahoodle
 * @category   test
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_kahoodle\reportbuilder\local\systemreports\all_rounds_participants
 * @covers     \mod_kahoodle\reportbuilder\local\entities\round
 */
final class all_rounds_participants_test extends \advanced_testcase {
    use helper;

    /**
     * Test the all rounds participants system report renders and returns content.
     */
    public function test_all_rounds_participants_report(): void {
        $this->resetAfterTest();
        $data = $this->create_dataset();
        $this->create_second_round($data);
        $this->setUser($data['teacher']);
        $this->setup_page($data['cm']);

        $context = \context_module::instance($data['cm']->id);

        $report = \core_reportbuilder\system_report_factory::create(
            all_rounds_participants::class,
            $context,
            'mod_kahoodle',
            '',
            0,
            ['kahoodleid' => $data['kahoodle']->id]
        );
        $content = $report->output();
        $this->assertNotEmpty($content);
    }

    /**
     * The round filter offers the completed rounds, and shows the participants of the chosen ones
     */
    public function test_round_filter(): void {
        $this->resetAfterTest();
        $data = $this->create_dataset();
        $round2id = $this->create_second_round($data);
        $this->setUser($data['teacher']);
        $this->setup_page($data['cm']);

        $create = function () use ($data): all_rounds_participants {
            \core_reportbuilder\manager::reset_caches();
            return \core_reportbuilder\system_report_factory::create(
                all_rounds_participants::class,
                \context_module::instance($data['cm']->id),
                'mod_kahoodle',
                '',
                0,
                ['kahoodleid' => $data['kahoodle']->id]
            );
        };

        // The second round has no name, so it is named by its place.
        $report = $create();
        $options = $report->get_filter('round:name')->get_options();
        $this->assertSame([$data['round']->get_id(), $round2id], array_keys($options));
        $this->assertSame(get_string('roundname', 'mod_kahoodle', 2), $options[$round2id]);

        \core_reportbuilder\local\helpers\user_filter_manager::set(
            $report->get_report_persistent()->get('id'),
            ['round:name_values' => [$round2id]]
        );
        $content = $create()->output();
        $this->assertStringContainsString('Sam R2', $content);
        $this->assertStringNotContainsString('Alex', $content);
    }
}
