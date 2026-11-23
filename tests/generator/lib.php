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

/**
 * Moodle test data generator.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Create isolated AI Coach activities in Moodle tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_aicoach_generator extends testing_module_generator {
    /**
     * Seed the campaign marker for isolated Moodle tests without contacting EDUNOVER.
     */
    public function enable_beta(): void {
        $state = ['nextcheck' => time() + DAYSECS, 'deadline' => time() + DAYSECS];
        \core_cache\cache::make('mod_aicoach', 'betamarker')->set('state', $state);
    }

    /**
     * Create an activity with valid defaults.
     *
     * @param array|stdClass|null $record Activity overrides.
     * @param array|null $options Module options.
     * @return stdClass Created activity.
     */
    public function create_instance($record = null, ?array $options = null) {
        $this->enable_beta();
        $record = (object) ((array) $record + [
            'maxattempts' => 3,
            'maxquestions' => 10,
            'difficulty' => 1,
            'progression' => 'constant',
            'historymode' => 'summary',
            'objectives' => 'Explain the purpose of the Moodle cron.',
        ]);
        return parent::create_instance($record, $options);
    }
}
