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

namespace mod_aicoach\local;

/**
 * Read-only teacher reports and CSV exports with identical course, group and retention boundaries.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reports {
    /** @var int Attempts displayed on each overview page. */
    public const PAGE_SIZE = 50;

    /**
     * Build the authorised query scope without requiring learner attempt rights or current source availability.
     *
     * @param int $cmid Activity course module ID.
     * @return array SQL predicate and named parameters.
     */
    private static function scope(int $cmid): array {
        global $DB, $USER;
        $cm = get_coursemodule_from_id('aicoach', $cmid, 0, false, MUST_EXIST);
        $course = course_access::require_access((int) $cm->course);
        $context = \context_module::instance($cmid);
        require_capability('mod/aicoach:viewreports', $context);
        require_capability('mod/aicoach:view', $context);
        if (isguestuser() || !get_fast_modinfo($course)->get_cm($cmid)->uservisible) {
            throw new \required_capability_exception($context, 'mod/aicoach:viewreports', 'nopermissions', '');
        }
        $where = 'a.aicoachid = :activityid';
        $params = ['activityid' => $cm->instance];
        if (
            (int) groups_get_activity_groupmode($cm, $course) === SEPARATEGROUPS
            && !has_capability('moodle/site:accessallgroups', $context)
        ) {
            $groups = groups_get_all_groups($course->id, $USER->id, $cm->groupingid, 'g.id');
            if (!$groups) {
                $where .= ' AND 1 = 0';
            } else {
                [$insql, $inparams] = $DB->get_in_or_equal(array_keys($groups), SQL_PARAMS_NAMED, 'reportgroup');
                $where .= " AND EXISTS (SELECT 1 FROM {groups_members} gm WHERE gm.userid = a.userid
                    AND gm.groupid $insql)";
                $params += $inparams;
            }
        }
        return [$where, $params];
    }

    /**
     * Select identity fields required by Moodle's name formatter, and only this module's attempts.
     *
     * @param string $where Authorised predicate.
     * @return string Query without sorting or pagination.
     */
    private static function query(string $where): string {
        return 'SELECT a.*, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic,
                u.middlename, u.alternatename
            FROM {aicoach_attempts} a JOIN {user} u ON u.id = a.userid WHERE ' . $where;
    }

    /**
     * List one bounded page of authorised attempts.
     *
     * @param int $cmid Activity course module ID.
     * @param int $page Zero-based page number.
     * @return array Rows and total count, with plain text labels.
     */
    public static function listing(int $cmid, int $page = 0): array {
        global $DB;
        [$where, $params] = self::scope($cmid);
        $total = $DB->count_records_sql('SELECT COUNT(1) FROM {aicoach_attempts} a
            JOIN {user} u ON u.id = a.userid WHERE ' . $where, $params);
        $records = $DB->get_records_sql(
            self::query($where) . ' ORDER BY a.timecreated DESC, a.id DESC',
            $params,
            max(0, $page) * self::PAGE_SIZE,
            self::PAGE_SIZE
        );
        return ['rows' => array_map([self::class, 'row'], array_values($records)), 'total' => (int) $total];
    }

    /**
     * Format historical parameters independently of the activity's current values.
     *
     * @param \stdClass $attempt Attempt and joined user identity.
     * @return array Plain text summary row.
     */
    private static function row(\stdClass $attempt): array {
        $levels = json_decode($attempt->languagelevels ?? 'null', true) ?? [null];
        $labels = array_map([language_style::class, 'label'], $levels);
        $difficulty = [1 => 'easy', 2 => 'medium', 3 => 'hard'];
        return [
            'id' => $attempt->id, 'userid' => $attempt->userid, 'participant' => fullname($attempt),
            'attemptno' => $attempt->attemptno, 'status' => get_string('status_' . $attempt->status, 'mod_aicoach'),
            'started' => userdate($attempt->timecreated),
            'finished' => $attempt->timefinished ? userdate($attempt->timefinished) : '',
            'progress' => $attempt->answered . ' / ' . $attempt->questioncount,
            'difficulty' => get_string($difficulty[$attempt->initialdifficulty] ?? 'reportunknown', 'mod_aicoach'),
            'languagelevels' => implode(' · ', $labels),
            'progression' => get_string('progression_' . $attempt->progression, 'mod_aicoach'),
            'historymode' => get_string('history_' . $attempt->historymode, 'mod_aicoach'),
        ];
    }

    /**
     * Read an authorised attempt; guessing an identifier from another activity or group never broadens the scope.
     *
     * @param int $cmid Activity course module ID.
     * @param int $attemptid Attempt to inspect.
     * @return array Summary row, safe per-question results and read-only messages.
     */
    public static function detail(int $cmid, int $attemptid): array {
        global $DB;
        [$where, $params] = self::scope($cmid);
        $attempt = $DB->get_record_sql(
            self::query($where . ' AND a.id = :attemptid'),
            $params + ['attemptid' => $attemptid],
            MUST_EXIST
        );
        return ['attempt' => self::row($attempt), 'questions' => self::contents($attempt)];
    }

    /**
     * Expose retained pedagogical content only; never export raw prompts, source quotes or working answer keys.
     *
     * @param \stdClass $attempt Owned attempt selected through the report scope.
     * @return array Retained results with dialogue only in full mode.
     */
    private static function contents(\stdClass $attempt): array {
        global $DB;
        if ($attempt->historymode === 'none' || $attempt->timemodified < time() - $attempt->retentiondays * DAYSECS) {
            return [];
        }
        $results = [];
        if ($attempt->status !== 'active' && $attempt->summary) {
            foreach (json_decode($attempt->summary, true) ?? [] as $index => $summary) {
                $results[$index + 1] = self::result($summary, $index + 1);
            }
        }
        if ($attempt->status === 'active' || $attempt->historymode === 'full') {
            foreach ($DB->get_records('aicoach_turns', ['attemptid' => $attempt->id], 'position') as $turn) {
                $question = json_decode($turn->questiondata, true) ?? [];
                $feedback = json_decode($turn->feedback ?? 'null', true) ?? [];
                $outcome = 'notassessed';
                if ($turn->status === 'closed' && $turn->assessment && $turn->assessment !== 'notassessed') {
                    $outcome = $turn->assessment === 'correct' ? ($turn->assisted ? 'assisted' : 'independent') : 'review';
                }
                $results[$turn->position] = self::result([
                    'question' => $question['question'] ?? '', 'outcome' => $outcome,
                    'difficulty' => (int) $turn->difficulty,
                    'reflection' => $turn->status === 'closed' ? ($feedback['reflection'] ?? '') : '',
                    'explanation' => $outcome === 'review' ? ($question['answer'] ?? '') : '',
                ], (int) $turn->position);
                if ($attempt->historymode === 'full') {
                    $dialogue = json_decode($turn->dialogue ?? '[]', true) ?? [];
                    foreach ($dialogue as $exchange) {
                        $results[$turn->position]['dialogue'][] = [
                            'question' => $exchange['question'] ?? '', 'answer' => $exchange['answer'] ?? '',
                            'reflection' => $exchange['reflection'] ?? '',
                        ];
                    }
                    $results[$turn->position]['pending'] = $turn->status === 'awaiting' ? $turn->prompt : '';
                }
            }
        }
        ksort($results);
        return array_values($results);
    }

    /**
     * Whitelist one result, discarding internal source IDs, quotes and any extra stored fields.
     *
     * @param array $data Stored summary values.
     * @param int $position Question number.
     * @return array Plain text values, escaped by the template or the CSV writer.
     */
    private static function result(array $data, int $position): array {
        $outcomes = ['independent', 'assisted', 'review', 'notassessed'];
        $outcome = in_array($data['outcome'] ?? '', $outcomes, true) ? $data['outcome'] : 'notassessed';
        $difficulty = [1 => 'easy', 2 => 'medium', 3 => 'hard'];
        return [
            'position' => $position, 'question' => $data['question'] ?? '',
            'questiondifficulty' => get_string($difficulty[$data['difficulty'] ?? 0] ?? 'reportunknown', 'mod_aicoach'),
            'outcome' => get_string('outcome_' . $outcome, 'mod_aicoach'),
            'reflection' => $data['reflection'] ?? '', 'explanation' => $data['explanation'] ?? '',
            'dialogue' => [], 'pending' => '',
        ];
    }

    /**
     * Stream all authorised rows as UTF-8 CSV with semicolons and spreadsheet formula protection.
     *
     * @param int $cmid Activity course module ID.
     * @param resource $stream Writable stream.
     * @param int $attemptid Optional single-attempt export; zero exports the whole activity scope.
     */
    public static function write_csv(int $cmid, $stream, int $attemptid = 0): void {
        global $DB;
        [$where, $params] = self::scope($cmid);
        if ($attemptid) {
            self::detail($cmid, $attemptid);
            $where .= ' AND a.id = :attemptid';
            $params['attemptid'] = $attemptid;
        }
        $columns = [
            'userid', 'participant', 'attemptno', 'status', 'started', 'finished', 'progress', 'difficulty',
            'languagelevels', 'progression', 'historymode', 'position', 'question', 'outcome', 'reflection',
            'explanation', 'dialogue', 'questiondifficulty',
        ];
        $coachname = coach_identity::name((int) $params['activityid']);
        fwrite($stream, "\xEF\xBB\xBF");
        self::csv_row($stream, array_map(static fn($key) => get_string('reportcol_' . $key, 'mod_aicoach'), $columns));
        $records = $DB->get_recordset_sql(self::query($where) . ' ORDER BY a.timecreated DESC, a.id DESC', $params);
        try {
            foreach ($records as $attempt) {
                $row = self::row($attempt);
                foreach (self::contents($attempt) ?: [[]] as $question) {
                    $transcript = [];
                    foreach ($question['dialogue'] ?? [] as $exchange) {
                        $transcript[] = $coachname . ': ' . $exchange['question'];
                        $transcript[] = get_string('reportcol_participant', 'mod_aicoach') . ': ' . $exchange['answer'];
                        if ($exchange['reflection'] !== '') {
                            $transcript[] = $coachname . ': ' . $exchange['reflection'];
                        }
                    }
                    if (!empty($question['pending'])) {
                        $transcript[] = $coachname . ': ' . $question['pending'];
                    }
                    $question['dialogue'] = implode("\n", $transcript);
                    $values = $row + $question;
                    self::csv_row($stream, array_map(static fn($key) => $values[$key] ?? '', $columns));
                }
            }
        } finally {
            $records->close();
        }
    }

    /**
     * Quote CSV syntax and neutralise formula-triggering cell prefixes, including leading control characters.
     *
     * @param resource $stream Writable stream.
     * @param array $values Plain text values.
     */
    private static function csv_row($stream, array $values): void {
        $values = array_map(static function ($value): string {
            $value = (string) $value;
            return preg_match('/^(?:[\x00-\x20]*[=+@-]|[\t\r\n])/u', $value) ? "'" . $value : $value;
        }, $values);
        fputcsv($stream, $values, ';', '"', '', "\r\n");
    }
}
