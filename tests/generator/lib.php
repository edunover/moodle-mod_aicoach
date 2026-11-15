<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

/**
 * Moodle test data generator.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Create isolated AI Coach activities in Moodle tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_aicoach_generator extends testing_module_generator {
    /**
     * Create an activity with valid defaults.
     *
     * @param array|stdClass|null $record Activity overrides.
     * @param array|null $options Module options.
     * @return stdClass Created activity.
     */
    public function create_instance($record = null, ?array $options = null) {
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
