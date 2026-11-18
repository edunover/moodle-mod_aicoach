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

use mod_aicoach\local\reports;

#[\PHPUnit\Framework\Attributes\CoversClass(reports::class)]
/**
 * Teacher report authorisation, historical settings, retention and spreadsheet-safe exports.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\reports
 */
final class reports_test extends \advanced_testcase {
    /**
     * Per-question difficulty remains distinct from the initial level in retained reports and CSV.
     */
    public function test_question_difficulty_in_report_and_csv(): void {
        global $DB;
        [, $activity, $teacher, $users] = $this->fixture();
        foreach (['summary', 'full'] as $index => $mode) {
            $id = $this->attempt($activity, $users[0]->id, [
                'progression' => 'adaptive', 'historymode' => $mode, 'attemptno' => $index + 1,
                'summary' => json_encode([['question' => 'Pourquoi ?', 'difficulty' => 3, 'outcome' => 'independent']]),
            ]);
            $DB->set_field('aicoach_turns', 'difficulty', 3, ['attemptid' => $id]);
            $this->setUser($teacher);
            $detail = reports::detail($activity->cmid, $id);
            $this->assertSame(get_string('medium', 'mod_aicoach'), $detail['attempt']['difficulty']);
            $this->assertSame(get_string('progression_adaptive', 'mod_aicoach'), $detail['attempt']['progression']);
            $this->assertSame(get_string('hard', 'mod_aicoach'), $detail['questions'][0]['questiondifficulty']);
            [, $rows] = $this->csv($activity->cmid, $id);
            $this->assertSame(get_string('reportcol_questiondifficulty', 'mod_aicoach'), $rows[0][17]);
            $this->assertSame(get_string('medium', 'mod_aicoach'), $rows[1][7]);
            $this->assertSame(get_string('hard', 'mod_aicoach'), $rows[1][17]);
        }
    }

    /**
     * An older summary without a saved per-question level is not retroactively assigned the current settings.
     */
    public function test_legacy_summary_difficulty_remains_unknown(): void {
        [, $activity, $teacher, $users] = $this->fixture();
        $id = $this->attempt($activity, $users[0]->id);
        $this->setUser($teacher);
        $detail = reports::detail($activity->cmid, $id);
        $this->assertSame(get_string('reportunknown', 'mod_aicoach'), $detail['questions'][0]['questiondifficulty']);
        [, $rows] = $this->csv($activity->cmid, $id);
        $this->assertSame(get_string('reportunknown', 'mod_aicoach'), $rows[1][17]);
    }

