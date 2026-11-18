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

use mod_aicoach\local\conversation;

#[\PHPUnit\Framework\Attributes\CoversClass(conversation::class)]
/**
 * Conversation ordering, duplicate regression, escaped output and usable forms.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\conversation
 */
final class conversation_test extends \advanced_testcase {
    /**
     * Learners get stage-specific validation messages without administrative reports or private diagnostics.
     */
    public function test_validation_errors_are_explained_for_learners(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        foreach (['fr', 'en'] as $language) {
            force_current_language($language);
            foreach (['invalidaiquote', 'invalidaiquoteshort', 'invalidaisource', 'invalidairesponse'] as $code) {
                $exception = new \moodle_exception($code, 'mod_aicoach');
                $exception->debuginfo = 'PRIVATE_SOURCE_AND_PROVIDER_DATA';
                $original = $exception->getMessage();
                foreach ([false, true] as $pending) {
                    $key = $pending ? 'chatinvalidanalysis' : 'chatinvalidquestion';
                    $key .= $code === 'invalidairesponse' ? '' : 'quote';
                    $message = conversation::error_message($exception, $pending ? 'analysis' : 'question');
                    $this->assertSame(
                        get_string($key, 'mod_aicoach') . ' ' . get_string('chatvalidationlearnerhelp', 'mod_aicoach'),
                        $message
                    );
                    $this->assertStringNotContainsString('PRIVATE_SOURCE', $message);
                    $this->assertStringNotContainsString('rapport', $message);
                    $this->assertStringNotContainsString('report', $message);
                }
                $this->assertSame($original, $exception->getMessage());
                $this->assertSame('PRIVATE_SOURCE_AND_PROVIDER_DATA', $exception->debuginfo);
            }
            $empty = new \moodle_exception('ainogroundedquestion', 'mod_aicoach');
            $emptyexpected = get_string('chatnogroundedquestion', 'mod_aicoach') . ' '
                . get_string('chatvalidationlearnerhelp', 'mod_aicoach');
            $this->assertSame($emptyexpected, conversation::error_message($empty, 'question'));
            $this->assertSame(
                get_string('chatnextfailed', 'mod_aicoach', $emptyexpected),
                conversation::error_message($empty, 'next')
            );
            foreach (['invalidlearneranswer', 'stalesession', 'sourceunavailable', 'aicreditexhausted'] as $code) {
                $exception = new \moodle_exception($code, 'mod_aicoach');
                $this->assertSame($exception->getMessage(), conversation::error_message($exception, 'analysis'));
            }
            $exception = new \moodle_exception('nopermissions', 'error', '', 'view');
            $this->assertSame($exception->getMessage(), conversation::error_message($exception, 'question'));
        }
    }

    /**
     * Administrators receive report guidance; course teachers and students never receive private diagnostic details.
     */
    public function test_validation_guidance_follows_site_permission(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $users = [[get_admin(), true], [$teacher, false], [$student, false]];
        $codes = ['invalidaiquote', 'invalidaiquoteshort', 'invalidaisource', 'invalidairesponse', 'ainogroundedquestion'];
        foreach ($users as [$user, $admin]) {
            $this->setUser($user);
            foreach ($codes as $code) {
                $exception = new \moodle_exception($code, 'mod_aicoach');
                $exception->debuginfo = 'PRIVATE_SOURCE_AND_PROVIDER_DATA';
                foreach (['question', 'analysis', 'next'] as $stage) {
                    $message = conversation::error_message($exception, $stage);
                    $expected = $admin ? 'chatvalidationadminhelp' : 'chatvalidationlearnerhelp';
                    $excluded = $admin ? 'chatvalidationlearnerhelp' : 'chatvalidationadminhelp';
                    $this->assertStringContainsString(get_string($expected, 'mod_aicoach'), $message);
                    $this->assertStringNotContainsString(get_string($excluded, 'mod_aicoach'), $message);
                    $this->assertStringNotContainsString('PRIVATE_SOURCE', $message);
                    if ($stage === 'next') {
                        $this->assertSame(
                            get_string('chatnextfailed', 'mod_aicoach', conversation::error_message($exception, 'question')),
                            $message
                        );
                    }
                }
            }
        }
    }

