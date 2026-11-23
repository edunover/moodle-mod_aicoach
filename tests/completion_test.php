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

use mod_aicoach\completion\custom_completion;

#[\PHPUnit\Framework\Attributes\CoversClass(custom_completion::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('aicoach_supports')]
#[\PHPUnit\Framework\Attributes\CoversFunction('aicoach_get_coursemodule_info')]
#[\PHPUnit\Framework\Attributes\CoversFunction('mod_aicoach_get_completion_active_rule_descriptions')]
/**
 * Native completion integration using durable participation metadata only.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\completion\custom_completion
 * @covers     ::aicoach_supports
 * @covers     ::aicoach_get_coursemodule_info
 * @covers     ::mod_aicoach_get_completion_active_rule_descriptions
 */
final class completion_test extends \advanced_testcase {
    /**
     * Create a student and an activity with automatic completion enabled.
     *
     * @return array Course, activity, student and cached course module.
     */
    private function fixture(): array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->dirroot . '/mod/aicoach/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablecompletion', 1);
        $g = $this->getDataGenerator();
        $course = $g->create_course(['enablecompletion' => 1]);
        $activity = $g->create_module('aicoach', [
            'course' => $course->id, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionattempt' => 1,
            'intro' => '<p>Visible course description</p>', 'introformat' => FORMAT_HTML, 'showdescription' => 1,
        ]);
        $user = $g->create_user();
        $g->enrol_user($user->id, $course->id, 'student');
        $cm = get_fast_modinfo($course, $user->id)->get_cm($activity->cmid);
        return [$course, $activity, $user, $cm];
    }

    /**
     * Store metadata without any retained conversation or assessment.
     *
     * @param int $activityid Activity ID.
     * @param int $userid Learner ID.
     * @param array $data Attempt overrides.
     * @return int Attempt ID.
     */
    private function attempt(int $activityid, int $userid, array $data = []): int {
        global $DB;
        return $DB->insert_record('aicoach_attempts', (object) ($data + [
            'aicoachid' => $activityid, 'userid' => $userid, 'attemptno' => 1,
            'status' => 'completed', 'questioncount' => 10, 'answered' => 10,
            'startkey' => hash('sha256', uniqid('', true)), 'fingerprint' => str_repeat('f', 64),
            'historymode' => 'none', 'timefinished' => time(),
        ]));
    }

    /**
     * Only a fully completed attempt counts; active, abandoned, expired and interrupted attempts do not.
     */
    public function test_attempt_states_and_question_count(): void {
        global $DB;
        [$course, $activity, $user, $cm] = $this->fixture();
        $custom = new custom_completion($cm, (int) $user->id);
        $this->assertSame(COMPLETION_INCOMPLETE, $custom->get_state('completionattempt'));
        $id = $this->attempt($activity->id, $user->id);
        $cases = [
            ['active', 0, 10, COMPLETION_INCOMPLETE],
            ['active', 10, 10, COMPLETION_INCOMPLETE],
            ['abandoned', 10, 10, COMPLETION_INCOMPLETE],
            ['expired', 10, 10, COMPLETION_INCOMPLETE],
            ['interrupted', 10, 10, COMPLETION_INCOMPLETE],
            ['completed', 0, 0, COMPLETION_INCOMPLETE],
            ['completed', 9, 10, COMPLETION_INCOMPLETE],
            ['completed', 10, 10, COMPLETION_COMPLETE],
        ];
        foreach ($cases as [$status, $answered, $total, $expected]) {
            $DB->update_record('aicoach_attempts', (object) [
                'id' => $id, 'status' => $status, 'answered' => $answered, 'questioncount' => $total,
            ]);
            $this->assertSame($expected, $custom->get_state('completionattempt'), $status . ':' . $answered);
        }
        // A later stopped attempt and a changed activity question count do not invalidate an earlier completion.
        $this->attempt($activity->id, $user->id, ['attemptno' => 2, 'status' => 'abandoned', 'answered' => 0]);
        $DB->set_field('aicoach', 'maxquestions', 20, ['id' => $activity->id]);
        $this->assertSame(COMPLETION_COMPLETE, $custom->get_state('completionattempt'));
        $this->assertFalse($DB->record_exists('aicoach_turns', ['attemptid' => $id]));
    }

    /**
     * Another learner or another activity cannot satisfy the condition.
     */
    public function test_owner_and_activity_scope(): void {
        [$course, $activity, $user, $cm] = $this->fixture();
        $other = $this->getDataGenerator()->create_user();
        $otheractivity = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $this->attempt($activity->id, $other->id);
        $this->attempt($otheractivity->id, $user->id);
        $custom = new custom_completion($cm, (int) $user->id);
        $this->assertSame(COMPLETION_INCOMPLETE, $custom->get_state('completionattempt'));
        $this->attempt($activity->id, $user->id);
        $this->assertSame(COMPLETION_COMPLETE, $custom->get_overall_completion_state());
    }

    /**
     * Native cached information exposes only the enabled rule and preserves the course description.
     */
    public function test_cached_information_and_descriptions(): void {
        global $DB;
        [$course, $activity, $user, $cm] = $this->fixture();
        $custom = new custom_completion($cm, (int) $user->id);
        $this->assertTrue(aicoach_supports(FEATURE_COMPLETION_HAS_RULES));
        $this->assertFalse(aicoach_supports(FEATURE_GRADE_HAS_GRADE));
        $this->assertSame(['completionattempt'], $custom->get_defined_custom_rules());
        $this->assertSame(['completionattempt'], $custom->get_sort_order());
        $this->assertSame(['completionattempt'], $custom->get_available_custom_rules());
        $descriptions = [get_string('completionattempt', 'mod_aicoach')];
        $this->assertSame($descriptions, mod_aicoach_get_completion_active_rule_descriptions($cm));
        $this->assertSame($descriptions[0], $custom->get_custom_rule_descriptions()['completionattempt']);
        $record = get_coursemodule_from_instance('aicoach', $activity->id);
        $this->assertStringContainsString('Visible course description', aicoach_get_coursemodule_info($record)->content);
        foreach ([COMPLETION_TRACKING_NONE, COMPLETION_TRACKING_MANUAL] as $mode) {
            $record->completion = $mode;
            $info = aicoach_get_coursemodule_info($record);
            $this->assertEmpty($info->customdata['customcompletionrules'] ?? []);
            $this->assertSame([], mod_aicoach_get_completion_active_rule_descriptions($record));
        }
        $DB->set_field('aicoach', 'completionattempt', 0, ['id' => $activity->id]);
        rebuild_course_cache($course->id, true);
        $cm = get_fast_modinfo($course, $user->id)->get_cm($activity->cmid);
        $this->assertSame([], (new custom_completion($cm, (int) $user->id))->get_available_custom_rules());
        $this->assertSame([], mod_aicoach_get_completion_active_rule_descriptions($cm));
        $record->instance = 0;
        $this->assertFalse(aicoach_get_coursemodule_info($record));
    }

    /**
     * Unknown completion rules cannot silently report success.
     */
    public function test_unknown_rule_is_rejected(): void {
        [, , $user, $cm] = $this->fixture();
        $this->expectException(\coding_exception::class);
        (new custom_completion($cm, (int) $user->id))->get_state('unknownrule');
    }

    /**
     * Native recalculation recognises an earlier attempt, including after content has been purged.
     */
    public function test_native_recalculation_of_historical_completion(): void {
        global $DB;
        [$course, $activity, $user, $cm] = $this->fixture();
        $completion = new \completion_info($course);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm, false, $user->id)->completionstate);
        $this->attempt($activity->id, $user->id);
        $completion->update_state($cm, COMPLETION_COMPLETE, $user->id);
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm, false, $user->id)->completionstate);
        $this->assertEquals(COMPLETION_COMPLETE, $DB->get_field('course_modules_completion', 'completionstate', [
            'coursemoduleid' => $cm->id, 'userid' => $user->id,
        ]));
    }
}