    /**
     * Create a non-editing teacher, two learners and a course activity.
     *
     * @param array $settings Course overrides.
     * @return array Course, activity, teacher and learners.
     */
    private function fixture(array $settings = []): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course($settings);
        $activity = $g->create_module('aicoach', ['course' => $course->id, 'difficulty' => 3, 'languagelevel' => 11]);
        $teacher = $g->create_user();
        $g->enrol_user($teacher->id, $course->id, 'teacher');
        $users = [$g->create_user(), $g->create_user()];
        foreach ($users as $user) {
            $g->enrol_user($user->id, $course->id, 'student');
        }
        return [$course, $activity, $teacher, $users];
    }

    /**
     * Store one retained result alongside private working data that must never appear in a report.
     *
     * @param \stdClass $activity Activity.
     * @param int $userid Learner owner.
     * @param array $overrides Stored attempt overrides.
     * @return int Attempt ID.
     */
    private function attempt(\stdClass $activity, int $userid, array $overrides = []): int {
        global $DB;
        $summary = [[
            'question' => 'Une question ; "citée" ?' . "\nDeuxième ligne.", 'outcome' => 'independent',
            'reflection' => 'Retour vérifié.', 'explanation' => '',
        ]];
        $id = $DB->insert_record('aicoach_attempts', (object) ($overrides + [
            'aicoachid' => $activity->id, 'userid' => $userid, 'attemptno' => 1, 'status' => 'completed',
            'startkey' => bin2hex(random_bytes(32)), 'fingerprint' => str_repeat('f', 64),
            'initialdifficulty' => 2, 'difficulty' => 2, 'progression' => 'constant', 'languagelevels' => '[5,6]',
            'historymode' => 'summary', 'summary' => json_encode($summary), 'answered' => 1, 'questioncount' => 10,
            'timecreated' => time() - 120, 'timemodified' => time(), 'timefinished' => time(),
        ]));
        $DB->insert_record('aicoach_turns', (object) [
            'attemptid' => $id, 'questiondata' => json_encode([
                'question' => $summary[0]['question'], 'answer' => 'PRIVATE_ANSWER', 'quote' => 'INTERNAL_EVIDENCE',
            ]), 'prompt' => 'Question en attente ?', 'assessment' => 'correct', 'status' => 'closed',
            'feedback' => json_encode(['reflection' => 'Retour vérifié.', 'quote' => 'INTERNAL_EVIDENCE']),
            'dialogue' => json_encode([['question' => 'Question posée ?', 'answer' => "Élève ; \"texte\"\nSuite."]]),
        ]);
        return (int) $id;
    }

    /**
     * Export through the same service used by the download endpoint, then parse real CSV cells.
     *
     * @param int $cmid Activity course module.
     * @param int $attemptid Optional attempt scope.
     * @return array Raw bytes and parsed rows.
     */
    private function csv(int $cmid, int $attemptid = 0): array {
        $stream = fopen('php://temp', 'w+');
        try {
            reports::write_csv($cmid, $stream, $attemptid);
            rewind($stream);
            $raw = stream_get_contents($stream);
            $this->assertStringStartsWith("\xEF\xBB\xBF", $raw);
            fseek($stream, 3);
            $rows = [];
            while (($row = fgetcsv($stream, 0, ';', '"', '')) !== false) {
                $rows[] = $row;
            }
            return [$raw, $rows];
        } finally {
            fclose($stream);
        }
    }

    /**
     * Teachers read saved settings even if the current activity configuration has changed or sources are gone.
     */
    public function test_historical_settings_and_pagination(): void {
        global $DB;
        [, $activity, $teacher, $users] = $this->fixture();
        $id = $this->attempt($activity, $users[0]->id);
        $DB->set_field('aicoach', 'progression', 'adaptive', ['id' => $activity->id]);
        $this->setUser($teacher);
        $this->assertFalse(has_capability('mod/aicoach:attempt', \context_module::instance($activity->cmid)));
        $row = reports::detail($activity->cmid, $id)['attempt'];
        $this->assertSame(get_string('medium', 'mod_aicoach'), $row['difficulty']);
        $this->assertSame(get_string('progression_constant', 'mod_aicoach'), $row['progression']);
        $this->assertStringContainsString(get_string('languagelevel_5', 'mod_aicoach'), $row['languagelevels']);
        $this->assertStringContainsString(get_string('languagelevel_6', 'mod_aicoach'), $row['languagelevels']);
        $DB->set_field('aicoach_attempts', 'languagelevels', null, ['id' => $id]);
        $unknown = reports::detail($activity->cmid, $id)['attempt']['languagelevels'];
        $this->assertSame(get_string('reportunknown', 'mod_aicoach'), $unknown);
        for ($n = 2; $n <= 52; $n++) {
            $this->attempt($activity, $users[0]->id, ['attemptno' => $n]);
        }
        $page = reports::listing($activity->cmid);
        $this->assertSame(52, $page['total']);
        $this->assertCount(50, $page['rows']);
        $this->assertCount(2, reports::listing($activity->cmid, 1)['rows']);
        [, $rows] = $this->csv($activity->cmid);
        $this->assertCount(53, $rows);
    }

    /**
     * A mixed attempt keeps historical levels separate from new profiles in both the report and CSV.
     */
    public function test_mixed_language_profiles_keep_historical_labels(): void {
        [, $activity, $teacher, $users] = $this->fixture();
        $id = $this->attempt($activity, $users[0]->id, ['languagelevels' => '[1,2,3,4,5,6,null,11,12,13,14]']);
        $this->setUser($teacher);
        $labels = [];
        foreach (range(1, 6) as $old) {
            $labels[] = get_string('languagelevel_' . $old, 'mod_aicoach');
        }
        $labels[] = get_string('reportunknown', 'mod_aicoach');
        foreach (['accessible', 'child', 'adult', 'academic'] as $key) {
            $labels[] = get_string('languageprofile_' . $key, 'mod_aicoach');
        }
        $expected = implode(' · ', $labels);
        $this->assertSame($expected, reports::detail($activity->cmid, $id)['attempt']['languagelevels']);
        [, $rows] = $this->csv($activity->cmid, $id);
        $this->assertSame($expected, $rows[1][8]);
    }

    /**
     * Learners and teachers outside the course cannot read or export someone else's attempt.
     */
    public function test_denied_roles_and_cross_activity_ids(): void {
        [, $activity, $teacher, $users] = $this->fixture();
        $id = $this->attempt($activity, $users[0]->id);
        $g = $this->getDataGenerator();
        $othercourse = $g->create_course();
        $other = $g->create_module('aicoach', ['course' => $othercourse->id]);
        $outsider = $g->create_user();
        $g->enrol_user($outsider->id, $othercourse->id, 'editingteacher');
        foreach ([$users[0], $users[1], $outsider] as $user) {
            $this->setUser($user);
            foreach (['listing', 'detail', 'csv'] as $operation) {
                try {
                    if ($operation === 'listing') {
                        reports::listing($activity->cmid);
                    } else if ($operation === 'detail') {
                        reports::detail($activity->cmid, $id);
                    } else {
                        $this->csv($activity->cmid, $id);
                    }
                    $this->fail('Unauthorised report access.');
                } catch (\moodle_exception $exception) {
                    $this->assertNotEmpty($exception->errorcode);
                }
            }
        }
        $this->setAdminUser();
        $this->assertSame(1, reports::listing($activity->cmid)['total']);
        $this->expectException(\dml_missing_record_exception::class);
        reports::detail($other->cmid, $id);
    }

    /**
     * Forced separate groups restrict overview, detail and CSV, including teachers with no group membership.
     */
    public function test_separate_group_scope(): void {
        global $DB;
        [$course, $activity, $teacher, $users] = $this->fixture(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $ids = [$this->attempt($activity, $users[0]->id), $this->attempt($activity, $users[1]->id)];
        $context = \context_module::instance($activity->cmid);
        $role = $DB->get_field('role', 'id', ['shortname' => 'teacher']);
        assign_capability('moodle/site:accessallgroups', CAP_PROHIBIT, $role, $context->id);
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        groups_add_member($group->id, $users[0]->id);
        $this->setUser($teacher);
        $this->assertSame(0, reports::listing($activity->cmid)['total']);
        groups_add_member($group->id, $teacher->id);
        $this->assertSame(1, reports::listing($activity->cmid)['total']);
        $this->assertEquals($ids[0], reports::detail($activity->cmid, $ids[0])['attempt']['id']);
        [, $rows] = $this->csv($activity->cmid);
        $this->assertCount(2, $rows);
        $this->assertSame((string) $users[0]->id, $rows[1][0]);
        $this->expectException(\dml_missing_record_exception::class);
        reports::detail($activity->cmid, $ids[1]);
    }

    /**
     * None, summary, full and expired policies apply equally to live reports and CSV.
     */
    public function test_retention_and_private_fields(): void {
        [, $activity, $teacher, $users] = $this->fixture();
        $cases = [
            ['none', 'active', false], ['summary', 'active', false], ['summary', 'completed', false],
            ['full', 'completed', false], ['full', 'completed', true],
        ];
        foreach ($cases as $index => [$mode, $status, $expired]) {
            $id = $this->attempt($activity, $users[0]->id, [
                'attemptno' => $index + 1, 'historymode' => $mode, 'status' => $status,
                'timemodified' => $expired ? time() - 31 * DAYSECS : time(),
            ]);
            $this->setUser($teacher);
            $data = reports::detail($activity->cmid, $id);
            $this->assertCount($mode === 'none' || $expired ? 0 : 1, $data['questions']);
            $this->assertCount($mode === 'full' && !$expired ? 1 : 0, $data['questions'][0]['dialogue'] ?? []);
            [$csv] = $this->csv($activity->cmid, $id);
            foreach (['PRIVATE_ANSWER', 'INTERNAL_EVIDENCE', 'startkey', 'fingerprint'] as $secret) {
                $this->assertStringNotContainsString($secret, json_encode($data) . $csv);
            }
            if ($mode !== 'full' || $expired) {
                $this->assertStringNotContainsString('Élève', $csv);
            } else {
                $this->assertStringContainsString('Élève', $csv);
            }
        }
    }

    /**
     * CSV preserves accents, separators, quotes and newlines, while neutralising spreadsheet formulas.
     */
    public function test_csv_roundtrip_and_formula_protection(): void {
        global $DB, $PAGE, $OUTPUT;
        [, $activity, $teacher, $users] = $this->fixture();
        $id = $this->attempt($activity, $users[0]->id, ['historymode' => 'full']);
        $this->setUser($teacher);
        [$csv, $rows] = $this->csv($activity->cmid, $id);
        $this->assertSame('Une question ; "citée" ?' . "\nDeuxième ligne.", $rows[1][12]);
        $this->assertStringContainsString("Élève ; \"texte\"\nSuite.", $rows[1][16]);
        $this->assertCount(18, $rows[0]);
        $DB->set_field('aicoach_attempts', 'historymode', 'summary', ['id' => $id]);
        foreach (['=1+1', '+1+1', '-1+1', '@SUM(1)', "\t=1+1", "\r=1+1", '  =1+1'] as $input) {
            $DB->set_field('aicoach_attempts', 'summary', json_encode([['question' => $input]]), ['id' => $id]);
            [, $rows] = $this->csv($activity->cmid, $id);
            $this->assertSame("'" . $input, $rows[1][12]);
        }
        $DB->set_field('aicoach_attempts', 'summary', json_encode([['question' => '<script>evil</script>']]), ['id' => $id]);
        $PAGE->set_context(\context_module::instance($activity->cmid));
        $PAGE->set_url('/mod/aicoach/report.php', ['id' => $activity->cmid]);
        $data = reports::detail($activity->cmid, $id) + ['hasquestions' => true, 'overviewurl' => '#'];
        $html = $OUTPUT->render_from_template('mod_aicoach/report_attempt', $data);
        $this->assertStringContainsString('&lt;script&gt;evil&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>evil', $html);
    }
}