    /**
     * New attempts disappear at the total limit, while resume remains available; zero is unlimited.
     */
    public function test_attempt_buttons_respect_limit_and_preserve_resume(): void {
        [, $cmid] = $this->fixture();
        $attempts = [12 => (object) ['id' => 12, 'revision' => 4, 'status' => 'active']];
        foreach ([0 => true, 1 => false, 2 => true] as $limit => $allowed) {
            $html = conversation::attempt_actions((object) ['maxattempts' => $limit], $attempts, $cmid);
            $dom = new \DOMDocument();
            $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
            $xpath = new \DOMXPath($dom);
            $this->assertSame(1, $xpath->query('//a[contains(@href, "attempt=12")]')->length);
            $this->assertSame((int) $allowed, $xpath->query('//button[@type="submit"]')->length);
            $this->assertSame((int) $allowed, $xpath->query('//input[@name="action" and @value="restart"]')->length);
            $this->assertSame((int) $allowed, $xpath->query('//input[@name="revision" and @value="4"]')->length);
        }
        $attempts[12]->status = 'completed';
        $html = conversation::attempt_actions((object) ['maxattempts' => 2], $attempts, $cmid);
        $this->assertStringContainsString('name="action" value="start"', $html);
        $this->assertStringNotContainsString('aicoach-restart-help', $html);
        $attempts[12]->status = 'interrupted';
        $html = conversation::attempt_actions((object) ['maxattempts' => 1], $attempts, $cmid);
        $this->assertStringContainsString('name="action" value="start"', $html);
    }

    /**
     * Build a completed root and a current Socratic exchange from safe presentation data.
     *
     * @return array State and course module ID.
     */
    private function fixture(): array {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $PAGE->set_context(\context_module::instance($activity->cmid));
        $PAGE->set_url('/mod/aicoach/session.php', ['id' => $activity->cmid]);
        $first = [
            'position' => 1, 'status' => 'closed', 'question' => 'Question initiale ?', 'prompt' => 'Question initiale ?',
            'outcome' => 'independent', 'reflection' => 'Premier retour.', 'sourcetitle' => 'Source',
            'sourceurl' => '/mod/page/view.php?id=1',
            'dialogue' => [[
                'question' => 'Question initiale ?', 'answer' => 'Première réponse.', 'reflection' => 'Premier retour.',
            ]],
        ];
        $current = $first;
        $current['position'] = 2;
        $current['status'] = 'awaiting';
        $current['prompt'] = 'Quel lien faites-vous ?';
        $current['reflection'] = 'Le lien de cause à effet reste à préciser.';
        $current['dialogue'] = [[
            'question' => 'Quelle était la cause ?', 'answer' => 'La guerre.',
            'reflection' => $current['reflection'],
        ]];
        return [[
            'id' => 12, 'revision' => 4, 'status' => 'active', 'questioncount' => 10,
            'turn' => $current, 'turns' => [$first, $current],
        ], $activity->cmid];
    }

    /**
     * Previously completed questions remain visible and the last reflection appears exactly once.
     */
    public function test_continuous_history_without_duplicate(): void {
        [$state, $cmid] = $this->fixture();
        $html = conversation::render($state, $cmid);
        $this->assertSame(1, substr_count($html, 'Le lien de cause à effet reste à préciser.'));
        $this->assertSame(1, substr_count($html, 'Premier retour.'));
        $this->assertSame(1, substr_count($html, 'Question initiale ?'));
        $this->assertSame(1, substr_count($html, 'Quel lien faites-vous ?'));
        $this->assertLessThan(strpos($html, 'La guerre.'), strpos($html, 'Première réponse.'));
        $dom = new \DOMDocument();
        $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        $progress = $xpath->query('//p[@class="aicoach-chat-progress"]')->item(0)->textContent;
        $this->assertSame(get_string('questionposition', 'mod_aicoach', (object) ['current' => 2, 'total' => 10]), $progress);
        $this->assertSame(1, $xpath->query('//textarea[@required and @name="answer"]')->length);
        $this->assertSame(1, $xpath->query('//label[@for="aicoach-answer"]')->length);
        $this->assertSame(0, $xpath->query('//details')->length);
        $this->assertSame(0, $xpath->query('//*[contains(@class, "fdescription")]')->length);
        $this->assertSame(2, $xpath->query('//form[@method="post"]/input[@name="sesskey"]')->length);
        $this->assertSame(1, $xpath->query('//form[@data-chat-action="finish"]')->length);
    }

