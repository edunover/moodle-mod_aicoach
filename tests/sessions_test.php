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

use mod_aicoach\local\sessions;
use mod_aicoach\local\session_ai;
use mod_aicoach\local\learner_access;

#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_aicoach_upgrade')]
#[\PHPUnit\Framework\Attributes\CoversClass(sessions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\progression_policy::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(session_ai::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\generation_recovery::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\language_style::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(learner_access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\task\purge_history::class)]
/**
 * Real learner permissions, durable attempts and Socratic dialogue transitions.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::xmldb_aicoach_upgrade
 * @covers     \mod_aicoach\local\sessions
 * @covers     \mod_aicoach\local\progression_policy
 * @covers     \mod_aicoach\local\generation_recovery
 * @covers     \mod_aicoach\local\session_ai
 * @covers     \mod_aicoach\local\language_style
 * @covers     \mod_aicoach\local\learner_access
 * @covers     \mod_aicoach\task\purge_history
 */
final class sessions_test extends \advanced_testcase {
    /**
     * Direct service calls from an already opened form cannot circumvent a closed campaign.
     */
    public function test_closed_beta_preserves_attempt_and_reports(): void {
        global $DB;
        [$activity, $page, $student] = $this->fixture(['maxattempts' => 2]);
        $generator = $this->generator($this->question($page));
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $generator);
        $this->setAdminUser();
        $snapshot = \mod_aicoach\local\question_preview::snapshot($activity->cmid);
        $token = \mod_aicoach\local\question_preview::issue_token($activity->cmid, $snapshot['fingerprint']);
        $cache = \core_cache\cache::make('mod_aicoach', 'betamarker');
        $cache->set('state', \mod_aicoach\local\beta_access::observation(404, time(), time() + 900));
        $denied = function (callable $operation): void {
            try {
                $operation();
                $this->fail('A closed campaign allowed a write.');
            } catch (\moodle_exception $e) {
                $this->assertSame('betareadonly', $e->errorcode);
            }
        };
        $denied(fn() => \mod_aicoach\local\source_selection::save($activity->cmid, [], 'Changed'));
        $denied(fn() => \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token));
        $this->assertEquals([$page->cmid], \mod_aicoach\local\source_selection::selected($activity->cmid));
        $this->assertSame(1, (int) \mod_aicoach\local\reports::listing($activity->cmid)['total']);
        $this->setUser($student);
        $denied(fn() => sessions::start($activity->cmid, str_repeat('b', 64), $generator));
        foreach (['answer', 'next', 'finish', 'retry'] as $action) {
            $denied(fn() => sessions::act($activity->cmid, $id, 0, $action, 'Answer', $generator));
        }
        $attempt = sessions::view($activity->cmid, $id);
        $this->assertSame('active', $attempt['status']);
        $this->assertEquals(0, $attempt['revision']);
        $this->assertCount(1, sessions::listing($activity->cmid));
        $this->assertEquals(1, $DB->count_records('aicoach_turns', ['attemptid' => $id]));
        $html = \mod_aicoach\local\conversation::render($attempt, $activity->cmid, '', true);
        $this->assertStringNotContainsString('<form', $html);
        $cache->set('state', \mod_aicoach\local\beta_access::observation(200, time(), 0));
        sessions::act($activity->cmid, $id, 0, 'finish');
        $this->assertNotSame('active', sessions::view($activity->cmid, $id)['status']);
    }

    /** @var string Synthetic source shared by questions and internal evidence. */
    private const SOURCE = 'Le cron exécute les tâches planifiées de Moodle.';

    /**
     * Participation completes with correct or still-partial answers, for all three retention choices.
     */
    public function test_finished_attempt_updates_native_completion(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/completionlib.php');
        foreach (['none', 'summary', 'full'] as $history) {
            foreach (['advance', 'hint'] as $move) {
                [$activity, $page, $student] = $this->fixture([
                    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionattempt' => 1,
                    'maxfollowups' => 0, 'historymode' => $history,
                ]);
                $cm = get_fast_modinfo($activity->course)->get_cm($activity->cmid);
                $completion = new \completion_info(get_course($activity->course));
                $ai = $this->generator($this->question($page), $this->coaching($move, $move === 'hint' ? 'Quel lien ?' : ''));
                $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
                $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm)->completionstate);
                sessions::act($activity->cmid, $id, 0, 'answer', 'Une tâche planifiée.', $ai);
                $view = sessions::view($activity->cmid, $id);
                $this->assertSame('completed', $view['status']);
                $this->assertSame($move === 'advance' ? 'independent' : 'review', $view['summary'][0]['outcome']);
                $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm)->completionstate);
                $this->assertEquals(COMPLETION_COMPLETE, $DB->get_field('course_modules_completion', 'completionstate', [
                    'coursemoduleid' => $cm->id, 'userid' => $student->id,
                ]));
                $this->assertFalse($DB->record_exists('grade_items', ['itemmodule' => 'aicoach', 'iteminstance' => $activity->id]));
            }
        }
    }

    /**
     * Neither a follow-up nor closing the first question completes a two-question attempt.
     */
    public function test_completion_waits_for_last_question(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        [$activity, $page] = $this->fixture([
            'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionattempt' => 1, 'maxquestions' => 2,
        ]);
        $cm = get_fast_modinfo($activity->course)->get_cm($activity->cmid);
        $completion = new \completion_info(get_course($activity->course));
        $ai = $this->generator(
            $this->question($page),
            $this->coaching('hint', 'Quel lien faites-vous ?'),
            $this->coaching(),
            $this->question($page, 'Pourquoi planifier le cron ?'),
            $this->coaching()
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        foreach (['answer', 'answer', 'next', 'answer'] as $index => $action) {
            $view = sessions::view($activity->cmid, $id);
            sessions::act($activity->cmid, $id, $view['revision'], $action, 'Une tâche planifiée.', $ai);
            $this->assertEquals(
                $index === 3 ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE,
                $completion->get_data($cm)->completionstate
            );
        }
    }

    /**
     * Early stopping and exhausted AI recovery do not complete the native activity.
     */
    public function test_stopped_or_interrupted_does_not_complete(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        foreach (['stop', 'analysis', 'next'] as $scenario) {
            [$activity, $page, $student] = $this->fixture([
                'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionattempt' => 1,
                'maxquestions' => $scenario === 'next' ? 2 : 1,
            ]);
            $responses = [$this->question($page)];
            if ($scenario === 'next') {
                $responses[] = $this->coaching();
            }
            if ($scenario !== 'stop') {
                $responses = array_merge($responses, ['{}', '{}', '{}']);
            }
            $ai = $this->generator(...$responses);
            $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
            sessions::act($activity->cmid, $id, 0, $scenario === 'stop' ? 'finish' : 'answer', 'Une tâche.', $ai);
            if ($scenario === 'next') {
                $view = sessions::view($activity->cmid, $id);
                sessions::act($activity->cmid, $id, $view['revision'], 'next', '', $ai);
            }
            $view = sessions::view($activity->cmid, $id);
            $this->assertSame($scenario === 'stop' ? 'abandoned' : 'interrupted', $view['status']);
            $cm = get_fast_modinfo($activity->course)->get_cm($activity->cmid);
            $completion = new \completion_info(get_course($activity->course));
            $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm)->completionstate);
            $custom = new \mod_aicoach\completion\custom_completion($cm, (int) $student->id);
            $this->assertSame(COMPLETION_INCOMPLETE, $custom->get_state('completionattempt'));
        }
    }

    /**
     * No automatic writes occur for manual tracking, disabled tracking, an unchecked rule or a disabled course.
     */
    public function test_completion_respects_native_tracking_choices(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/completionlib.php');
        $cases = [
            [COMPLETION_TRACKING_NONE, 1, 1], [COMPLETION_TRACKING_MANUAL, 1, 1],
            [COMPLETION_TRACKING_AUTOMATIC, 0, 1], [COMPLETION_TRACKING_AUTOMATIC, 1, 0],
        ];
        foreach ($cases as [$mode, $rule, $courseenabled]) {
            [$activity, $page, $student] = $this->fixture(['completion' => $mode, 'completionattempt' => $rule]);
            if (!$courseenabled) {
                $DB->set_field('course', 'enablecompletion', 0, ['id' => $activity->course]);
                rebuild_course_cache($activity->course, true);
            }
            $ai = $this->generator($this->question($page), $this->coaching());
            $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
            sessions::act($activity->cmid, $id, 0, 'answer', 'Une tâche planifiée.', $ai);
            $this->assertSame('completed', sessions::view($activity->cmid, $id)['status']);
            $this->assertFalse($DB->record_exists('course_modules_completion', [
                'coursemoduleid' => $activity->cmid, 'userid' => $student->id, 'completionstate' => COMPLETION_COMPLETE,
            ]));
        }
    }

    /**
     * History expiry and starting or stopping another attempt cannot revoke completion.
     */
    public function test_completion_survives_purge_and_later_attempt(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/completionlib.php');
        [$activity, $page, $student] = $this->fixture([
            'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionattempt' => 1,
            'historymode' => 'full', 'retentiondays' => 1, 'maxattempts' => 2,
        ]);
        $ai = $this->generator($this->question($page), $this->coaching(), $this->question($page));
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Une tâche planifiée.', $ai);
        $DB->set_field('aicoach_attempts', 'timemodified', time() - 2 * DAYSECS, ['id' => $id]);
        (new \mod_aicoach\task\purge_history())->execute();
        $this->assertFalse($DB->record_exists('aicoach_turns', ['attemptid' => $id]));
        $this->assertNull($DB->get_field('aicoach_attempts', 'summary', ['id' => $id]));
        $second = sessions::start($activity->cmid, str_repeat('b', 64), $ai);
        sessions::act($activity->cmid, $second, 0, 'finish');
        $cm = get_fast_modinfo($activity->course)->get_cm($activity->cmid);
        $custom = new \mod_aicoach\completion\custom_completion($cm, (int) $student->id);
        $this->assertSame(COMPLETION_COMPLETE, $custom->get_state('completionattempt'));
        $completion = new \completion_info(get_course($activity->course));
        $completion->update_state($cm, COMPLETION_UNKNOWN);
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm)->completionstate);
    }

    /**
     * Initial questions and follow-ups use the chosen style independently of learning difficulty.
     */
    public function test_language_levels_reach_both_learner_prompts(): void {
        global $DB, $SESSION;
        [$activity, $page] = $this->fixture(['difficulty' => 3]);
        foreach (['fr', 'nl', 'en'] as $language) {
            // CI ships only English core strings; set the session locale explicitly for prompt propagation.
            $SESSION->forcelang = $language;
            foreach ([11, 12, 13, 14] as $level) {
                $DB->set_field('aicoach', 'languagelevel', $level, ['id' => $activity->id]);
                $snapshot = learner_access::snapshot($activity->cmid, $language);
                $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
                $ai->expects($this->exactly(2))->method('generate')->with(
                    $this->anything(),
                    $this->anything(),
                    $this->callback(function (string $prompt) use ($level, $language): bool {
                        $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                        $this->assertSame($level, $data['languagelevel']);
                        $this->assertSame($language, $data['language']);
                        if (isset($data['difficulty'])) {
                            $this->assertSame(3, $data['difficulty']);
                        }
                        $this->assertStringContainsString(\mod_aicoach\local\language_style::instruction($level), $prompt);
                        $this->assertStringContainsString('ni les critères de compréhension', $prompt);
                        $this->assertStringContainsString('Ne présume pas que l’apprenant voit les sources internes', $prompt);
                        $this->assertStringContainsString('the capacity we are looking for', $prompt);
                        return true;
                    })
                )->willReturnOnConsecutiveCalls($this->question($page), $this->coaching('hint', 'Quel lien faites-vous ?'));
                $question = session_ai::question($snapshot, 3, [], $ai);
                $dialogue = [['question' => $question['question'], 'answer' => 'Une tâche.']];
                $result = session_ai::coach($snapshot, $question, $dialogue, $ai);
                $this->assertSame(self::SOURCE, $result['quote']);
                $this->assertSame('hint', $result['move']);
            }
        }
    }

    /**
     * Upgrade keeps existing attempts usable; a later style change affects only the next generated message.
     */
    public function test_language_upgrade_and_change_keep_active_attempt(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        [$activity, $page] = $this->fixture(['maxquestions' => 10]);
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator($this->question($page)));
        $before = sessions::view($activity->cmid, $id);
        $DB->get_manager()->drop_field(new \xmldb_table('aicoach'), new \xmldb_field('languagelevel'));
        set_config('version', 2026111700, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111700));
        upgrade_finished();
        // Moodle purges caches on upgrade. Simulate the open campaign on the next request.
        require_once($CFG->libdir . '/filelib.php');
        \curl::mock_response('');
        $this->assertEquals(13, $DB->get_field('aicoach', 'languagelevel', ['id' => $activity->id]));
        $this->assertSame($before, sessions::view($activity->cmid, $id));
        $DB->set_field('aicoach', 'languagelevel', 11, ['id' => $activity->id]);
        $this->assertSame($before, sessions::view($activity->cmid, $id));
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->once())->method('generate')->with(
            $this->anything(),
            $this->anything(),
            $this->callback(function (string $prompt): bool {
                $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                $this->assertSame(11, $data['languagelevel']);
                return true;
            })
        )->willReturn($this->coaching('rephrase', 'Que fait une tâche ?'));
        sessions::act($activity->cmid, $id, $before['revision'], 'answer', 'Une tâche.', $ai);
        $after = sessions::view($activity->cmid, $id);
        $this->assertSame('awaiting', $after['turn']['status']);
        $this->assertSame('Que fait une tâche ?', $after['turn']['prompt']);
        $this->assertSame($before['turn']['question'], $after['turn']['question']);
        $this->assertCount(1, sessions::listing($activity->cmid));
    }

    /**
     * Three refused next questions stop without counting a failed generation or consuming an allowed attempt.
     */
    public function test_exhausted_questions_preserve_entitlement(): void {
        global $DB;
        [$activity, $page] = $this->fixture(['maxquestions' => 10, 'historymode' => 'full']);
        $ai = $this->generator(
            $this->question($page),
            $this->coaching(),
            '{}',
            '{}',
            '{}',
            $this->question($page, 'Pourquoi faut-il planifier le cron ?')
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Une tâche planifiée.', $ai);
        $before = sessions::view($activity->cmid, $id);
        sessions::act($activity->cmid, $id, $before['revision'], 'next', '', $ai);
        $after = sessions::view($activity->cmid, $id);
        $this->assertSame('interrupted', $after['status']);
        $this->assertEquals(1, $after['answered']);
        $this->assertCount(1, $after['turns']);
        $this->assertSame('independent', $after['summary'][0]['outcome']);
        $tasks = $DB->get_records('task_adhoc', ['classname' => '\\mod_aicoach\\task\\notify_generation_incident']);
        $this->assertCount(1, $tasks);
        $data = json_decode(reset($tasks)->customdata, true);
        $this->assertSame(3, $data['rejections']);
        $this->assertSame('exhausted', $data['outcome']);
        $this->assertArrayNotHasKey('userid', $data);
        $this->assertStringNotContainsString('Une tâche planifiée.', json_encode($data));
        $newid = sessions::start($activity->cmid, str_repeat('b', 64), $ai);
        $this->assertNotSame($id, $newid);
        $this->assertEquals(2, sessions::view($activity->cmid, $newid)['attemptno']);
    }

    /**
     * Exhausted analysis leaves no fabricated assessment and automatically asks the next question.
     */
    public function test_exhausted_analysis_skips_without_penalty(): void {
        foreach ([0, 1] as $followups) {
            [$activity, $page] = $this->fixture(['maxquestions' => 3]);
            $responses = [$this->question($page)];
            if ($followups) {
                $responses[] = $this->coaching('hint', 'Quel lien faites-vous avec le temps ?');
            }
            $responses = array_merge(
                $responses,
                ['not JSON', 'not JSON', 'not JSON', $this->question($page, 'Pourquoi faut-il planifier le cron ?')]
            );
            $ai = $this->generator(...$responses);
            $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
            if ($followups) {
                sessions::act($activity->cmid, $id, 0, 'answer', 'Une tâche.', $ai);
            }
            $before = sessions::view($activity->cmid, $id);
            sessions::act($activity->cmid, $id, $before['revision'], 'answer', 'Une tâche planifiée.', $ai);
            $after = sessions::view($activity->cmid, $id);
            $this->assertEquals(2, $after['turn']['position']);
            $this->assertSame('awaiting', $after['turn']['status']);
            $this->assertSame('notassessed', $after['turns'][0]['outcome']);
            $this->assertSame('', $after['turns'][0]['reflection']);
            $this->assertSame('', $after['turns'][0]['explanation']);
            $this->assertCount($followups + 1, $after['turns'][0]['dialogue']);
            $this->assertArrayNotHasKey('reflection', $after['turns'][0]['dialogue'][$followups]);
            $this->assertSame('Une tâche planifiée.', $after['turns'][0]['dialogue'][$followups]['answer']);
        }
    }

    /**
     * An ambiguous initial question is reformulated using the same evidence before the learner sees it.
     */
    public function test_unnamed_subject_is_reformulated_before_display(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $text = 'Le rôle de Parent permet de consulter les notes de son enfant.';
        $DB->set_field('page', 'content', $text, ['id' => $page->id]);
        $clear = 'Quelles informations un adulte référent peut-il consulter grâce au rôle de Parent ?';
        $targets = [];
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->exactly(2))->method('generate')->willReturnCallback(
            function ($context, $userid, string $prompt) use (&$targets, $text, $clear): string {
                $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                $question = 'Quelles informations un adulte référent peut-il consulter grâce à ce rôle ?';
                if ($targets) {
                    $this->assertStringContainsString('La question précédente ne nommait pas son sujet', $prompt);
                    $question = $clear;
                }
                $targets[] = $data['targetsourceid'];
                return json_encode([
                    'question' => $question, 'answer' => 'Les notes de son enfant.',
                    'sourceid' => $data['targetsourceid'], 'quote' => $text,
                ]);
            }
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        $this->assertSame($targets[0], $targets[1]);
        $this->assertSame($clear, sessions::view($activity->cmid, $id)['turn']['prompt']);
    }

    /**
     * A source change stops replacement calls before another prompt can be sent.
     */
    public function test_replacement_rechecks_sources(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->once())->method('generate')->willReturnCallback(function () use ($DB, $page): string {
            $DB->set_field('page', 'content', 'Changed source.', ['id' => $page->id]);
            return '{}';
        });
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sessionchanged', 'mod_aicoach'));
        sessions::start($activity->cmid, str_repeat('a', 64), $ai);
    }

    /**
     * French, Dutch and English are sent to both generation paths without changing source quotations.
     */
    public function test_dialogue_languages(): void {
        [$activity, $page] = $this->fixture();
        foreach (['fr', 'nl', 'en'] as $language) {
            $snapshot = learner_access::snapshot($activity->cmid, $language);
            $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
            $ai->expects($this->exactly(2))->method('generate')->with(
                $this->anything(),
                $this->anything(),
                $this->callback(function (string $prompt) use ($language): bool {
                    $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                    $this->assertSame($language, $data['language']);
                    $this->assertStringContainsString('Ne présume pas que l’apprenant voit les sources internes', $prompt);
                    return true;
                })
            )->willReturnOnConsecutiveCalls($this->question($page), $this->coaching());
            $question = session_ai::question($snapshot, 1, [], $ai);
            $dialogue = [['question' => 'Une question ?', 'answer' => 'Une réponse.']];
            $feedback = session_ai::coach($snapshot, $question, $dialogue, $ai);
            $this->assertSame(self::SOURCE, $feedback['quote']);
        }
    }

    /**
     * Persist each language level actually used, keeping unknown legacy history distinct from current settings.
     */
    public function test_recorded_language_levels(): void {
        global $DB;
        [$activity, $page] = $this->fixture(['maxquestions' => 3, 'languagelevel' => 13]);
        $ai = $this->generator(
            $this->question($page),
            $this->coaching(),
            $this->question($page, 'Pourquoi le cron est-il planifié ?'),
            $this->coaching()
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        $this->assertSame('[13]', $DB->get_field('aicoach_attempts', 'languagelevels', ['id' => $id]));
        $DB->set_field('aicoach', 'languagelevel', 14, ['id' => $activity->id]);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Le cron exécute les tâches.', $ai);
        $this->assertSame('[13,14]', $DB->get_field('aicoach_attempts', 'languagelevels', ['id' => $id]));
        $DB->set_field('aicoach', 'languagelevel', 11, ['id' => $activity->id]);
        $view = sessions::view($activity->cmid, $id);
        sessions::act($activity->cmid, $id, $view['revision'], 'next', '', $ai);
        $this->assertSame('[13,14,11]', $DB->get_field('aicoach_attempts', 'languagelevels', ['id' => $id]));
        $DB->set_field('aicoach_attempts', 'languagelevels', '[5,6,null]', ['id' => $id]);
        $state = sessions::view($activity->cmid, $id);
        sessions::act(
            $activity->cmid,
            $id,
            $state['revision'],
            'answer',
            'Une tâche.',
            $this->generator($this->coaching('rephrase', 'Que fait une tâche ?'))
        );
        $this->assertSame('[5,6,null,11]', $DB->get_field('aicoach_attempts', 'languagelevels', ['id' => $id]));
        $DB->set_field('aicoach_attempts', 'languagelevels', null, ['id' => $id]);
        $view = sessions::view($activity->cmid, $id);
        sessions::act($activity->cmid, $id, $view['revision'], 'answer', 'Des tâches planifiées.', $ai);
        $this->assertSame('[null,11]', $DB->get_field('aicoach_attempts', 'languagelevels', ['id' => $id]));
    }

    /**
     * All modes reach the actual provider prompt, persist across reads and survive summary-only retention.
     */
    public function test_progression_modes_reach_prompts_and_retained_summaries(): void {
        global $DB;
        $cases = [
            ['constant', 1, [1, 1, 1]], ['constant', 2, [2, 2, 2]], ['constant', 3, [3, 3, 3]],
            ['progressive', 3, [1]], ['progressive', 2, [1, 3]], ['progressive', 1, [1, 2, 3]],
            ['progressive', 3, [1, 1, 1, 1, 1, 2, 2, 2, 2, 3]],
            ['adaptive', 1, [1, 1, 2, 2, 3, 3]], ['adaptive', 2, [2, 2, 3, 3]], ['adaptive', 3, [3, 3, 3]],
        ];
        foreach ($cases as [$mode, $initial, $expected]) {
            [$activity, $page] = $this->fixture([
                'progression' => $mode, 'difficulty' => $initial, 'maxquestions' => count($expected), 'historymode' => 'summary',
            ]);
            $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, $expected[0]));
            foreach ($expected as $index => $level) {
                if ($index) {
                    $this->progression_action($activity, $id, 'next', $this->question_at_level($page, $index + 1, $level));
                }
                $before = sessions::view($activity->cmid, $id);
                $this->assertEquals($index + 1, $before['turn']['position']);
                $this->assertSame($before, sessions::view($activity->cmid, $id));
                $this->assertSame($id, sessions::start($activity->cmid, str_repeat('a', 64), $this->generator()));
                $attempt = $DB->get_record('aicoach_attempts', ['id' => $id]);
                $this->assertSame($mode, $attempt->progression);
                $this->assertEquals($expected[0], $attempt->initialdifficulty);
                $this->assertEquals($level, $attempt->difficulty);
                $this->assertEquals($level, $DB->get_field('aicoach_turns', 'difficulty', [
                    'attemptid' => $id, 'position' => $index + 1,
                ]));
                $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
            }
            $this->assertSame('completed', $view['status']);
            $this->assertSame($expected, array_column($view['summary'], 'difficulty'));
            $this->assertFalse($DB->record_exists('aicoach_turns', ['attemptid' => $id]));
            $this->setAdminUser();
            $labels = array_map(
                static fn($level) => get_string([1 => 'easy', 2 => 'medium', 3 => 'hard'][$level], 'mod_aicoach'),
                $expected
            );
            $report = \mod_aicoach\local\reports::detail($activity->cmid, $id);
            $this->assertSame($labels, array_column($report['questions'], 'questiondifficulty'));
        }
    }

    /**
     * Assisted success never promotes; exhausted guidance lowers once and resets the evidence window.
     */
    public function test_adaptive_progression_counts_root_questions_not_followups(): void {
        global $DB;
        [$activity, $page] = $this->fixture([
            'progression' => 'adaptive', 'difficulty' => 2, 'maxquestions' => 6, 'maxfollowups' => 2,
        ]);
        $levels = [2, 2, 2, 3, 2, 2];
        $moves = [['hint', 'advance'], ['advance'], ['advance'], ['hint', 'rephrase', 'hint'], ['advance'], ['advance']];
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, 2));
        foreach ($moves as $index => $answers) {
            if ($index) {
                $this->progression_action($activity, $id, 'next', $this->question_at_level($page, $index + 1, $levels[$index]));
            }
            foreach ($answers as $reply => $move) {
                $response = $this->coaching($move, $move === 'advance' ? '' : 'Quel lien faites-vous au stade ' . $reply . ' ?');
                $view = $this->progression_action($activity, $id, 'answer', $this->generator($response));
                $this->assertEquals($levels[$index], $DB->get_field('aicoach_attempts', 'difficulty', ['id' => $id]));
                if ($reply < count($answers) - 1) {
                    $this->assertSame('awaiting', $view['turn']['status']);
                    $this->assertEquals($index, $view['answered']);
                }
            }
        }
        $this->assertSame($levels, array_column($view['summary'], 'difficulty'));
        $this->assertSame(
            ['assisted', 'independent', 'independent', 'review', 'independent', 'independent'],
            array_column($view['summary'], 'outcome')
        );
    }

    /**
     * Both partial and incorrect results lower the next root question, never below easy.
     */
    public function test_unsolved_questions_lower_adaptive_level_within_bounds(): void {
        foreach (['partial', 'incorrect'] as $assessment) {
            [$activity, $page] = $this->fixture([
                'progression' => 'adaptive', 'difficulty' => 3, 'maxquestions' => 4, 'maxfollowups' => 0,
            ]);
            $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, 3));
            $response = json_decode($this->coaching('hint', 'Quel lien ?'), true);
            $response['assessment'] = $assessment;
            foreach ([3, 2, 1, 1] as $index => $level) {
                if ($index) {
                    $this->progression_action($activity, $id, 'next', $this->question_at_level($page, $index + 1, $level));
                }
                $view = $this->progression_action($activity, $id, 'answer', $this->generator(json_encode($response)));
            }
            $this->assertSame([3, 2, 1, 1], array_column($view['summary'], 'difficulty'));
            $this->assertSame(['review', 'review', 'review', 'review'], array_column($view['summary'], 'outcome'));
        }
    }

    /**
     * An invalid analysis holds the level, breaks the streak and cannot replay a preceding failure.
     */
    public function test_adaptive_technical_skip_is_neutral(): void {
        global $DB;
        foreach (['advance', 'hint'] as $firstmove) {
            [$activity, $page] = $this->fixture([
                'progression' => 'adaptive', 'difficulty' => $firstmove === 'advance' ? 2 : 3,
                'maxquestions' => 5, 'maxfollowups' => 0,
            ]);
            $initial = $firstmove === 'advance' ? 2 : 3;
            $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, $initial));
            $this->progression_action($activity, $id, 'answer', $this->generator(
                $this->coaching($firstmove, $firstmove === 'advance' ? '' : 'Quel lien ?')
            ));
            $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 2, 2));
            $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
            $calls = 0;
            $ai->expects($this->exactly(4))->method('generate')->willReturnCallback(
                function ($context, $userid, string $prompt) use ($page, &$calls): string {
                    $calls++;
                    if ($calls < 4) {
                        return '{}';
                    }
                    $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                    $this->assertSame(2, $data['difficulty']);
                    return $this->question($page, 'Question initiale 3 ?');
                }
            );
            $view = $this->progression_action($activity, $id, 'answer', $ai);
            $this->assertEquals(3, $view['turn']['position']);
            $this->assertSame('notassessed', $view['turns'][1]['outcome']);
            $this->assertEquals(2, $DB->get_field('aicoach_attempts', 'difficulty', ['id' => $id]));
            $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
            $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 4, 2));
            $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
            $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 5, 3));
            $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
            $this->assertSame([$initial, 2, 2, 2, 3], array_column($view['summary'], 'difficulty'));
        }
    }

    /**
     * Transport errors and rejected questions do not commit a proposed increase; retries and stale actions cannot double it.
     */
    public function test_progression_commits_only_with_an_accepted_question(): void {
        global $DB;
        [$activity, $page] = $this->fixture(['progression' => 'adaptive', 'maxquestions' => 4, 'difficulty' => 1]);
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, 1));
        $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 2, 1));
        $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        $broken = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $broken->expects($this->once())->method('generate')->willThrowException(
            new \moodle_exception('aicreditexhausted', 'mod_aicoach')
        );
        try {
            $this->progression_action($activity, $id, 'next', $broken);
            $this->fail('Provider failure must leave the proposed difficulty uncommitted.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('aicreditexhausted', $exception->errorcode);
        }
        $this->assertEquals(1, $DB->get_field('aicoach_attempts', 'difficulty', ['id' => $id]));
        $this->assertEquals(2, $DB->count_records('aicoach_turns', ['attemptid' => $id]));
        $before = sessions::view($activity->cmid, $id);
        $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 3, 2, ['{}', '{}']));
        $this->assertEquals(2, $DB->get_field('aicoach_attempts', 'difficulty', ['id' => $id]));
        try {
            sessions::act($activity->cmid, $id, $before['revision'], 'next', '', $this->generator());
            $this->fail('A stale action must not generate another question.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('stalesession', $exception->errorcode);
        }
        $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        $view = $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 4, 2));
        $this->assertEquals(4, $view['turn']['position']);
    }

    /**
     * Exhausted question replacements never persist the unused harder difficulty.
     */
    public function test_interrupted_generation_preserves_last_delivered_level(): void {
        global $DB;
        [$activity, $page] = $this->fixture(['progression' => 'progressive', 'maxquestions' => 2, 'difficulty' => 3]);
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, 1));
        $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        $view = $this->progression_action($activity, $id, 'next', $this->generator('{}', '{}', '{}'));
        $this->assertSame('interrupted', $view['status']);
        $this->assertEquals(1, $DB->get_field('aicoach_attempts', 'difficulty', ['id' => $id]));
        $this->assertSame([1], array_column($view['summary'], 'difficulty'));
    }

    /**
     * Changing a pedagogical setting blocks continuation before AI use, including the newly enabled modes.
     */
    public function test_progression_settings_are_frozen_for_the_attempt(): void {
        global $DB;
        foreach (['constant', 'progressive', 'adaptive'] as $mode) {
            foreach (['difficulty' => 3, 'progression' => $mode === 'adaptive' ? 'constant' : 'adaptive'] as $field => $value) {
                [$activity, $page] = $this->fixture(['progression' => $mode, 'difficulty' => 1, 'maxquestions' => 3]);
                $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, 1));
                $DB->set_field('aicoach', $field, $value, ['id' => $activity->id]);
                try {
                    sessions::act($activity->cmid, $id, 0, 'answer', 'Une réponse.', $this->generator());
                    $this->fail('Changed pedagogical settings must invalidate this attempt.');
                } catch (\moodle_exception $exception) {
                    $this->assertSame('sessionchanged', $exception->errorcode);
                }
            }
        }
    }

    /**
     * Verify every replacement request asks for the intended level before returning a grounded question.
     *
     * @param \stdClass $page Selected source.
     * @param int $position Unique question number.
     * @param int $difficulty Expected provider input.
     * @param array $rejected Invalid responses preceding the accepted question.
     * @return \mod_aicoach\local\ai\text_generator Mocked native generator.
     */
    private function question_at_level(
        \stdClass $page,
        int $position,
        int $difficulty,
        array $rejected = []
    ): \mod_aicoach\local\ai\text_generator {
        $responses = array_merge($rejected, [$this->question($page, 'Question initiale ' . $position . ' ?')]);
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->exactly(count($responses)))->method('generate')->with(
            $this->anything(),
            $this->anything(),
            $this->callback(function (string $prompt) use ($difficulty): bool {
                $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                $this->assertSame($difficulty, $data['difficulty']);
                return true;
            })
        )->willReturnOnConsecutiveCalls(...$responses);
        return $ai;
    }

    /**
     * Submit from a freshly loaded view, as when resuming in another request.
     *
     * @param \stdClass $activity Activity.
     * @param int $id Owned attempt.
     * @param string $action Learner action.
     * @param \mod_aicoach\local\ai\text_generator $ai Controlled provider response.
     * @return array Reloaded learner view.
     */
    private function progression_action(
        \stdClass $activity,
        int $id,
        string $action,
        \mod_aicoach\local\ai\text_generator $ai
    ): array {
        $view = sessions::view($activity->cmid, $id);
        sessions::act($activity->cmid, $id, $view['revision'], $action, $action === 'answer' ? 'Une réponse.' : '', $ai);
        return sessions::view($activity->cmid, $id);
    }

    /**
     * Concrete scenario requests in all supported languages remain neutral, even with no follow-ups allowed.
     */
    public function test_context_examples_do_not_spend_followups(): void {
        global $DB, $SESSION;
        foreach (['fr', 'nl', 'en'] as $language) {
            [$activity, $page] = $this->fixture(['maxfollowups' => 0, 'historymode' => 'full']);
            $SESSION->forcelang = $language;
            $source = 'A Page presents content on a single page. A Book organises content into chapters.';
            $DB->set_field('page', 'content', '<p>' . $source . '</p>', ['id' => $page->id]);
            $question = 'Vous présentez un court contenu sur téléphone. Quel outil Moodle choisiriez-vous ?';
            $first = json_decode($this->question($page, $question), true);
            $first['quote'] = $source;
            $clarify = json_decode($this->clarification($question), true);
            $clarify['reflection'] = 'Imaginez un court texte présentant une formation, avec deux paragraphes.';
            $clarify['quote'] = $source;
            $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator(json_encode($first)));
            foreach (['Donnez un exemple de ce contenu.', 'Un texte ou une vidéo ?'] as $request) {
                $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
                $ai->expects($this->once())->method('generate')->with(
                    $this->anything(),
                    $this->anything(),
                    $this->callback(function (string $prompt) use ($language): bool {
                        $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                        $this->assertSame($language, $data['language']);
                        $this->assertSame(1, $data['guidancelevel']);
                        $this->assertSame(0, $data['remainingfollowups']);
                        $this->assertStringContainsString('réponds directement et concrètement', $prompt);
                        return true;
                    })
                )->willReturn(json_encode($clarify));
                $view = sessions::view($activity->cmid, $id);
                sessions::act($activity->cmid, $id, $view['revision'], 'answer', $request, $ai);
                $view = sessions::view($activity->cmid, $id);
                $this->assertSame('awaiting', $view['turn']['status']);
                $this->assertEquals(0, $view['answered']);
                $this->assertEquals(0, $view['turn']['relances']);
                $this->assertSame('notassessed', $view['turn']['outcome']);
                $this->assertSame($question, $view['turn']['prompt']);
                $this->assertStringNotContainsString('CORRIGE_PRIVE', json_encode($view));
            }
            $correct = json_decode($this->coaching(), true);
            $correct['quote'] = $source;
            $view = $this->progression_action($activity, $id, 'answer', $this->generator(json_encode($correct)));
            $this->assertSame('completed', $view['status']);
            $this->assertSame('independent', $view['summary'][0]['outcome']);
            $this->assertCount(3, $view['turns'][0]['dialogue']);
        }
    }

    /**
     * A clarification at the follow-up limit preserves earlier help and does not distort adaptive progression.
     */
    public function test_clarification_preserves_assessment_and_adaptive_evidence(): void {
        global $DB;
        [$activity, $page] = $this->fixture([
            'maxquestions' => 4, 'maxfollowups' => 1, 'progression' => 'adaptive', 'difficulty' => 2,
        ]);
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, 2));
        $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching('hint', 'Quel lien ?')));
        $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->clarification('Quel lien ?')));
        $this->assertEquals(1, $view['turn']['relances']);
        $this->assertSame('awaiting', $view['turn']['status']);
        $this->assertSame('partial', $DB->get_field('aicoach_turns', 'assessment', ['attemptid' => $id]));
        $this->assertEquals(0, $view['answered']);
        $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        $this->assertSame('assisted', $view['turn']['outcome']);
        foreach ([2 => 2, 3 => 2, 4 => 3] as $position => $level) {
            $this->progression_action($activity, $id, 'next', $this->question_at_level($page, $position, $level));
            $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        }
        $this->assertSame([2, 2, 2, 3], array_column($view['summary'], 'difficulty'));
    }

    /**
     * Failed clarification calls retain the request once; retrying cannot spend a follow-up or replay a stale action.
     */
    public function test_clarification_retry_is_revision_safe(): void {
        [$activity, $page] = $this->fixture(['maxfollowups' => 0]);
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator($this->question($page)));
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->once())->method('generate')->willThrowException(
            new \moodle_exception('aicreditexhausted', 'mod_aicoach')
        );
        try {
            sessions::act($activity->cmid, $id, 0, 'answer', 'Un exemple de situation ?', $ai);
            $this->fail('The provider error must remain retryable.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('aicreditexhausted', $exception->errorcode);
        }
        $view = sessions::view($activity->cmid, $id);
        $revision = $view['revision'];
        $this->assertSame('retry', $view['turn']['status']);
        $view = $this->progression_action(
            $activity,
            $id,
            'retry',
            $this->generator($this->clarification('Quel rôle joue le cron ?'))
        );
        $this->assertCount(1, $view['turn']['dialogue']);
        $this->assertEquals(0, $view['turn']['relances']);
        try {
            sessions::act($activity->cmid, $id, $revision, 'retry', '', $this->generator());
            $this->fail('A stale retry must not invoke AI.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('stalesession', $exception->errorcode);
        }
        $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        $this->assertSame('independent', $view['summary'][0]['outcome']);
    }

    /**
     * Only a neutral, grounded clarification may repeat the pending question.
     */
    public function test_clarification_contract_and_question_repeat(): void {
        [$activity, $page] = $this->fixture();
        $snapshot = learner_access::snapshot($activity->cmid);
        $question = \mod_aicoach\local\question_preview::parse($this->question($page), $snapshot['passages']);
        $dialogue = [['question' => $question['question'], 'answer' => 'Un exemple ?']];
        $valid = json_decode($this->clarification($question['question']), true);
        $result = session_ai::coach($snapshot, $question, $dialogue, $this->generator(json_encode($valid)));
        $this->assertSame('clarify', $result['move']);
        $cases = [
            ['assessment' => 'correct'], ['assessment' => 'partial'], ['assessment' => 'incorrect'],
            ['question' => ''], ['question' => 'Pourquoi ? Comment ?'], ['quote' => 'Un exemple inventé et absent.'],
            ['move' => 'hint', 'assessment' => 'partial'],
        ];
        foreach ($cases as $overrides) {
            try {
                session_ai::coach($snapshot, $question, $dialogue, $this->generator(json_encode($overrides + $valid)));
                $this->fail('Invalid or repeated non-clarification accepted.');
            } catch (\moodle_exception $exception) {
                $this->assertContains($exception->errorcode, ['invalidairesponse', 'invalidaiquote']);
            }
        }
    }

    /**
     * Long neutral exchanges fit the request limit without dropping assessed answers or the latest concrete example.
     */
    public function test_clarification_context_keeps_substantive_answers(): void {
        [$activity, $page] = $this->fixture();
        $snapshot = learner_access::snapshot($activity->cmid);
        $question = \mod_aicoach\local\question_preview::parse($this->question($page), $snapshot['passages']);
        $dialogue = [['question' => 'Quel rôle ?', 'answer' => 'SUBSTANTIVE_ANSWER']];
        for ($i = 0; $i < 40; $i++) {
            $dialogue[] = [
                'question' => 'Quel rôle ?', 'answer' => 'CONTEXT_' . $i . str_repeat('x', 3500),
                'reflection' => $i === 39 ? 'LATEST_EXAMPLE' : 'Previous example.', 'move' => 'clarify',
            ];
        }
        $dialogue[] = ['question' => 'Quel rôle ?', 'answer' => 'PENDING_RESPONSE'];
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->once())->method('generate')->with(
            $this->anything(),
            $this->anything(),
            $this->callback(function (string $prompt): bool {
                $this->assertLessThanOrEqual(60000, strlen($prompt));
                $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                $this->assertSame(2, $data['guidancelevel']);
                $this->assertSame(2, $data['remainingfollowups']);
                $this->assertStringContainsString('SUBSTANTIVE_ANSWER', $prompt);
                $this->assertStringContainsString('LATEST_EXAMPLE', $prompt);
                $this->assertStringContainsString('PENDING_RESPONSE', $prompt);
                $this->assertStringNotContainsString('CONTEXT_0', $prompt);
                return true;
            })
        )->willReturn($this->coaching());
        session_ai::coach($snapshot, $question, $dialogue, $ai);
        $this->assertCount(42, $dialogue);
    }

    /**
     * Leaving after a context request alone produces no assessed answer and no completed participation.
     */
    public function test_stop_after_clarification_is_not_assessed(): void {
        [$activity, $page] = $this->fixture();
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator($this->question($page)));
        $this->progression_action(
            $activity,
            $id,
            'answer',
            $this->generator($this->clarification('Quel rôle joue le cron ?'))
        );
        $view = $this->progression_action($activity, $id, 'finish', $this->generator());
        $this->assertSame('abandoned', $view['status']);
        $this->assertEquals(0, $view['answered']);
        $this->assertSame('notassessed', $view['summary'][0]['outcome']);
    }

    /**
     * Staff markers use applied profiles, change immediately and are absent from learner presentation data.
     */
    public function test_teaching_markers_are_staff_only_and_live(): void {
        global $DB;
        [$activity, $page, $student] = $this->fixture(['teachingmarkers' => 1, 'maxquestions' => 2]);
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator($this->question($page)));
        $view = sessions::view($activity->cmid, $id);
        $this->assertArrayNotHasKey('teaching', $view['turn']);
        $this->getDataGenerator()->enrol_user($student->id, $activity->course, 'editingteacher');
        $this->setUser($student);
        $view = sessions::view($activity->cmid, $id);
        $this->assertSame(13, $view['turn']['teaching']['languagelevel']);
        $DB->set_field('aicoach', 'languagelevel', 14, ['id' => $activity->id]);
        $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching('hint', 'Quel lien ?')));
        $this->assertSame(13, $view['turn']['teaching']['languagelevel']);
        $this->assertSame(14, $view['turn']['dialogue'][0]['languagelevel']);
        $messages = \mod_aicoach\local\conversation::messages($view['turns'], 2);
        $this->assertStringContainsString(\mod_aicoach\local\language_style::label(13), $messages[1]['teachingmarker']);
        $this->assertStringContainsString(\mod_aicoach\local\language_style::label(14), end($messages)['teachingmarker']);
        $DB->set_field('aicoach', 'teachingmarkers', 0, ['id' => $activity->id]);
        $view = sessions::view($activity->cmid, $id);
        $this->assertArrayNotHasKey('teaching', $view['turn']);
        $this->assertArrayNotHasKey('languagelevel', $view['turn']['dialogue'][0]);
        $html = \mod_aicoach\local\conversation::render($view, $activity->cmid);
        $this->assertStringNotContainsString('aicoach-teaching-marker', $html);
    }

    /**
     * Markers follow actual policies, preserve planned changes on provider failure and stop at the final question.
     */
    public function test_teaching_transition_matches_committed_progression(): void {
        foreach ([['constant', 2, 'hint', 2], ['progressive', 1, 'advance', 3], ['adaptive', 2, 'hint', 1]] as $case) {
            [$mode, $initial, $move, $next] = $case;
            [$activity, $page, $student] = $this->fixture([
                'teachingmarkers' => 1, 'maxquestions' => 2, 'maxfollowups' => 0,
                'progression' => $mode, 'difficulty' => $initial,
            ]);
            $this->getDataGenerator()->enrol_user($student->id, $activity->course, 'editingteacher');
            $this->setUser($student);
            $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, $initial));
            $view = $this->progression_action(
                $activity,
                $id,
                'answer',
                $this->generator($this->coaching($move, $move === 'hint' ? 'Quel lien ?' : ''))
            );
            $transition = $view['turn']['teaching']['transition'];
            $this->assertSame(['mode' => $mode, 'current' => $initial, 'state' => 'planned', 'next' => $next], $transition);
            $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
            $ai->expects($this->once())->method('generate')->willThrowException(
                new \moodle_exception('aicreditexhausted', 'mod_aicoach')
            );
            try {
                $this->progression_action($activity, $id, 'next', $ai);
                $this->fail('Generation must fail before applying the next level.');
            } catch (\moodle_exception $exception) {
                $this->assertSame('aicreditexhausted', $exception->errorcode);
            }
            $view = sessions::view($activity->cmid, $id);
            $this->assertSame($transition, $view['turn']['teaching']['transition']);
            $view = $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 2, $next));
            $this->assertSame('applied', $view['turns'][0]['teaching']['transition']['state']);
            $this->assertSame($next, $view['turns'][0]['teaching']['transition']['next']);
            $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
            $this->assertSame('end', $view['summary'][1]['teaching']['transition']['state']);
            $this->assertArrayNotHasKey('next', $view['summary'][1]['teaching']['transition']);
        }
    }

    /**
     * Adaptive promotion appears after two independent successes, including neutral context clarification.
     */
    public function test_teaching_adaptive_promotion_after_neutral_clarification(): void {
        [$activity, $page, $student] = $this->fixture([
            'teachingmarkers' => 1, 'maxquestions' => 3, 'progression' => 'adaptive', 'difficulty' => 2,
        ]);
        $this->getDataGenerator()->enrol_user($student->id, $activity->course, 'editingteacher');
        $this->setUser($student);
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->question_at_level($page, 1, 2));
        $view = $this->progression_action(
            $activity,
            $id,
            'answer',
            $this->generator($this->clarification('Question initiale 1 ?'))
        );
        $this->assertSame('pending', $view['turn']['teaching']['transition']['state']);
        $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 2, 2));
        $view = $this->progression_action($activity, $id, 'answer', $this->generator($this->coaching()));
        $this->assertSame(3, $view['turn']['teaching']['transition']['next']);
        $view = $this->progression_action($activity, $id, 'next', $this->question_at_level($page, 3, 3));
        $this->assertSame(3, $view['turn']['teaching']['difficulty']);
        $this->assertSame('applied', $view['turns'][1]['teaching']['transition']['state']);
    }

    /**
     * The new setting upgrades idempotently and defaults to hidden on existing activities.
     */
    public function test_teaching_markers_upgrade_defaults_off(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        [$activity] = $this->fixture();
        $DB->get_manager()->drop_field(new \xmldb_table('aicoach'), new \xmldb_field('teachingmarkers'));
        set_config('version', 2026111801, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111801));
        upgrade_finished();
        $this->assertEquals(0, $DB->get_field('aicoach', 'teachingmarkers', ['id' => $activity->id]));
        $DB->set_field('aicoach', 'teachingmarkers', 1, ['id' => $activity->id]);
        set_config('version', 2026111801, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111801));
        upgrade_finished();
        $this->assertEquals(1, $DB->get_field('aicoach', 'teachingmarkers', ['id' => $activity->id]));
    }

    /**
     * Build a neutral, grounded clarification of the pending scenario.
     *
     * @param string $question Pending question, allowed to repeat only for clarification.
     * @return string Provider JSON.
     */
    private function clarification(string $question): string {
        return json_encode([
            'move' => 'clarify', 'assessment' => 'notassessed', 'reflection' => 'Imaginez une tâche exécutée chaque nuit.',
            'question' => $question, 'quote' => self::SOURCE,
        ]);
    }

    /**
     * Naming the requested tool can complete the question without an unsolicited justification or assistance penalty.
     */
    public function test_correct_short_answer_has_no_hidden_criteria(): void {
        global $DB;
        [$activity, $page] = $this->fixture(['maxquestions' => 2, 'historymode' => 'full']);
        $source = 'A Page presents short content on a single page, including on mobile devices.';
        $DB->set_field('page', 'content', '<p>' . $source . '</p>', ['id' => $page->id]);
        $question = json_decode($this->question($page, 'Quel outil choisiriez-vous pour un court texte sur téléphone ?'), true);
        $question['answer'] = 'Page. It keeps a short text on one page and can be read on a phone.';
        $question['quote'] = $source;
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator(json_encode($question)));
        $answer = json_decode($this->coaching(), true);
        $answer['reflection'] = 'La page convient à ce contenu court.';
        $answer['quote'] = $source;
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->once())->method('generate')->with(
            $this->anything(),
            $this->anything(),
            $this->callback(function (string $prompt): bool {
                $this->assertStringContainsString('Évalue uniquement ce que la question initiale demande explicitement.', $prompt);
                $this->assertStringContainsString('pas une liste de critères cachés', $prompt);
                $this->assertStringContainsString('un mot juste isolé ne suffit pas', $prompt);
                $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                $this->assertSame('page', $data['dialogue'][0]['answer']);
                return true;
            })
        )->willReturn(json_encode($answer));
        sessions::act($activity->cmid, $id, 0, 'answer', 'page', $ai);
        $view = sessions::view($activity->cmid, $id);
        $this->assertSame('closed', $view['turn']['status']);
        $this->assertSame('independent', $view['turn']['outcome']);
        $this->assertEquals(1, $view['answered']);
        $this->assertEquals(0, $view['turn']['relances']);
        $messages = \mod_aicoach\local\conversation::messages($view['turns'], 2);
        $this->assertSame(1, substr_count(implode(' ', array_column($messages, 'text')), '?'));
        $this->assertSame(0, $DB->get_field('aicoach_turns', 'assisted', ['attemptid' => $id]) + 0);
    }

    /**
     * Create a real enrolled student with one teacher-selected Page.
     *
     * @param array $settings Activity overrides.
     * @param bool $accept Whether the learner accepted the native policy.
     * @return array Activity, Page and student.
     */
    private function fixture(array $settings = [], bool $accept = true): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        set_config('enablecompletion', 1);
        $course = $generator->create_course(['enablecompletion' => !empty($settings['completion'])]);
        $activity = $generator->create_module('aicoach', $settings + [
            'course' => $course->id, 'maxquestions' => 1, 'maxattempts' => 1,
        ]);
        $page = $generator->create_module('page', [
            'course' => $course->id, 'content' => '<p>' . self::SOURCE . '</p>', 'contentformat' => FORMAT_HTML,
        ]);
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], 'Comprendre le cron');
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        if ($accept) {
            \core_ai\manager::user_policy_accepted($student->id, \context_module::instance($activity->cmid)->id);
        }
        return [$activity, $page, $student];
    }

    /**
     * New questions rotate between documents, while coaching uses the exact bounded question excerpt.
     */
    public function test_large_corpus_session_and_document_rotation(): void {
        global $DB;
        [$activity, $page, $student] = $this->fixture(['maxquestions' => 2]);
        $DB->set_field('page', 'content', str_repeat(self::SOURCE . ' ', 1800), ['id' => $page->id]);
        $this->setAdminUser();
        $other = $this->getDataGenerator()->create_module('page', [
            'course' => $activity->course, 'content' => 'Une notification informe les participants.',
            'contentformat' => FORMAT_HTML,
        ]);
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid, $other->cmid], 'Comprendre le cron');
        $this->setUser($student);
        $targets = [];
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->exactly(3))->method('generate')->willReturnCallback(function ($ctx, $uid, $prompt) use (&$targets) {
            $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
            $this->assertLessThanOrEqual(60000, strlen($prompt));
            if (isset($data['source'])) {
                $this->assertLessThanOrEqual(4000, strlen($data['source']));
                $this->assertStringContainsString(self::SOURCE, $data['source']);
                return $this->coaching();
            }
            $payload = json_encode($data['sources'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->assertLessThanOrEqual(16000, strlen($payload));
            $targets[] = $data['targetsourceid'];
            return json_encode([
                'question' => 'Question initiale ' . count($targets) . ' ?', 'answer' => 'Une explication privée.',
                'sourceid' => $data['targetsourceid'],
                'quote' => \core_text::substr($data['sources'][$data['targetsourceid']]['text'], 0, 120),
            ]);
        });
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        $this->progression_action($activity, $id, 'answer', $ai);
        $view = $this->progression_action($activity, $id, 'next', $ai);
        $this->assertEquals(2, $view['turn']['position']);
        $this->assertStringStartsWith('cm' . $page->cmid . 'c1s', $targets[0]);
        $this->assertSame('cm' . $other->cmid, $targets[1]);
        $turns = $DB->get_records('aicoach_turns', ['attemptid' => $id], 'position');
        $stored = array_map(static fn($turn) => json_decode($turn->questiondata, true)['sourceid'], array_values($turns));
        $this->assertSame($targets, $stored);
    }

    /**
     * A valid quote cannot refer to an unsent source or override the server's primary source.
     */
    public function test_question_rejects_unsent_and_wrong_primary_sources(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $DB->set_field('page', 'content', str_repeat(self::SOURCE . ' ', 1800), ['id' => $page->id]);
        $snapshot = \mod_aicoach\local\learner_access::snapshot($activity->cmid);
        foreach (['unsent', 'wrongtarget'] as $mode) {
            $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
            $ai->expects($this->once())->method('generate')->willReturnCallback(function ($ctx, $uid, $prompt) use ($mode, $page) {
                $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                $ids = array_values(array_diff(array_keys($data['sources']), [$data['targetsourceid']]));
                $this->assertNotEmpty($ids);
                return json_encode([
                    'question' => 'Quel rôle joue le cron ?', 'answer' => 'Il exécute les tâches planifiées.',
                    'sourceid' => $mode === 'unsent' ? 'cm' . $page->cmid : $ids[0], 'quote' => self::SOURCE,
                ]);
            });
            try {
                \mod_aicoach\local\session_ai::question($snapshot, 1, [], $ai);
                $this->fail('Unselected primary source accepted.');
            } catch (\moodle_exception $exception) {
                $this->assertSame('invalidaisource', $exception->errorcode);
            }
        }
    }

    /**
     * Legacy unsplit references resume with the same fingerprint after a site context-budget change.
     */
    public function test_legacy_source_reference_survives_context_change(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $text = trim(str_repeat(self::SOURCE . ' ', 200));
        $DB->set_field('page', 'content', $text, ['id' => $page->id]);
        $snapshot = \mod_aicoach\local\learner_access::snapshot($activity->cmid);
        $selection = \mod_aicoach\local\source_context::select($snapshot['passages'], $snapshot['objectives']);
        $response = json_decode($this->question($page), true);
        $response['sourceid'] = $selection['targetid'];
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator(json_encode($response)));
        $turn = $DB->get_record('aicoach_turns', ['attemptid' => $id], '*', MUST_EXIST);
        $legacy = json_decode($turn->questiondata, true);
        $legacy['sourceid'] = 'cm' . $page->cmid;
        $turn->questiondata = json_encode($legacy);
        $DB->update_record('aicoach_turns', $turn);
        set_config('questioncontextbytes', 32000, 'mod_aicoach');
        $current = \mod_aicoach\local\learner_access::snapshot($activity->cmid);
        $this->assertSame($snapshot['fingerprint'], $current['fingerprint']);
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->once())->method('generate')->willReturnCallback(function ($context, $userid, $prompt) use ($text) {
            $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
            $this->assertSame($text, $data['source']);
            return $this->coaching();
        });
        $view = $this->progression_action($activity, $id, 'answer', $ai);
        $this->assertSame('completed', $view['status']);
        $this->assertSame('independent', $view['summary'][0]['outcome']);
    }

    /**
     * Construct a grounded initial question with an explicitly private answer.
     *
     * @param \stdClass $page Selected source.
     * @param string $question Initial question text.
     * @return string Provider JSON.
     */
    private function question(\stdClass $page, string $question = 'Quel rôle joue le cron ?'): string {
        return json_encode([
            'question' => $question, 'answer' => 'CORRIGE_PRIVE_NE_PAS_AFFICHER',
            'sourceid' => 'cm' . $page->cmid, 'quote' => self::SOURCE,
        ]);
    }

    /**
     * Construct one grounded coaching decision.
     *
     * @param string $move Coaching move.
     * @param string $question Single follow-up or empty when advancing.
     * @return string Provider JSON.
     */
    private function coaching(string $move = 'advance', string $question = ''): string {
        return json_encode([
            'move' => $move, 'assessment' => $move === 'advance' ? 'correct' : 'partial',
            'reflection' => 'Votre raisonnement prend en compte la planification.',
            'question' => $question, 'quote' => self::SOURCE,
        ]);
    }

    /**
     * Expect exactly the explicit user-triggered native requests and return synthetic responses.
     *
     * @param string ...$responses Ordered provider responses.
     * @return \mod_aicoach\local\ai\text_generator Mocked generator.
     */
    private function generator(string ...$responses): \mod_aicoach\local\ai\text_generator {
        $mock = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $mock->expects($this->exactly(count($responses)))->method('generate')->willReturnOnConsecutiveCalls(...$responses);
        return $mock;
    }

    /**
     * Successful unaided reasoning closes the attempt without exposing its private answer.
     */
    public function test_independent_session_and_summary(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $ai = $this->generator($this->question($page), $this->coaching());
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        $view = sessions::view($activity->cmid, $id);
        $this->assertStringNotContainsString('CORRIGE_PRIVE', json_encode($view));
        $this->assertStringNotContainsString(self::SOURCE, json_encode($view, JSON_UNESCAPED_UNICODE));
        sessions::act($activity->cmid, $id, $view['revision'], 'answer', 'MA_REPONSE_PERSONNELLE', $ai);
        $view = sessions::view($activity->cmid, $id);
        $this->assertSame('completed', $view['status']);
        $this->assertSame('independent', $view['summary'][0]['outcome']);
        $this->assertStringNotContainsString('MA_REPONSE_PERSONNELLE', json_encode($view));
        $this->assertFalse($DB->record_exists('aicoach_turns', ['attemptid' => $id]));
    }

    /**
     * One narrower question follows each analysed answer; assistance stays visible in the outcome.
     */
    public function test_socratic_guidance_before_success(): void {
        [$activity, $page] = $this->fixture();
        $ai = $this->generator(
            $this->question($page),
            $this->coaching('hint', 'Que signifie une tâche planifiée ?'),
            $this->coaching()
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Je ne sais pas.', $ai);
        $view = sessions::view($activity->cmid, $id);
        $this->assertSame('active', $view['status']);
        $this->assertSame('awaiting', $view['turn']['status']);
        $this->assertSame('Que signifie une tâche planifiée ?', $view['turn']['prompt']);
        $this->assertEquals(1, $view['turn']['relances']);
        $this->assertCount(1, $view['turn']['dialogue']);
        sessions::act($activity->cmid, $id, $view['revision'], 'answer', 'Le cron exécute ces tâches automatiquement.', $ai);
        $this->assertSame('assisted', sessions::view($activity->cmid, $id)['summary'][0]['outcome']);
    }

    /**
     * Four unsuccessful answers unlock the prepared explanation, but never imply demonstrated mastery.
     */
    public function test_three_followups_limit(): void {
        [$activity, $page] = $this->fixture();
        $ai = $this->generator(
            $this->question($page),
            $this->coaching('rephrase', 'Comment comprenez-vous le mot tâche ?'),
            $this->coaching('deepen', 'Quel lien faites-vous avec la planification ?'),
            $this->coaching('hint', 'Qui déclenche le travail prévu ?'),
            $this->coaching('rephrase', 'Quel est votre raisonnement complet ?')
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        for ($i = 0; $i < 4; $i++) {
            $view = sessions::view($activity->cmid, $id);
            $this->assertStringNotContainsString('CORRIGE_PRIVE', json_encode($view));
            sessions::act($activity->cmid, $id, $view['revision'], 'answer', 'Je ne sais pas encore.', $ai);
        }
        $view = sessions::view($activity->cmid, $id);
        $this->assertSame('completed', $view['status']);
        $this->assertSame('review', $view['summary'][0]['outcome']);
        $this->assertSame('CORRIGE_PRIVE_NE_PAS_AFFICHER', $view['summary'][0]['explanation']);
        $this->assertStringNotContainsString(self::SOURCE, json_encode($view, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Replayed start keys and another start while active never invoke the provider twice.
     */
    public function test_idempotent_start_and_resume(): void {
        [$activity, $page] = $this->fixture();
        $ai = $this->generator($this->question($page));
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        $this->assertSame($id, sessions::start($activity->cmid, str_repeat('a', 64), $ai));
        $this->assertSame($id, sessions::start($activity->cmid, str_repeat('b', 64), $ai));
        $this->assertCount(1, sessions::listing($activity->cmid));
    }

    /**
     * Explicit replacement closes the owned attempt once and replay never generates another question.
     */
    public function test_restart_is_atomic_and_idempotent(): void {
        global $DB;
        [$activity, $page] = $this->fixture(['maxattempts' => 2]);
        $ai = $this->generator($this->question($page), $this->question($page, 'Que déclenche le cron ?'));
        $first = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        $second = sessions::start($activity->cmid, str_repeat('b', 64), $ai, $first, 0);
        $this->assertNotSame($first, $second);
        $this->assertSame($second, sessions::start($activity->cmid, str_repeat('b', 64), $ai, $first, 0));
        $this->assertSame('abandoned', sessions::listing($activity->cmid)[$first]->status);
        $this->assertSame('active', sessions::view($activity->cmid, $second)['status']);
        $this->assertCount(2, sessions::listing($activity->cmid));
        $this->assertFalse($DB->record_exists('aicoach_turns', ['attemptid' => $first]));
    }

    /**
     * A failed first question leaves the original attempt and entitlement untouched.
     */
    public function test_restart_failure_preserves_current_attempt(): void {
        [$activity, $page] = $this->fixture(['maxattempts' => 0]);
        $ai = $this->generator($this->question($page), '{}', '{}', '{}');
        $first = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        try {
            sessions::start($activity->cmid, str_repeat('b', 64), $ai, $first, 0);
            $this->fail('Failed replacement accepted.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('generationunavailable', $exception->errorcode);
        }
        $this->assertSame('active', sessions::view($activity->cmid, $first)['status']);
        $this->assertEquals(0, sessions::view($activity->cmid, $first)['revision']);
        $this->assertCount(1, sessions::listing($activity->cmid));
    }

    /**
     * Replacing an active attempt cannot bypass the configured total or spend AI credit at the limit.
     */
    public function test_restart_limit_checked_before_ai(): void {
        [$activity, $page] = $this->fixture();
        $ai = $this->generator($this->question($page));
        $first = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        try {
            sessions::start($activity->cmid, str_repeat('b', 64), $ai, $first, 0);
            $this->fail('Attempt limit bypassed.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('attemptlimit', $exception->errorcode);
        }
        $this->assertSame('active', sessions::view($activity->cmid, $first)['status']);
        $this->assertCount(1, sessions::listing($activity->cmid));
    }

    /**
     * Old tabs and forged replacement IDs cannot close a different or subsequently edited attempt.
     */
    public function test_restart_rejects_wrong_attempt_and_stale_revision(): void {
        [$activity, $page] = $this->fixture(['maxattempts' => 0]);
        $ai = $this->generator($this->question($page));
        $first = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        foreach ([[$first + 1, 0], [$first, 1]] as [$id, $revision]) {
            try {
                sessions::start($activity->cmid, str_repeat('b', 64), $ai, $id, $revision);
                $this->fail('Stale replacement accepted.');
            } catch (\moodle_exception $exception) {
                $this->assertSame('stalesession', $exception->errorcode);
            }
        }
        $this->assertSame('active', sessions::view($activity->cmid, $first)['status']);
        $this->assertCount(1, sessions::listing($activity->cmid));
    }

    /**
     * A double submission of the old answer form cannot trigger a second paid analysis.
     */
    public function test_stale_answer_is_not_reprocessed(): void {
        [$activity, $page] = $this->fixture();
        $ai = $this->generator($this->question($page), $this->coaching('deepen', 'Comment la planification intervient-elle ?'));
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Une tâche.', $ai);
        $this->expectExceptionMessage(get_string('stalesession', 'mod_aicoach'));
        sessions::act($activity->cmid, $id, 0, 'answer', 'Une tâche.', $ai);
    }

    /**
     * A provider failure before the first question does not consume an attempt.
     */
    public function test_initial_failure_preserves_entitlement(): void {
        [$activity] = $this->fixture();
        $ai = $this->generator('{}', '{}', '{}');
        try {
            sessions::start($activity->cmid, str_repeat('a', 64), $ai);
            $this->fail('Invalid first question accepted.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('generationunavailable', $exception->errorcode);
        }
        $this->assertSame([], sessions::listing($activity->cmid));
    }

    /**
     * Failed feedback keeps the answer and retries only that same analysis.
     */
    public function test_failed_analysis_is_resumable(): void {
        [$activity, $page] = $this->fixture();
        $calls = 0;
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->exactly(3))->method('generate')->willReturnCallback(function () use (&$calls, $page): string {
            return match (++$calls) {
                1 => $this->question($page),
                2 => throw new \moodle_exception('aicreditexhausted', 'mod_aicoach'),
                default => $this->coaching(),
            };
        });
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        try {
            sessions::act($activity->cmid, $id, 0, 'answer', 'Ma réponse conservée.', $ai);
            $this->fail('Invalid analysis accepted.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('aicreditexhausted', $exception->errorcode);
        }
        $view = sessions::view($activity->cmid, $id);
        $this->assertSame('retry', $view['turn']['status']);
        $this->assertSame('Ma réponse conservée.', $view['turn']['dialogue'][0]['answer']);
        sessions::act($activity->cmid, $id, $view['revision'], 'retry', '', $ai);
        $this->assertSame('completed', sessions::view($activity->cmid, $id)['status']);
    }

    /**
     * A rejected analysis is retried automatically on the same stored answer without an extra learner submission.
     */
    public function test_invalid_analysis_quote_is_replaced_without_learner_retry(): void {
        [$activity, $page] = $this->fixture();
        $invalid = json_decode($this->coaching('hint', 'Quel lien faites-vous avec le temps ?'), true);
        $invalid['quote'] = 'Le cron lance automatiquement les tâches prévues.';
        $ai = $this->generator(
            $this->question($page),
            json_encode($invalid),
            $this->coaching('rephrase', 'Comment une tâche planifiée est-elle déclenchée ?')
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Une tâche.', $ai);
        $resumed = sessions::view($activity->cmid, $id);
        $this->assertSame('awaiting', $resumed['turn']['status']);
        $this->assertEquals(1, $resumed['turn']['relances']);
        $this->assertCount(1, $resumed['turn']['dialogue']);
        $this->assertSame('Une tâche.', $resumed['turn']['dialogue'][0]['answer']);
        $this->assertSame('Comment une tâche planifiée est-elle déclenchée ?', $resumed['turn']['prompt']);
        $this->assertCount(1, sessions::listing($activity->cmid));
        $this->assertStringNotContainsString($invalid['quote'], json_encode($resumed, JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString(self::SOURCE, json_encode($resumed, JSON_UNESCAPED_UNICODE));
    }

    /**
     * French coaching can cite English evidence, with whitespace tolerance but no translation or rewriting.
     */
    public function test_coaching_evidence_stays_in_source_language(): void {
        $this->resetAfterTest();
        $source = [
            'text' => "Socrates questioned beliefs.\n\nHe encouraged reasoning. Athens was changing.",
            'title' => 'Socrates', 'url' => '/mod/page/view.php?id=1',
        ];
        $data = json_decode($this->coaching('deepen', 'Quel lien faites-vous avec le raisonnement ?'), true);
        $data['quote'] = 'Socrates questioned beliefs. He encouraged reasoning.';
        $result = session_ai::parse_coaching(json_encode($data), $source);
        $this->assertSame("Socrates questioned beliefs.\n\nHe encouraged reasoning.", $result['quote']);
        $this->assertSame($data['question'], $result['question']);
        $invalidquotes = [
            'Socrate remettait les croyances en question.',
            'Socrates challenged beliefs.',
            'Socrates questioned beliefs. Athens was changing.',
            'Socrates questioned beliefs; He encouraged reasoning.',
        ];
        foreach ($invalidquotes as $quote) {
            $data['quote'] = $quote;
            try {
                session_ai::parse_coaching(json_encode($data), $source);
                $this->fail('Rewritten or non-contiguous evidence accepted.');
            } catch (\moodle_exception $exception) {
                $this->assertSame('invalidaiquote', $exception->errorcode);
            }
        }
    }

    /**
     * Completing a root question does not automatically request another question.
     */
    public function test_explicit_next_question(): void {
        [$activity, $page] = $this->fixture(['maxquestions' => 2]);
        $ai = $this->generator(
            $this->question($page),
            $this->coaching(),
            $this->question($page, 'Pourquoi faut-il planifier les tâches ?'),
            $this->coaching()
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Le cron exécute les tâches.', $ai);
        $view = sessions::view($activity->cmid, $id);
        $this->assertSame('closed', $view['turn']['status']);
        $this->assertEquals(1, $view['answered']);
        sessions::act($activity->cmid, $id, $view['revision'], 'next', '', $ai);
        $view = sessions::view($activity->cmid, $id);
        $this->assertEquals(2, $view['turn']['position']);
        $this->assertCount(2, $view['turns']);
        $this->assertSame('Le cron exécute les tâches.', $view['turns'][0]['dialogue'][0]['answer']);
        $this->assertStringNotContainsString('CORRIGE_PRIVE', json_encode($view));
        sessions::act($activity->cmid, $id, $view['revision'], 'answer', 'Pour les exécuter au moment prévu.', $ai);
        $this->assertCount(2, sessions::view($activity->cmid, $id)['summary']);
    }

    /**
     * Failed or repeated next questions are replaced internally; one learner action advances exactly once.
     */
    public function test_next_question_replacements_advance_once_without_learner_retry(): void {
        [$activity, $page] = $this->fixture(['maxquestions' => 10]);
        $ai = $this->generator(
            $this->question($page),
            $this->coaching(),
            '{}',
            $this->question($page),
            $this->question($page, 'Pourquoi faut-il planifier les tâches ?')
        );
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Le cron exécute les tâches.', $ai);
        $before = sessions::view($activity->cmid, $id);
        sessions::act($activity->cmid, $id, $before['revision'], 'next', '', $ai);
        $resumed = sessions::view($activity->cmid, $id);
        $this->assertEquals(2, $resumed['turn']['position']);
        $this->assertEquals(10, $resumed['questioncount']);
        $this->assertEquals(1, $resumed['answered']);
        $this->assertSame('awaiting', $resumed['turn']['status']);
        $this->assertCount(2, $resumed['turns']);
        $this->assertSame('Pourquoi faut-il planifier les tâches ?', $resumed['turn']['prompt']);
        $this->assertSame('Le cron exécute les tâches.', $resumed['turns'][0]['dialogue'][0]['answer']);
        $this->assertSame($resumed, sessions::view($activity->cmid, $id));
    }

    /**
     * Attempts already started, including stopped attempts, count toward the configured limit.
     */
    public function test_limit_after_stopping(): void {
        [$activity, $page] = $this->fixture();
        $ai = $this->generator($this->question($page));
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'finish');
        $this->expectExceptionMessage(get_string('attemptlimit', 'mod_aicoach'));
        sessions::start($activity->cmid, str_repeat('b', 64), $ai);
    }

    /**
     * No-history mode removes stored dialogue and summary but allows a short-lived final display.
     */
    public function test_no_history_mode(): void {
        global $DB;
        [$activity, $page] = $this->fixture(['historymode' => 'none']);
        $ai = $this->generator($this->question($page), $this->coaching());
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Une réponse.', $ai);
        $this->assertNull($DB->get_field('aicoach_attempts', 'summary', ['id' => $id]));
        $this->assertFalse($DB->record_exists('aicoach_turns', ['attemptid' => $id]));
        $this->assertCount(1, sessions::view($activity->cmid, $id)['summary']);
        $this->assertSame([], sessions::view($activity->cmid, $id)['turns']);
    }

    /**
     * The purge removes expired full dialogue without allowing an extra attempt.
     */
    public function test_full_history_and_purge(): void {
        global $DB;
        [$activity, $page] = $this->fixture(['historymode' => 'full', 'retentiondays' => 1]);
        $ai = $this->generator($this->question($page), $this->coaching());
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Réponse à purger.', $ai);
        $this->assertTrue($DB->record_exists('aicoach_turns', ['attemptid' => $id]));
        $this->assertCount(1, sessions::view($activity->cmid, $id)['turns']);
        $DB->set_field('aicoach_attempts', 'timemodified', time() - 2 * DAYSECS, ['id' => $id]);
        (new \mod_aicoach\task\purge_history())->execute();
        $this->assertFalse($DB->record_exists('aicoach_turns', ['attemptid' => $id]));
        $this->assertNull($DB->get_field('aicoach_attempts', 'summary', ['id' => $id]));
        $this->assertCount(1, sessions::listing($activity->cmid));
    }

    /**
     * A changed source blocks analysis before a provider call but still permits safely stopping.
     */
    public function test_source_change_blocks_analysis(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $ai = $this->generator($this->question($page));
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        $DB->set_field('page', 'content', '<p>Texte modifié.</p>', ['id' => $page->id]);
        try {
            sessions::act($activity->cmid, $id, 0, 'answer', 'Une réponse.', $ai);
            $this->fail('Changed sources accepted.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('sessionchanged', $exception->errorcode);
        }
        sessions::act($activity->cmid, $id, 0, 'finish');
        $this->assertSame('abandoned', $DB->get_field('aicoach_attempts', 'status', ['id' => $id]));
    }

    /**
     * A second enrolled learner cannot read another learner's attempt.
     */
    public function test_owner_isolation(): void {
        [$activity, $page] = $this->fixture();
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator($this->question($page)));
        $other = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($other->id, $activity->course, 'student');
        $this->setUser($other);
        $this->assertSame([], sessions::listing($activity->cmid));
        $this->expectException(\dml_missing_record_exception::class);
        sessions::view($activity->cmid, $id);
    }

    /**
     * Learners cannot use a source whose view capability has been revoked.
     */
    public function test_learner_source_permissions(): void {
        global $DB;
        [$activity, $page, $student] = $this->fixture();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability('mod/page:view', CAP_PROHIBIT, $roleid, \context_module::instance($page->cmid)->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($student);
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->never())->method('generate');
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        sessions::start($activity->cmid, str_repeat('a', 64), $ai);
    }

    /**
     * Native AI policy acceptance is required before the first billable request.
     */
    public function test_policy_required(): void {
        [$activity] = $this->fixture([], false);
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->never())->method('generate');
        $this->expectExceptionMessage(get_string('aipolicyrequired', 'mod_aicoach'));
        sessions::start($activity->cmid, str_repeat('a', 64), $ai);
    }

    /**
     * Structural checks reject multiple questions, contradictory advances and ungrounded evidence.
     */
    public function test_invalid_coaching_contracts(): void {
        $this->resetAfterTest();
        $source = ['title' => 'Source', 'text' => self::SOURCE, 'url' => '/mod/page/view.php?id=1'];
        $cases = [
            ['move' => 'hint', 'assessment' => 'partial', 'question' => 'Pourquoi ? Comment ?'],
            ['move' => 'advance', 'assessment' => 'partial', 'question' => 'Pourquoi ?'],
            ['move' => 'hint', 'assessment' => 'correct', 'question' => 'Pourquoi ?'],
            ['reflection' => 'Une autre question ?'],
            ['quote' => 'Citation inventée et absente de la source.'],
        ];
        foreach ($cases as $overrides) {
            $data = $overrides + json_decode($this->coaching(), true);
            try {
                session_ai::parse_coaching(json_encode($data), $source);
                $this->fail('Invalid coaching contract accepted.');
            } catch (\moodle_exception $exception) {
                $this->assertContains($exception->errorcode, ['invalidairesponse', 'invalidaiquote']);
            }
        }
    }

    /**
     * The model can select any appropriate non-final move; no fixed funnel sequence is imposed.
     */
    public function test_each_socratic_move(): void {
        $this->resetAfterTest();
        $source = ['title' => 'Source', 'text' => self::SOURCE, 'url' => '/mod/page/view.php?id=1'];
        foreach (['deepen', 'rephrase', 'hint'] as $move) {
            $result = session_ai::parse_coaching($this->coaching($move, 'Quel lien faites-vous ?'), $source);
            $this->assertSame($move, $result['move']);
            $this->assertSame(1, substr_count($result['question'], '?'));
        }
    }

    /**
     * Zero follow-ups analyses the initial response and closes without asking another question.
     */
    public function test_zero_followups(): void {
        [$activity, $page] = $this->fixture(['maxfollowups' => 0]);
        $ai = $this->generator($this->question($page), $this->coaching('hint', 'Une relance ignorée ?'));
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        sessions::act($activity->cmid, $id, 0, 'answer', 'Je ne sais pas.', $ai);
        $view = sessions::view($activity->cmid, $id);
        $this->assertSame('completed', $view['status']);
        $this->assertSame('review', $view['summary'][0]['outcome']);
    }

    /**
     * The configured ceiling permits ten distinct follow-ups instead of stopping at the old limit.
     */
    public function test_ten_followups(): void {
        [$activity, $page] = $this->fixture(['maxfollowups' => 10]);
        $responses = [$this->question($page)];
        for ($i = 0; $i < 11; $i++) {
            $responses[] = $this->coaching('deepen', 'Quel est le lien ' . $i . ' ?');
        }
        $ai = $this->generator(...$responses);
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $ai);
        for ($i = 0; $i < 11; $i++) {
            $view = sessions::view($activity->cmid, $id);
            $this->assertSame('active', $view['status']);
            $this->assertEquals($i, $view['turn']['relances']);
            sessions::act($activity->cmid, $id, $view['revision'], 'answer', 'Réponse partielle.', $ai);
        }
        $this->assertSame('completed', sessions::view($activity->cmid, $id)['status']);
    }

    /**
     * Changing the teacher's limit cannot silently alter an existing attempt's agreed behaviour.
     */
    public function test_changed_followup_limit_blocks_attempt(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator($this->question($page)));
        $DB->set_field('aicoach', 'maxfollowups', 5, ['id' => $activity->id]);
        $this->expectExceptionMessage(get_string('sessionchanged', 'mod_aicoach'));
        sessions::view($activity->cmid, $id);
    }

    /**
     * Upgrading an active 0.3.0 attempt keeps its source fingerprint and three-follow-up behaviour.
     */
    public function test_upgrade_keeps_active_conversation(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        [$activity, $page] = $this->fixture();
        $id = sessions::start($activity->cmid, str_repeat('a', 64), $this->generator($this->question($page)));
        foreach (['aicoach', 'aicoach_attempts'] as $name) {
            $DB->get_manager()->drop_field(new \xmldb_table($name), new \xmldb_field('maxfollowups'));
        }
        set_config('version', 2026111605, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111605));
        // Simulate the end of the administration upgrade before accessing course module caches.
        upgrade_finished();
        $this->assertEquals(3, $DB->get_field('aicoach_attempts', 'maxfollowups', ['id' => $id]));
        $this->assertSame('active', sessions::view($activity->cmid, $id)['status']);
        $this->assertCount(1, sessions::view($activity->cmid, $id)['turns']);
    }
}
