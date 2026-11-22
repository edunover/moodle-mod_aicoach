<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\task\notify_generation_incident::class)]
/**
 * Native incident notifications respect current course roles and contain no learner data.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 * @covers     \mod_aicoach\task\notify_generation_incident
 */
final class notification_test extends \advanced_testcase {
    /**
     * Only enrolled teaching staff and site administrators receive the incident.
     */
    public function test_authorised_recipients_only(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $expected = [(int) get_admin()->id];
        foreach (['editingteacher', 'teacher', 'student'] as $role) {
            $user = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, $role);
            if ($role !== 'student') {
                $expected[] = (int) $user->id;
            }
        }
        $othercourse = $this->getDataGenerator()->create_course();
        $outsider = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($outsider->id, $othercourse->id, 'editingteacher');
        $suspended = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $this->getDataGenerator()->enrol_user($suspended->id, $course->id, 'editingteacher');
        $revoked = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($revoked->id, $course->id, 'editingteacher');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        role_unassign($roleid, $revoked->id, \context_course::instance($course->id)->id);
        $task = new \mod_aicoach\task\notify_generation_incident();
        $task->set_custom_data((object) [
            'cmid' => $activity->cmid, 'stage' => 'question', 'rejections' => 2,
            'reason' => 'quote_not_found', 'outcome' => 'recovered', 'time' => time(),
        ]);
        $sink = $this->redirectMessages();
        $task->execute();
        $messages = $sink->get_messages();
        $actual = array_map(static fn($message) => (int) $message->useridto, $messages);
        sort($expected);
        sort($actual);
        $this->assertSame($expected, $actual);
        foreach ($messages as $message) {
            $this->assertStringContainsString('quote_not_found', $message->fullmessage);
            $this->assertStringContainsString('2', $message->fullmessage);
            $this->assertSame('mod_aicoach', $message->component);
            $this->assertSame('generationincident', $message->eventtype);
        }
        $sink->close();
    }

    /**
     * Deleting an activity before cron sends no obsolete notification.
     */
    public function test_missing_activity_is_ignored(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $task = new \mod_aicoach\task\notify_generation_incident();
        $task->set_custom_data((object) ['cmid' => 999999]);
        $sink = $this->redirectMessages();
        $task->execute();
        $this->assertCount(0, $sink->get_messages());
        $sink->close();
    }
}
