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

namespace mod_aicoach\completion;

/**
 * Participation completion, independent of AI judgement and dialogue retention.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class custom_completion extends \core_completion\activity_custom_completion {
    /**
     * Require a fully finished attempt belonging to this learner and this activity.
     *
     * @param string $rule Enabled custom rule name.
     * @return int Native Moodle completion state, without pass/fail grading.
     */
    public function get_state(string $rule): int {
        global $DB;
        $this->validate_rule($rule);
        $complete = $DB->record_exists_select(
            'aicoach_attempts',
            'aicoachid = :activity AND userid = :userid AND status = :status
             AND questioncount > 0 AND answered >= questioncount',
            ['activity' => $this->cm->instance, 'userid' => $this->userid, 'status' => 'completed']
        );
        return $complete ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * List the rules implemented by this activity.
     *
     * @return string[] Custom rule names.
     */
    public static function get_defined_custom_rules(): array {
        return ['completionattempt'];
    }

    /**
     * Describe the condition in native activity and course completion displays.
     *
     * @return array Rule names mapped to descriptions.
     */
    public function get_custom_rule_descriptions(): array {
        return ['completionattempt' => get_string('completionattempt', 'mod_aicoach')];
    }

    /**
     * Define the native completion display order.
     *
     * @return string[] Ordered rule names.
     */
    public function get_sort_order(): array {
        return ['completionattempt'];
    }
}
