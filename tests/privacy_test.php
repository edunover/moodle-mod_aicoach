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

namespace mod_aicoach;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\privacy\provider::class)]
/**
 * Teacher preparation integration and boundary tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\privacy\provider
 */
final class privacy_test extends \core_privacy\tests\provider_testcase {
    /**
     * Report processing by core_ai without claiming ownership of its shared records.
     */
    public function test_metadata_and_owned_contexts(): void {
        $this->resetAfterTest();
        $collection = new \core_privacy\local\metadata\collection('mod_aicoach');
        $metadata = \mod_aicoach\privacy\provider::get_metadata($collection)->get_collection();
        $this->assertCount(4, $metadata);
        $this->assertSame('core_message', $metadata[0]->get_name());
        $this->assertSame('core_ai', $metadata[1]->get_name());
        $user = $this->getDataGenerator()->create_user();
        $this->assertSame([], \mod_aicoach\privacy\provider::get_contexts_for_userid($user->id)->get_contextids());
    }

    /**
     * Create two owners with one attempt and working turn each in the same activity.
     *
     * @return array Context, users and attempt IDs.
     */
    private function records(): array {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('aicoach', ['course' => $course->id]);
        $context = \context_module::instance($activity->cmid);
        $users = [$generator->create_user(), $generator->create_user()];
        $ids = [];
        foreach ($users as $index => $user) {
            $id = $DB->insert_record('aicoach_attempts', (object) [
                'aicoachid' => $activity->id, 'userid' => $user->id, 'attemptno' => 1,
                'startkey' => hash('sha256', (string) $user->id), 'fingerprint' => str_repeat('f', 64),
            ]);
            $DB->insert_record('aicoach_turns', (object) [
                'attemptid' => $id, 'questiondata' => '{}', 'prompt' => 'Une question ?',
                'dialogue' => json_encode(['private' => 'owner_' . $index]),
            ]);
            $ids[] = $id;
        }
        return [$context, $users, $ids];
    }

    /**
     * Context discovery and export include only the approved owner's data.
     */
    public function test_discovery_and_export(): void {
        [$context, $users] = $this->records();
        $contexts = \mod_aicoach\privacy\provider::get_contexts_for_userid($users[0]->id)->get_contextids();
        $this->assertEquals([$context->id], $contexts);
        $list = new \core_privacy\local\request\userlist($context, 'mod_aicoach');
        \mod_aicoach\privacy\provider::get_users_in_context($list);
        $this->assertEqualsCanonicalizing(array_column($users, 'id'), $list->get_userids());
        $this->export_context_data_for_user($users[0]->id, $context, 'mod_aicoach');
        $data = \core_privacy\local\request\writer::with_context($context)->get_data([get_string('attempts', 'mod_aicoach'), '1']);
        $this->assertEquals($users[0]->id, $data->attempt->userid);
        $this->assertStringContainsString('owner_0', json_encode($data));
        $this->assertStringNotContainsString('owner_1', json_encode($data));
    }

    /**
     * Single-user erasure removes both tables without touching the other owner or course configuration.
     */
    public function test_single_user_erasure(): void {
        global $DB;
        [$context, $users, $ids] = $this->records();
        $approved = new \core_privacy\local\request\approved_contextlist($users[0], 'mod_aicoach', [$context->id]);
        \mod_aicoach\privacy\provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists('aicoach_attempts', ['id' => $ids[0]]));
        $this->assertFalse($DB->record_exists('aicoach_turns', ['attemptid' => $ids[0]]));
        $this->assertTrue($DB->record_exists('aicoach_attempts', ['id' => $ids[1]]));
        $this->assertTrue($DB->record_exists('aicoach_turns', ['attemptid' => $ids[1]]));
        $this->assertEquals(1, $DB->count_records('aicoach'));
    }

    /**
     * Bulk-user and whole-context erasure are scoped to the approved activity.
     */
    public function test_bulk_and_context_erasure(): void {
        global $DB;
        [$context, $users, $ids] = $this->records();
        $approved = new \core_privacy\local\request\approved_userlist($context, 'mod_aicoach', [$users[0]->id]);
        \mod_aicoach\privacy\provider::delete_data_for_users($approved);
        $this->assertFalse($DB->record_exists('aicoach_attempts', ['id' => $ids[0]]));
        $this->assertTrue($DB->record_exists('aicoach_attempts', ['id' => $ids[1]]));
        \mod_aicoach\privacy\provider::delete_data_for_all_users_in_context($context);
        $this->assertEquals(0, $DB->count_records('aicoach_attempts'));
        $this->assertEquals(0, $DB->count_records('aicoach_turns'));
    }
}
