<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

/**
 * Native backup XML structure.
 *
 * @package    mod_aicoach
 * @category   backup
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */

/**
 * Export configuration, intro files and source references, without derived text or user data.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
            'languagelevel', 'coachname', 'completionattempt', 'restorepending', 'teachingmarkers',
        ]);
        $sources = new backup_nested_element('sources');
        $source = new backup_nested_element('source', ['id'], ['cmid', 'name', 'modname', 'filekey']);
        $coach->add_child($sources);
        $sources->add_child($source);
        $coach->set_source_table('aicoach', ['id' => backup::VAR_ACTIVITYID]);
        $source->set_source_array(\mod_aicoach\local\source_restore::backup_sources($this->task->get_activityid()));
        $source->annotate_ids('course_module', 'cmid');
        $coach->annotate_files('mod_aicoach', 'intro', null);
        return $this->prepare_activity_structure($coach);
    }
}
