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

declare(strict_types=1);

namespace mod_kahoodle\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\autocomplete;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;
use mod_kahoodle\constants;

/**
 * Round entity for report builder
 *
 * @package    mod_kahoodle
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class round extends base {
    /** @var int|null The activity whose completed rounds the round filter offers */
    protected ?int $kahoodleid = null;

    /**
     * Set the activity whose completed rounds the round filter offers; call it before adding the entity to a report
     *
     * @param int $kahoodleid
     * @return self
     */
    public function set_kahoodleid(int $kahoodleid): self {
        $this->kahoodleid = $kahoodleid;
        return $this;
    }

    /**
     * Database tables that this entity uses
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [
            'kahoodle_rounds',
        ];
    }

    /**
     * The default title for this entity
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('entity_round', 'mod_kahoodle');
    }

    /**
     * Initialise the entity
     *
     * @return base
     */
    public function initialise(): base {
        $columns = $this->get_all_columns();
        foreach ($columns as $column) {
            $this->add_column($column);
        }

        $filters = $this->get_all_filters();
        foreach ($filters as $filter) {
            $this->add_filter($filter);
        }

        return $this;
    }

    /**
     * Returns list of all available columns
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $roundalias = $this->get_table_alias('kahoodle_rounds');

        $columns = [];

        // Round name column with link.
        $columns[] = (new column(
            'name',
            new lang_string('round', 'mod_kahoodle'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$roundalias}.name")
            ->add_field("{$roundalias}.id")
            ->set_is_sortable(true)
            ->add_callback(static function (?string $value, \stdClass $row): string {
                return empty($row->id) ? '' : format_string($value ?? '', true);
            });

        return $columns;
    }

    /**
     * Return list of all available filters
     *
     * @return filter[]
     */
    protected function get_all_filters(): array {
        $roundalias = $this->get_table_alias('kahoodle_rounds');

        $filters = [];

        // Round filter: one or several of the completed rounds of the activity.
        $kahoodleid = $this->kahoodleid;
        $filters[] = (new filter(
            autocomplete::class,
            'name',
            new lang_string('round', 'mod_kahoodle'),
            $this->get_entity_name(),
            "{$roundalias}.id"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback(static function () use ($kahoodleid): array {
                global $DB;
                if (!$kahoodleid) {
                    return [];
                }
                $rounds = $DB->get_records(
                    'kahoodle_rounds',
                    ['kahoodleid' => $kahoodleid],
                    'timecreated, id',
                    'id, name, currentstage'
                );
                $options = [];
                $number = 0;
                foreach ($rounds as $round) {
                    $number++;
                    if (in_array($round->currentstage, [constants::STAGE_REVISION, constants::STAGE_ARCHIVED])) {
                        // A round whose name was cleared is named by its place, as new rounds are.
                        $options[$round->id] = trim($round->name) === '' ?
                            get_string('roundname', 'mod_kahoodle', $number) : format_string($round->name, true);
                    }
                }
                return $options;
            });

        return $filters;
    }
}
