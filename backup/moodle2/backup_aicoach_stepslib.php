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
 * Native backup XML structure.
 *
 * @package    mod_aicoach
 * @category   backup
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Export configuration, intro files and source references, without derived text or user data.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_aicoach_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the activity's portable configuration and source labels.
     *
     * @return backup_nested_element Wrapped activity structure.
     */
    protected function define_structure() {
        $coach = new backup_nested_element('aicoach', ['id'], [
            'name', 'intro', 'introformat', 'objectives', 'maxattempts', 'maxquestions', 'difficulty',
            'progression', 'historymode', 'timecreated', 'timemodified', 'retentiondays', 'maxfollowups',
            'languagelevel', 'coachname', 'completionattempt', 'restorepending',
        ]);
        $sources = new backup_nested_element('sources');
        $source = new backup_nested_element('source', ['id'], ['cmid', 'name', 'modname']);
        $coach->add_child($sources);
        $sources->add_child($source);
        $coach->set_source_table('aicoach', ['id' => backup::VAR_ACTIVITYID]);
        $source->set_source_array(\mod_aicoach\local\source_restore::backup_sources($this->task->get_activityid()));
        $source->annotate_ids('course_module', 'cmid');
        $coach->annotate_files('mod_aicoach', 'intro', null);
        return $this->prepare_activity_structure($coach);
    }
}
