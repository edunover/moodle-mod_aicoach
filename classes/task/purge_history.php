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

namespace mod_aicoach\task;

/**
 * Purge expired working dialogue and retained history, preserving attempt entitlement counters.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
