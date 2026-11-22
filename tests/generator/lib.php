<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

/**
 * Moodle test data generator.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */

/**
 * Create isolated AI Coach activities in Moodle tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
