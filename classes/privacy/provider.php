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

namespace mod_aicoach\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy operations for attempt counters, working dialogue and retained summaries.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\core_user_data_provider {
    /**
     * Declare owned tables separately from the native AI subsystem's logs.
     *
     * @param collection $collection Metadata collection.
     * @return collection Updated metadata.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_subsystem_link('core_message', [
            'userto' => 'privacy:metadata:core_message:userto',
            'fullmessage' => 'privacy:metadata:core_message:fullmessage',
        ], 'privacy:metadata:core_message');
        $collection->add_subsystem_link('core_ai', [
            'userid' => 'privacy:metadata:core_ai:userid',
            'contextid' => 'privacy:metadata:core_ai:contextid',
            'prompt' => 'privacy:metadata:core_ai:prompt',
            'generatedcontent' => 'privacy:metadata:core_ai:generatedcontent',
        ], 'privacy:metadata:core_ai');
        $fields = [];
        $columns = [
            'aicoachid', 'userid', 'attemptno', 'status', 'startkey', 'fingerprint', 'language', 'questioncount',
            'maxfollowups', 'answered', 'revision', 'difficulty', 'initialdifficulty', 'progression', 'historymode',
            'retentiondays', 'languagelevels',
            'summary', 'timecreated', 'timemodified', 'timefinished',
        ];
        foreach ($columns as $field) {
            $fields[$field] = 'privacy:metadata:attempts:state';
        }
        $collection->add_database_table('aicoach_attempts', $fields, 'privacy:metadata:attempts');
        $fields = [];
        $columns = [
            'attemptid', 'position', 'difficulty', 'questiondata', 'dialogue', 'prompt', 'feedback', 'assessment',
            'assisted', 'relances', 'status', 'timecreated', 'timemodified',
        ];
        foreach ($columns as $field) {
            $fields[$field] = 'privacy:metadata:turns:content';
        }
        return $collection->add_database_table('aicoach_turns', $fields, 'privacy:metadata:turns');
    }

    /**
     * Locate all activity contexts containing this user's attempts.
     *
     * @param int $userid User ID.
     * @return contextlist Contexts with owned records.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql('SELECT ctx.id FROM {context} ctx
            JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
            JOIN {modules} m ON m.id = cm.module AND m.name = :module
            JOIN {aicoach_attempts} a ON a.aicoachid = cm.instance WHERE a.userid = :userid', [
                'level' => CONTEXT_MODULE, 'module' => 'aicoach', 'userid' => $userid,
            ]);
        return $list;
    }

    /**
     * List users who have records in the requested activity context.
     *
     * @param userlist $userlist Requested context and result list.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $activityid = self::activityid($userlist->get_context());
        if ($activityid) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {aicoach_attempts} WHERE aicoachid = ?', [$activityid]);
        }
    }

    /**
     * Export only the approved user's attempts and retained/working dialogue.
     *
     * @param approved_contextlist $contextlist Approved contexts and owner.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            $activityid = self::activityid($context);
            if (!$activityid) {
                continue;
            }
            $attempts = $DB->get_records('aicoach_attempts', [
                'aicoachid' => $activityid, 'userid' => $contextlist->get_user()->id,
            ], 'attemptno');
            foreach ($attempts as $attempt) {
                $turns = array_values($DB->get_records('aicoach_turns', ['attemptid' => $attempt->id], 'position'));
                writer::with_context($context)->export_data([
                    get_string('attempts', 'mod_aicoach'), (string) $attempt->attemptno,
                ], (object) ['attempt' => $attempt, 'dialogue' => $turns]);
            }
        }
    }

    /**
     * Delete owned records for all users in one activity, without touching core AI logs.
     *
     * @param \context $context Approved context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($activityid = self::activityid($context)) {
            self::delete_owned($activityid, $DB->get_fieldset_select('aicoach_attempts', 'userid', 'aicoachid = ?', [$activityid]));
        }
    }

    /**
     * Delete one approved user's records in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts and user.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($activityid = self::activityid($context)) {
                self::delete_owned($activityid, [(int) $contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Delete only the approved users in one activity context.
     *
     * @param approved_userlist $userlist Approved users and context.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($activityid = self::activityid($userlist->get_context())) {
            self::delete_owned($activityid, $userlist->get_userids());
        }
    }

    /**
     * Find the owned activity, refusing other modules and context types.
     *
     * @param \context $context Context to inspect.
     * @return int Instance ID or zero.
     */
    private static function activityid(\context $context): int {
        if ($context->contextlevel !== CONTEXT_MODULE) {
            return 0;
        }
        $cm = get_coursemodule_from_id('aicoach', $context->instanceid);
        return $cm ? (int) $cm->instance : 0;
    }

    /**
     * Serialize erasure with in-flight coaching for each approved owner.
     *
     * @param int $activityid Activity instance ID.
     * @param array $userids Approved owners.
     */
    private static function delete_owned(int $activityid, array $userids): void {
        global $DB, $SESSION, $USER;
        foreach (array_unique($userids) as $userid) {
            $lock = \mod_aicoach\local\sessions::lock($activityid, (int) $userid);
            try {
                $transaction = $DB->start_delegated_transaction();
                $attempts = $DB->get_records('aicoach_attempts', ['aicoachid' => $activityid, 'userid' => $userid], '', 'id');
                foreach ($attempts as $attempt) {
                    $DB->delete_records('aicoach_turns', ['attemptid' => $attempt->id]);
                    if ((int) $USER->id === (int) $userid) {
                        unset($SESSION->aicoachsummary[$attempt->id]);
                    }
                }
                $DB->delete_records('aicoach_attempts', ['aicoachid' => $activityid, 'userid' => $userid]);
                $transaction->allow_commit();
            } finally {
                $lock->release();
            }
        }
    }
}
