<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

namespace mod_aicoach\privacy;

/**
 * No learner data is stored or transmitted by the scaffold user interface.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class provider implements \core_privacy\local\metadata\null_provider {
    /**
     * Explain the current absence of personal data processing.
     *
     * @return string Language string key.
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
