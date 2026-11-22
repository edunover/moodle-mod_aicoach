<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\completion;

/**
 * Participation completion, independent of AI judgement and dialogue retention.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
