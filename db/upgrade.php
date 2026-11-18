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
 * Database upgrades for the teacher source preparation milestone.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the activity from the original scaffold without dropping settings.
 *
 * @param int $oldversion Installed version.
 * @return bool Success.
 */
function xmldb_aicoach_upgrade(int $oldversion): bool {
    global $DB;
    $dbman = $DB->get_manager();
    if ($oldversion < 2026111501) {
        $table = new xmldb_table('aicoach_sources');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('aicoachid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('aicoach', XMLDB_KEY_FOREIGN, ['aicoachid'], 'aicoach', ['id']);
        $table->add_key('coursemodule', XMLDB_KEY_FOREIGN, ['cmid'], 'course_modules', ['id']);
        $table->add_index('aicoach-cmid', XMLDB_INDEX_UNIQUE, ['aicoachid', 'cmid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026111501, 'aicoach');
    }
    if ($oldversion < 2026111605) {
        $field = new xmldb_field('retentiondays', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '30');
        $table = new xmldb_table('aicoach');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('aicoach_attempts');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('aicoachid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('attemptno', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'active');
        $table->add_field('startkey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('fingerprint', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('language', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'en');
        $table->add_field('questioncount', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '10');
        $table->add_field('answered', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('revision', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('difficulty', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('initialdifficulty', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('progression', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'constant');
        $table->add_field('historymode', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'summary');
        $table->add_field('retentiondays', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '30');
        $table->add_field('summary', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timefinished', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('aicoach', XMLDB_KEY_FOREIGN, ['aicoachid'], 'aicoach', ['id']);
        $table->add_key('user', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('activity-user-number', XMLDB_INDEX_UNIQUE, ['aicoachid', 'userid', 'attemptno']);
        $table->add_index('startkey', XMLDB_INDEX_UNIQUE, ['startkey']);
        $table->add_index('status-modified', XMLDB_INDEX_NOTUNIQUE, ['status', 'timemodified']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        $table = new xmldb_table('aicoach_turns');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('attemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('position', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('difficulty', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('questiondata', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('feedback', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('assessment', XMLDB_TYPE_CHAR, '16', null, null, null, null);
        $table->add_field('assisted', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('dialogue', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('prompt', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('relances', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'awaiting');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('attempt', XMLDB_KEY_FOREIGN, ['attemptid'], 'aicoach_attempts', ['id']);
        $table->add_index('attempt-position', XMLDB_INDEX_UNIQUE, ['attemptid', 'position']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026111605, 'aicoach');
    }
    if ($oldversion < 2026111606) {
        foreach (['aicoach', 'aicoach_attempts'] as $name) {
            $table = new xmldb_table($name);
            $field = new xmldb_field('maxfollowups', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '3');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026111606, 'aicoach');
    }
    if ($oldversion < 2026111701) {
        $table = new xmldb_table('aicoach');
        $field = new xmldb_field('languagelevel', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '5');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026111701, 'aicoach');
    }
    if ($oldversion < 2026111703) {
        $table = new xmldb_table('aicoach');
        $field = new xmldb_field('coachname', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('aicoach_attempts');
        $field = new xmldb_field('languagelevels', XMLDB_TYPE_TEXT);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Do not infer historical language levels from the current activity setting.
        upgrade_mod_savepoint(true, 2026111703, 'aicoach');
    }
    if ($oldversion < 2026111704) {
        $table = new xmldb_table('aicoach');
        $field = new xmldb_field('languagelevel', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '13');
        $dbman->change_field_precision($table, $field);
        $dbman->change_field_default($table, $field);
        // Do not reuse IDs 1-6: stored attempt history must keep its original meaning.
        $mapping = [1 => 12, 2 => 12, 3 => 13, 4 => 13, 5 => 13, 6 => 14];
        foreach ($mapping as $old => $new) {
            $DB->set_field('aicoach', 'languagelevel', $new, ['languagelevel' => $old]);
        }
        $default = get_config('mod_aicoach', 'defaultlanguagelevel');
        if ($default !== false) {
            $value = filter_var($default, FILTER_VALIDATE_INT);
            $profile = $mapping[$value] ?? (in_array($value, [11, 12, 13, 14], true) ? $value : 13);
            set_config('defaultlanguagelevel', $profile, 'mod_aicoach');
        }
        // No attempt, dialogue, source or historical languagelevels value is changed.
        upgrade_mod_savepoint(true, 2026111704, 'aicoach');
    }
    if ($oldversion < 2026111705) {
        $table = new xmldb_table('aicoach');
        $field = new xmldb_field('completionattempt', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Leave existing activities' completion choices unchanged; teachers enable the new rule explicitly.
        upgrade_mod_savepoint(true, 2026111705, 'aicoach');
    }
    if ($oldversion < 2026111707) {
        $table = new xmldb_table('aicoach');
        $field = new xmldb_field('restorepending', XMLDB_TYPE_TEXT);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026111707, 'aicoach');
    }
    if ($oldversion < 2026111802) {
        $table = new xmldb_table('aicoach');
        $field = new xmldb_field('teachingmarkers', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026111802, 'aicoach');
    }
    if ($oldversion < 2026111804) {
        $table = new xmldb_table('aicoach_sources');
        $field = new xmldb_field('filekey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, 'module', 'cmid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('aicoach-cmid-filekey', XMLDB_INDEX_UNIQUE, ['aicoachid', 'cmid', 'filekey']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        $oldindex = new xmldb_index('aicoach-cmid', XMLDB_INDEX_UNIQUE, ['aicoachid', 'cmid']);
        if ($dbman->index_exists($table, $oldindex)) {
            $dbman->drop_index($table, $oldindex);
        }
        upgrade_mod_savepoint(true, 2026111804, 'aicoach');
    }
    return true;
}
