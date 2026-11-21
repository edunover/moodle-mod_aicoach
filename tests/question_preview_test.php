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

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\question_preview::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\language_style::class)]
/**
 * Teacher preparation integration and boundary tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\question_preview
 * @covers     \mod_aicoach\local\language_style
 */
final class question_preview_test extends \advanced_testcase {
    /**
     * Preview uses the effective first-question level, including the easy start of progressive mode.
     */
    public function test_preview_matches_starting_difficulty_for_each_progression(): void {
        global $DB;
        [$activity] = $this->reviewed();
        foreach (['constant' => 3, 'progressive' => 1, 'adaptive' => 3] as $mode => $expected) {
            $DB->set_field('aicoach', 'difficulty', 3, ['id' => $activity->id]);
            $DB->set_field('aicoach', 'progression', $mode, ['id' => $activity->id]);
            $snapshot = \mod_aicoach\local\question_preview::snapshot($activity->cmid);
            $this->assertSame($expected, $snapshot['difficulty']);
            $token = \mod_aicoach\local\question_preview::issue_token($activity->cmid, $snapshot['fingerprint']);
            $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
            $ai->expects($this->once())->method('generate')->with(
                $this->anything(),
                $this->anything(),
                $this->callback(function (string $prompt) use ($expected): bool {
                    $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                    $this->assertSame($expected, $data['difficulty']);
                    return true;
                })
            )->willReturn($this->response($snapshot));
            \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $ai);
        }
    }

    /**
     * Changing progression invalidates reviewed preview data even when the first difficulty stays the same.
     */
    public function test_changed_progression_invalidates_preview(): void {
        global $DB;
        [$activity, , $snapshot, $token] = $this->reviewed();
        $DB->set_field('aicoach', 'progression', 'adaptive', ['id' => $activity->id]);
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->never())->method('generate');
        $this->expectExceptionMessage(get_string('stalesources', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $ai);
    }

    /**
     * The teacher preview sends each selected wording level without changing difficulty or source quotations.
     */
    public function test_language_levels_reach_preview_prompt(): void {
        global $DB, $SESSION;
        [$activity] = $this->reviewed();
        $DB->set_field('aicoach', 'difficulty', 3, ['id' => $activity->id]);
        foreach (['fr', 'nl', 'en'] as $language) {
            // CI ships only English core strings; set the session locale explicitly for prompt propagation.
            $SESSION->forcelang = $language;
            foreach ([11, 12, 13, 14] as $level) {
                $DB->set_field('aicoach', 'languagelevel', $level, ['id' => $activity->id]);
                $snapshot = \mod_aicoach\local\question_preview::snapshot($activity->cmid);
                $token = \mod_aicoach\local\question_preview::issue_token($activity->cmid, $snapshot['fingerprint']);
                $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
                $ai->expects($this->once())->method('generate')->with(
                    $this->anything(),
                    $this->anything(),
                    $this->callback(function (string $prompt) use ($level, $language): bool {
                        $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
                        $this->assertSame($level, $data['languagelevel']);
                        $this->assertSame(3, $data['difficulty']);
                        $this->assertSame($language, $data['language']);
                        $this->assertStringContainsString(\mod_aicoach\local\language_style::instruction($level), $prompt);
                        $this->assertStringContainsString('ne s’appliquent jamais aux citations', $prompt);
                        $this->assertStringContainsString('Chaque nouvelle question doit se comprendre isolément', $prompt);
                        return true;
                    })
                )->willReturn($this->response($snapshot));
                $result = \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $ai);
                $this->assertSame(reset($snapshot['passages'])['text'], $result['quote']);
            }
        }
    }

    /**
     * A changed wording setting requires a fresh preview token before another paid teacher request.
     */
    public function test_changed_language_level_invalidates_preview(): void {
        global $DB;
        [$activity, , $snapshot, $token] = $this->reviewed();
        $DB->set_field('aicoach', 'languagelevel', 11, ['id' => $activity->id]);
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->never())->method('generate');
        $this->expectExceptionMessage(get_string('stalesources', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $ai);
    }

    /**
     * Create a real editing teacher, activity and readable Page.
     *
     * @return array Activity, Page and teacher.
     */
    private function fixture(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $activity = $generator->create_module('aicoach', ['course' => $course->id]);
        $page = $generator->create_module('page', [
            'course' => $course->id, 'content' => '<p>Le cron exécute les tâches planifiées de Moodle.</p>',
            'contentformat' => FORMAT_HTML,
        ]);
        $this->setUser($teacher);
        return [$activity, $page, $teacher];
    }

    /**
     * Prepare a reviewed snapshot and optionally accept the native AI policy.
     *
     * @param bool $accept Whether the teacher has already accepted the AI policy.
     * @return array Activity, Page, snapshot and token.
     */
    private function reviewed(bool $accept = true): array {
        [$activity, $page, $teacher] = $this->fixture();
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], 'Comprendre les tâches planifiées');
        if ($accept) {
            \core_ai\manager::user_policy_accepted($teacher->id, \context_module::instance($activity->cmid)->id);
        }
        $snapshot = \mod_aicoach\local\question_preview::snapshot($activity->cmid);
        $token = \mod_aicoach\local\question_preview::issue_token($activity->cmid, $snapshot['fingerprint']);
        return [$activity, $page, $snapshot, $token];
    }

    /**
     * Return a realistic provider response citing a supplied passage.
     *
     * @param array $snapshot Reviewed source text.
     * @return string JSON response.
     */
    private function response(array $snapshot): string {
        $id = array_key_first($snapshot['passages']);
        return json_encode([
            'question' => 'Quel est le rôle du cron ?', 'answer' => 'Il exécute les tâches planifiées.',
            'sourceid' => $id, 'quote' => $snapshot['passages'][$id]['text'],
        ]);
    }

    /**
     * Generate a grounded preview and prevent an identical paid request from repeating.
     */
    public function test_generation_and_replay(): void {
        global $USER;
        [$activity, $page, $snapshot, $token] = $this->reviewed();
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->once())->method('generate')->with(
            $this->isInstanceOf(\context_module::class),
            (int) $USER->id,
            $this->callback(function (string $prompt) use ($USER): bool {
                $this->assertStringContainsString('tâches planifiées', $prompt);
                $this->assertStringNotContainsString($USER->email, $prompt);
                $this->assertLessThan(60000, strlen($prompt));
                return true;
            })
        )->willReturn($this->response($snapshot));
        $result = \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
        $this->assertSame('Quel est le rôle du cron ?', $result['question']);
        $this->assertSame($snapshot['passages']['cm' . $page->cmid]['url'], $result['url']);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('expiredpreview', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * A corpus larger than the old ceiling is reviewed whole but only selected excerpts reach the provider.
     */
    public function test_large_preview_sends_bounded_excerpts(): void {
        global $DB;
        [$activity, $page] = $this->reviewed();
        $text = str_repeat('Le cron exécute les tâches planifiées de Moodle. ', 2000);
        $DB->set_field('page', 'content', $text, ['id' => $page->id]);
        $snapshot = \mod_aicoach\local\question_preview::snapshot($activity->cmid);
        $this->assertSame(trim($text), $snapshot['passages']['cm' . $page->cmid]['text']);
        $token = \mod_aicoach\local\question_preview::issue_token($activity->cmid, $snapshot['fingerprint']);
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->once())->method('generate')->willReturnCallback(function ($context, $userid, $prompt) {
            $data = json_decode(explode('Données : ', $prompt, 2)[1], true);
            $payload = json_encode($data['sources'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->assertLessThanOrEqual(16000, strlen($payload));
            $this->assertLessThan(60000, strlen($prompt));
            $this->assertStringNotContainsString('/mod/page/view.php', $payload);
            return json_encode([
                'question' => 'Quel rôle joue le cron ?', 'answer' => 'Il exécute les tâches planifiées.',
                'sourceid' => $data['targetsourceid'], 'quote' => 'Le cron exécute les tâches planifiées de Moodle.',
            ]);
        });
        $result = \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
        $this->assertStringStartsWith('cm' . $page->cmid . 'c1s', $result['sourceid']);
        $this->assertSame($snapshot['passages']['cm' . $page->cmid]['url'], $result['url']);
    }

    /**
     * An edit during generation invalidates the preview before the provider output can be displayed.
     */
    public function test_preview_rechecks_sources_after_provider(): void {
        global $DB;
        [$activity, $page, $snapshot, $token] = $this->reviewed();
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->once())->method('generate')->willReturnCallback(function () use ($DB, $page, $snapshot) {
            $DB->set_field('page', 'content', 'Contenu modifié pendant la génération.', ['id' => $page->id]);
            return $this->response($snapshot);
        });
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('stalesources', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * A source edit invalidates the reviewed snapshot before any provider call.
     */
    public function test_changed_source(): void {
        global $DB;
        [$activity, $page, $snapshot, $token] = $this->reviewed();
        $DB->set_field('page', 'content', 'Contenu remplacé après prévisualisation.', ['id' => $page->id]);
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->never())->method('generate');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('stalesources', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * Changing objectives also requires a fresh teacher review.
     */
    public function test_changed_objectives(): void {
        global $DB;
        [$activity, $page, $snapshot, $token] = $this->reviewed();
        $DB->set_field('aicoach', 'objectives', 'Un autre objectif', ['id' => $activity->id]);
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->never())->method('generate');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('stalesources', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * A missing native policy acceptance must stop even an injected provider.
     */
    public function test_policy_required(): void {
        [$activity, $page, $snapshot, $token] = $this->reviewed(false);
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->never())->method('generate');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('aipolicyrequired', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * Expired request tokens cannot call a provider.
     */
    public function test_expired_token(): void {
        global $SESSION;
        [$activity, $page, $snapshot, $token] = $this->reviewed();
        $SESSION->aicoachpreview[$activity->cmid]['time'] = time() - 901;
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->never())->method('generate');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('expiredpreview', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * An enrolled learner cannot access a teacher preview, even with a copied token.
     */
    public function test_student_cannot_generate(): void {
        [$activity, $page, $snapshot, $token] = $this->reviewed();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $activity->course, 'student');
        $this->setUser($student);
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->never())->method('generate');
        $this->expectException(\required_capability_exception::class);
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * The separate AI preview permission can prohibit generation for a teacher.
     */
    public function test_preview_capability(): void {
        global $DB, $USER;
        [$activity, $page, $snapshot, $token] = $this->reviewed();
        $teacher = clone $USER;
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('mod/aicoach:preview', CAP_PROHIBIT, $roleid, \context_module::instance($activity->cmid)->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($teacher);
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->never())->method('generate');
        $this->expectException(\required_capability_exception::class);
        \mod_aicoach\local\question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * Reject fabricated source references and quotations.
     */
    public function test_unfounded_response(): void {
        [$activity, $page, $snapshot] = $this->reviewed();
        $cases = [
            ['sourceid', 'outside', 'invalidaisource'],
            ['quote', 'Une citation inventée.', 'invalidaiquote'],
            ['quote', 'cron', 'invalidaiquoteshort'],
        ];
        foreach ($cases as [$key, $value, $expected]) {
            $response = json_decode($this->response($snapshot), true);
            $response[$key] = $value;
            try {
                \mod_aicoach\local\question_preview::parse(json_encode($response), $snapshot['passages']);
                $this->fail('Unfounded source accepted');
            } catch (\moodle_exception $exception) {
                $this->assertSame($expected, $exception->errorcode);
            }
        }
    }

    /**
     * Reject malformed output, unknown keys and oversized content, accepting JSON fences.
     */
    public function test_response_contract(): void {
        [$activity, $page, $snapshot] = $this->reviewed();
        $valid = $this->response($snapshot);
        // phpcs:ignore moodle.Strings.ForbiddenStrings.Found -- Literal Markdown fence, never executed.
        $parsed = \mod_aicoach\local\question_preview::parse("```json\n" . $valid . "\n```", $snapshot['passages']);
        $this->assertSame('Quel est le rôle du cron ?', $parsed['question']);
        $extra = json_decode($valid, true) + ['url' => 'https://example.invalid'];
        foreach (['not json', '[]', json_encode($extra), str_repeat('x', 24001)] as $invalid) {
            try {
                \mod_aicoach\local\question_preview::parse($invalid, $snapshot['passages']);
                $this->fail('Invalid JSON contract accepted');
            } catch (\moodle_exception $exception) {
                $this->assertSame('invalidairesponse', $exception->errorcode);
            }
        }
    }

    /**
     * A French question can cite an English source verbatim.
     */
    public function test_original_language_quotation_is_accepted(): void {
        $this->resetAfterTest();
        $text = 'Socrates is known for his method of questioning.';
        $passages = ['cm24' => ['text' => $text, 'title' => 'Socrates', 'url' => '/mod/page/view.php?id=24']];
        $response = json_encode([
            'question' => 'Pour quelle méthode Socrate est-il connu ?',
            'answer' => 'Sa méthode de questionnement.', 'sourceid' => 'cm24', 'quote' => $text,
        ]);
        $parsed = \mod_aicoach\local\question_preview::parse($response, $passages);
        $this->assertSame($text, $parsed['quote']);
        $this->assertSame($passages['cm24']['url'], $parsed['url']);
    }

    /**
     * The visible Astra response transcribed from the report meets the JSON contract.
     *
     * A screenshot cannot establish the original bytes or hidden characters; this
     * fixture does not claim to reproduce the still-unexplained live rejection.
     */
    public function test_transcribed_astra_response(): void {
        $this->resetAfterTest();
        $quote = 'The roots of critical thinking can be traced back to ancient Greece, where the philosopher Socrates '
            . "emphasized the importance of questioning assumptions and beliefs.\n\n"
            . 'Socrates believed that knowledge could only be gained through questioning and examining one\'s own beliefs '
            . 'and the beliefs of others. He encouraged his students to challenge conventional wisdom and to use logic '
            . 'and reason to arrive at their own conclusions. This approach, known as the Socratic method, has become a '
            . 'cornerstone of critical thinking.';
        $source = 'Critical thinking is the process of analyzing and evaluating information to make informed decisions '
            . 'and judgments. It is a skill that has been prized throughout history, with many notable figures '
            . 'emphasizing its importance. ' . $quote . "\n\nOver the centuries, critical thinking has been refined.";
        $passages = ['cm24' => ['text' => $source, 'title' => 'Critical thinking', 'url' => '/source/24']];
        $response = file_get_contents(__DIR__ . '/fixtures/astra_preview.json');
        $parsed = \mod_aicoach\local\question_preview::parse($response, $passages);
        $this->assertSame($quote, $parsed['quote']);
        $this->assertSame('cm24', $parsed['sourceid']);
        $this->assertStringStartsWith('Expliquez le rôle de Socrate', $parsed['question']);
    }

    /**
     * A translation or a quote from another source must never pass as a literal quotation.
     */
    public function test_translated_or_misattributed_quotation_is_rejected(): void {
        $this->resetAfterTest();
        $passages = [
            'cm24' => ['text' => 'Socrates is known for his method of questioning.', 'title' => 'Socrates', 'url' => '/source/24'],
            'cm25' => ['text' => 'Aristotle was a student of Plato.', 'title' => 'Aristotle', 'url' => '/source/25'],
        ];
        $cases = [
            'Socrate est connu pour sa méthode de questionnement.',
            'Aristotle was a student of Plato.',
        ];
        foreach ($cases as $quote) {
            $response = json_encode([
                'question' => 'Pour quelle méthode Socrate est-il connu ?',
                'answer' => 'Sa méthode de questionnement.', 'sourceid' => 'cm24', 'quote' => $quote,
            ]);
            try {
                \mod_aicoach\local\question_preview::parse($response, $passages);
                $this->fail('A non-literal or misattributed quotation was accepted');
            } catch (\moodle_exception $exception) {
                $this->assertSame('invalidaiquote', $exception->errorcode);
            }
        }
    }

    /**
     * Reproduce the reported paragraph collapse and restore the original line breaks.
     */
    public function test_paragraph_whitespace_is_restored(): void {
        $this->resetAfterTest();
        $original = "Socrates believed that knowledge could only be gained through questioning.\n\n"
            . 'Over the centuries, critical thinking has been refined and developed by many other influential thinkers.';
        $source = "Historical overview\n\n" . $original . "\n\nConclusion.";
        $passages = ['cm24' => ['text' => $source, 'title' => 'Critical thinking', 'url' => '/source/24']];
        $response = json_encode([
            'question' => 'Expliquez l’arrière-plan historique de la pensée critique.',
            'answer' => 'Socrate a contribué au développement de la pensée critique.', 'sourceid' => 'cm24',
            'quote' => str_replace("\n\n", ' ', $original),
        ]);
        $parsed = \mod_aicoach\local\question_preview::parse($response, $passages);
        $this->assertSame($original, $parsed['quote']);
        $this->assertStringContainsString($parsed['quote'], $source);
    }

    /**
     * Unicode spaces and multibyte letters must not corrupt source substring offsets.
     */
    public function test_unicode_whitespace_is_restored(): void {
        $this->resetAfterTest();
        $original = "Évaluer\u{00A0}les idées\r\n\tavec\u{202F}précision.";
        $source = "Préambule\u{00A0}\n\n" . $original . "\nFin.";
        $passages = ['cm24' => ['text' => $source, 'title' => 'Évaluation', 'url' => '/source/24']];
        $response = json_encode([
            'question' => 'Que faut-il évaluer ?', 'answer' => 'Les idées.', 'sourceid' => 'cm24',
            'quote' => "Évaluer les idées\navec précision.",
        ]);
        $parsed = \mod_aicoach\local\question_preview::parse($response, $passages);
        $this->assertSame($original, $parsed['quote']);
    }

    /**
     * Whitespace tolerance must not admit rewritten, shortened or non-contiguous text.
     */
    public function test_whitespace_matching_rejects_changed_words(): void {
        $this->resetAfterTest();
        $source = "Socrates questioned beliefs.\n\nPlato taught Aristotle.\n\nKant studied reason.";
        $passages = ['cm24' => ['text' => $source, 'title' => 'Philosophers', 'url' => '/source/24']];
        $cases = [
            'Socrates questioned beliefs. Kant studied reason.',
            'Socrates questioned beliefs. Plato never taught Aristotle.',
            'Socrates questioned beliefs! Plato taught Aristotle.',
            'socrates questioned beliefs. Plato taught Aristotle.',
        ];
        foreach ($cases as $quote) {
            $response = json_encode([
                'question' => 'Expliquez les liens entre ces philosophes.', 'answer' => 'Ils questionnent les idées.',
                'sourceid' => 'cm24', 'quote' => $quote,
            ]);
            try {
                \mod_aicoach\local\question_preview::parse($response, $passages);
                $this->fail('An altered quotation was accepted');
            } catch (\moodle_exception $exception) {
                $this->assertSame('invalidaiquote', $exception->errorcode);
            }
        }
    }

    /**
     * An initial question cannot depend on a role named only in the private source.
     */
    public function test_role_must_be_identifiable_in_the_question(): void {
        $quote = 'Le rôle de Parent permet de consulter les notes de son enfant.';
        $passages = ['p' => ['title' => 'Parent', 'text' => $quote, 'url' => 'https://example.org/parent']];
        $response = ['answer' => 'Les notes de son enfant.', 'sourceid' => 'p', 'quote' => $quote];
        $ambiguous = [
            'Quelles informations un adulte référent peut-il consulter grâce à ce rôle ?',
            'What information can a guardian see with this role?',
            'Quelles ressources peut-on partager avec cet outil ?',
            'Welke informatie kan een voogd bekijken met deze rol?',
        ];
        foreach ($ambiguous as $question) {
            try {
                \mod_aicoach\local\question_preview::parse(json_encode(['question' => $question] + $response), $passages);
                $this->fail('A question with an unnamed role was accepted');
            } catch (\mod_aicoach\local\diagnostic_exception $e) {
                $this->assertSame('unnamed_subject', $e->reason());
            }
        }
        $clear = [
            'Quelles informations un adulte référent peut-il consulter grâce au rôle de Parent ?',
            'Le rôle de Parent est attribué à un adulte référent. Que peut-il consulter grâce à ce rôle ?',
            'Quel rôle permet à un adulte référent de consulter les notes de son enfant ?',
        ];
        foreach ($clear as $question) {
            $result = \mod_aicoach\local\question_preview::parse(json_encode(['question' => $question] + $response), $passages);
            $this->assertSame($question, $result['question']);
        }
    }

    /**
     * A quotation cannot rely on a repaired PDF glyph whose original meaning is unknown.
     */
    public function test_quote_with_unreadable_pdf_glyph_is_rejected(): void {
        $text = 'Une notion � expliquée.';
        $passages = ['cm1p1' => [
            'text' => $text, 'title' => 'PDF', 'url' => '/mod/resource/view.php?id=1', 'pdftextrepaired' => true,
        ]];
        $response = json_encode([
            'question' => 'Quelle notion ?', 'answer' => 'Une notion.', 'sourceid' => 'cm1p1', 'quote' => $text,
        ]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidaiquote', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::parse($response, $passages);
    }

    /**
     * Intact text elsewhere on a repaired PDF page remains usable as a verified quotation.
     */
    public function test_clean_quote_on_repaired_pdf_is_accepted(): void {
        $quote = 'Une notion expliquée.';
        $passages = ['cm1p1' => [
            'text' => '� ' . $quote, 'title' => 'PDF', 'url' => '/mod/resource/view.php?id=1', 'pdftextrepaired' => true,
        ]];
        $response = json_encode([
            'question' => 'Quelle notion ?', 'answer' => 'Une notion.', 'sourceid' => 'cm1p1', 'quote' => $quote,
        ]);
        $parsed = \mod_aicoach\local\question_preview::parse($response, $passages);
        $this->assertSame($quote, $parsed['quote']);
    }
}
