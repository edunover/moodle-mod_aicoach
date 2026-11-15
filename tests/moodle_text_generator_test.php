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

use core_ai\aiactions\generate_text;
use core_ai\aiactions\responses\response_generate_text;
use core_ai\manager;
use mod_aicoach\local\ai\moodle_text_generator;

/**
 * Native AI adapter tests. Every manager call is mocked; no real API traffic.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\ai\moodle_text_generator
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\ai\moodle_text_generator::class)]
final class moodle_text_generator_test extends \advanced_testcase {
    /**
     * Create a student with an accessible activity.
     *
     * @return array Student and context.
     */
    private function actor(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('aicoach', ['course' => $course->id]);
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        return [$student, \context_module::instance($activity->cmid)];
    }

    /**
     * Mock the native manager, accounting for context checks in newer Moodle versions.
     *
     * @return manager Mocked manager.
     */
    private function manager(): manager {
        $manager = $this->createMock(manager::class);
        if (method_exists(manager::class, 'is_action_enabled_in_context')) {
            $manager->method('is_action_enabled_in_context')->willReturn(true);
        }
        return $manager;
    }

    /**
     * Pass correct context, actor and prompt to the native action.
     */
    public function test_successful_generation(): void {
        [$student, $context] = $this->actor();
        manager::user_policy_accepted($student->id, $context->id);
        $response = new response_generate_text(true);
        $response->set_response_data(['generatedcontent' => 'Explain the role of cron.']);
        $manager = $this->manager();
        $manager->expects($this->once())->method('process_action')->with($this->callback(
            function (generate_text $action) use ($student, $context): bool {
                return $action->get_configuration('contextid') === (int) $context->id
                    && $action->get_configuration('userid') === (int) $student->id
                    && $action->get_configuration('prompttext') === 'Ask one question.';
            }
        ))->willReturn($response);
        $adapter = new moodle_text_generator($manager);
        $this->assertSame('Explain the role of cron.', $adapter->generate($context, $student->id, 'Ask one question.'));
    }

    /**
     * No provider traffic before native policy acceptance.
     */
    public function test_policy_required(): void {
        [$student, $context] = $this->actor();
        $manager = $this->manager();
        $manager->expects($this->never())->method('process_action');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('aipolicyrequired', 'mod_aicoach'));
        (new moodle_text_generator($manager))->generate($context, $student->id, 'Question');
    }

    /**
     * Reject acting on behalf of another user.
     */
    public function test_actor_cannot_be_spoofed(): void {
        [$student, $context] = $this->actor();
        $manager = $this->manager();
        $manager->expects($this->never())->method('process_action');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidactor', 'mod_aicoach'));
        (new moodle_text_generator($manager))->generate($context, $student->id + 1, 'Question');
    }

    /**
     * Do not expose provider diagnostics.
     */
    public function test_provider_failure_is_sanitised(): void {
        [$student, $context] = $this->actor();
        manager::user_policy_accepted($student->id, $context->id);
        $response = $this->createMock(response_generate_text::class);
        $response->method('get_success')->willReturn(false);
        $response->method('get_errormessage')->willReturn('Private provider detail');
        $manager = $this->manager();
        $manager->expects($this->once())->method('process_action')->willReturn($response);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('aifailed', 'mod_aicoach'));
        (new moodle_text_generator($manager))->generate($context, $student->id, 'Question');
    }

    /**
     * Reject whitespace-only replies.
     */
    public function test_empty_response_is_rejected(): void {
        [$student, $context] = $this->actor();
        manager::user_policy_accepted($student->id, $context->id);
        $response = new response_generate_text(true);
        $response->set_response_data(['generatedcontent' => '   ']);
        $manager = $this->manager();
        $manager->expects($this->once())->method('process_action')->willReturn($response);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('aiempty', 'mod_aicoach'));
        (new moodle_text_generator($manager))->generate($context, $student->id, 'Question');
    }

    /**
     * Provider exceptions must not expose private diagnostics.
     */
    public function test_provider_exception_is_sanitised(): void {
        [$student, $context] = $this->actor();
        manager::user_policy_accepted($student->id, $context->id);
        $manager = $this->manager();
        $manager->expects($this->once())->method('process_action')
            ->willThrowException(new \RuntimeException('Private provider detail'));
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('aifailed', 'mod_aicoach'));
        (new moodle_text_generator($manager))->generate($context, $student->id, 'Question');
    }

    /**
     * Oversized prompts are rejected before provider traffic.
     */
    public function test_prompt_budget(): void {
        [$student, $context] = $this->actor();
        manager::user_policy_accepted($student->id, $context->id);
        $manager = $this->manager();
        $manager->expects($this->never())->method('process_action');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidprompt', 'mod_aicoach'));
        (new moodle_text_generator($manager))->generate($context, $student->id, str_repeat('x', 60001));
    }

    /**
     * Denied activity capabilities stop the request before provider traffic.
     */
    public function test_attempt_capability_required(): void {
        global $DB;
        [$student, $context] = $this->actor();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability('mod/aicoach:attempt', CAP_PROHIBIT, $roleid, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($student);
        $manager = $this->manager();
        $manager->expects($this->never())->method('process_action');
        $this->expectException(\required_capability_exception::class);
        (new moodle_text_generator($manager))->generate($context, $student->id, 'Question');
    }

    /**
     * Empty prompts must never reach the provider.
     */
    public function test_empty_prompt(): void {
        [$student, $context] = $this->actor();
        manager::user_policy_accepted($student->id, $context->id);
        $manager = $this->manager();
        $manager->expects($this->never())->method('process_action');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidprompt', 'mod_aicoach'));
        (new moodle_text_generator($manager))->generate($context, $student->id, '   ');
    }
}