    /**
     * Learner and AI text cannot inject markup into the conversation template or the draft field.
     */
    public function test_untrusted_text_is_escaped(): void {
        [$state, $cmid] = $this->fixture();
        $state['turns'][1]['dialogue'][0]['answer'] = '<script>alert(1)</script>';
        $state['turns'][1]['prompt'] = '<img src=x onerror=alert(2)>';
        $html = conversation::render($state, $cmid, '</textarea><script>alert(3)</script>');
        $dom = new \DOMDocument();
        $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//script | //*[@onerror]')->length);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertSame('</textarea><script>alert(3)</script>', $xpath->query('//textarea')->item(0)->textContent);
    }

    /**
     * An answer awaiting analysis does not repeat the previous feedback or show another answer field.
     */
    public function test_pending_analysis_does_not_repeat_feedback(): void {
        [$state, $cmid] = $this->fixture();
        $state['turns'][1]['dialogue'][] = ['question' => 'Quel lien faites-vous ?', 'answer' => 'Deuxième essai.'];
        $state['turns'][1]['status'] = 'retry';
        $state['turn'] = $state['turns'][1];
        $html = conversation::render($state, $cmid);
        $this->assertSame(1, substr_count($html, 'Le lien de cause à effet reste à préciser.'));
        $this->assertSame(1, substr_count($html, 'Deuxième essai.'));
        $this->assertStringContainsString('data-chat-action="retry"', $html);
        $this->assertStringNotContainsString('<textarea', $html);
    }

    /**
     * The final explanation is escaped and shown once, both in the full thread and in a retained summary.
     */
    public function test_final_explanation_is_escaped_and_not_duplicated(): void {
        [$state, $cmid] = $this->fixture();
        $state['status'] = 'completed';
        $state['turns'][1]['status'] = 'closed';
        $state['turns'][1]['outcome'] = 'review';
        $state['turns'][1]['explanation'] = '<script>explanation_unique</script>';
        $state['summary'] = [$state['turns'][1]];
        foreach ([true, false] as $full) {
            if (!$full) {
                $state['turns'] = [];
            }
            $html = conversation::render($state, $cmid);
            $this->assertSame(1, substr_count($html, 'explanation_unique'));
            $this->assertStringContainsString('&lt;script&gt;explanation_unique&lt;/script&gt;', $html);
            $this->assertStringNotContainsString('<script>', $html);
        }
    }
    /**
     * The teacher's coach name is used consistently and escaped in the header and speaker labels.
     */
    public function test_custom_coach_name(): void {
        global $DB;
        [$state, $cmid] = $this->fixture();
        $cm = get_coursemodule_from_id('aicoach', $cmid);
        $this->assertSame(get_string('chatcoach', 'mod_aicoach'), \mod_aicoach\local\coach_identity::name($cm->instance));
        $DB->set_field('aicoach', 'coachname', 'Socrate <script>evil</script>', ['id' => $cm->instance]);
        $state['coachname'] = \mod_aicoach\local\coach_identity::name($cm->instance);
        $html = conversation::render($state, $cmid);
        $this->assertStringContainsString('Socrate &lt;script&gt;evil&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>evil', $html);
        $this->assertStringNotContainsString(get_string('chatcoach', 'mod_aicoach'), $html);
        $DB->set_field('aicoach', 'coachname', '  ', ['id' => $cm->instance]);
        $this->assertSame(get_string('chatcoach', 'mod_aicoach'), \mod_aicoach\local\coach_identity::name($cm->instance));
    }
    /**
     * A closed result and a retained summary both describe transitions without inventing a final next level.
     */
    public function test_teaching_markers_in_thread_and_summary(): void {
        [$state, $cmid] = $this->fixture();
        $state['status'] = 'completed';
        $turn = &$state['turns'][1];
        $turn['status'] = 'closed';
        $turn['teaching'] = [
            'difficulty' => 2, 'languagelevel' => 13,
            'transition' => ['state' => 'end', 'current' => 2, 'mode' => 'adaptive'],
        ];
        $state['summary'] = [$turn];
        unset($turn);
        foreach ([true, false] as $full) {
            if (!$full) {
                $state['turns'] = [];
            }
            $html = conversation::render($state, $cmid);
            $this->assertStringContainsString('aicoach-teaching-marker', $html);
            $this->assertStringContainsString('2/3', $html);
            $this->assertStringContainsString(get_string('teachingend', 'mod_aicoach'), $html);
        }
    }

}
