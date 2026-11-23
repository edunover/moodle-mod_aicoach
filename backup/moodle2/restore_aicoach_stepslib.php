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
 * Native restore XML processing.
 *
 * @package    mod_aicoach
 * @category   backup
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Keep restored references pending until all destination module IDs exist.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_aicoach_activity_structure_step extends restore_activity_structure_step {
    /**
     * Restore no learner-data paths, even if an archive contains them.
     *
     * @return restore_path_element[] Activity and source paths.
     */
    protected function define_structure() {
        return $this->prepare_activity_structure([
            new restore_path_element('aicoach', '/activity/aicoach'),
            new restore_path_element('aicoach_source', '/activity/aicoach/sources/source'),
        ]);
    }

    /**
     * Create an activity in the destination course, blocked during restoration.
     *
     * @param array $data Activity configuration from the backup.
     */
    protected function process_aicoach($data) {
        global $DB;
        $data = (object) $data;
        unset($data->id);
        $data->course = $this->get_courseid();
        $missing = \mod_aicoach\local\source_restore::missing($data);
        $data->restorepending = json_encode(['missing' => $missing, 'pending' => []]);
        $id = $DB->insert_record('aicoach', $data);
        $this->apply_activity_instance($id);
    }

    /**
     * Store original references as inert metadata, never as live destination module IDs.
     *
     * @param array $data Source identity and label.
     */
    protected function process_aicoach_source($data) {
        global $DB;
        $id = $this->get_new_parentid('aicoach');
        $pending = json_decode($DB->get_field('aicoach', 'restorepending', ['id' => $id]), true);
        $pending['pending'][] = [
            'cmid' => (int) $data['cmid'], 'name' => (string) ($data['name'] ?? ''),
            'modname' => (string) ($data['modname'] ?? ''),
            'filekey' => (string) ($data['filekey'] ?? \mod_aicoach\local\source_selection::WHOLE_MODULE),
        ];
        $DB->set_field('aicoach', 'restorepending', json_encode($pending), ['id' => $id]);
    }

    /**
     * Restore description files in the new module context.
     */
    protected function after_execute() {
        $this->add_related_files('mod_aicoach', 'intro', null);
    }
}
