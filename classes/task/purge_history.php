<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\task;

/**
 * Purge expired working dialogue and retained history, preserving attempt entitlement counters.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
final class purge_history extends \core\task\scheduled_task {
    /**
     * Describe the task in the administration interface.
     *
     * @return string Localised name.
     */
    public function get_name(): string {
        return get_string('purgehistory', 'mod_aicoach');
    }

    /**
     * Remove expired content under the same owner lock used by the coaching service.
     */
    public function execute(): void {
        global $DB;
        $records = $DB->get_recordset_select('aicoach_attempts', 'timemodified < ?', [time() - DAYSECS]);
        foreach ($records as $candidate) {
            if ((int) $candidate->timemodified >= time() - (int) $candidate->retentiondays * DAYSECS) {
                continue;
            }
            $lock = \mod_aicoach\local\sessions::lock((int) $candidate->aicoachid, (int) $candidate->userid);
            try {
                $attempt = $DB->get_record('aicoach_attempts', ['id' => $candidate->id]);
                if (!$attempt || (int) $attempt->timemodified >= time() - (int) $attempt->retentiondays * DAYSECS) {
                    continue;
                }
                $transaction = $DB->start_delegated_transaction();
                $DB->delete_records('aicoach_turns', ['attemptid' => $attempt->id]);
                $attempt->summary = null;
                if ($attempt->status === 'active') {
                    $attempt->status = 'expired';
                    $attempt->timefinished = time();
                }
                $attempt->revision++;
                $attempt->timemodified = time();
                $DB->update_record('aicoach_attempts', $attempt);
                $transaction->allow_commit();
            } finally {
                $lock->release();
            }
        }
        $records->close();
    }
}
