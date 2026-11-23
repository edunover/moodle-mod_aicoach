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
 * Locked, resumable Socratic attempts with private assessment data.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sessions {
    /**
     * Serialize operations for one learner and activity, including native AI calls.
     *
     * @param int $activityid Activity instance ID.
     * @param int $userid Owner ID.
     * @return \core\lock\lock Acquired lock; caller must release it.
     */
    public static function lock(int $activityid, int $userid): \core\lock\lock {
        $factory = \core\lock\lock_config::get_lock_factory('mod_aicoach');
        $lock = $factory->get_lock($activityid . ':' . $userid, 2);
        if (!$lock) {
            throw new \moodle_exception('sessionbusy', 'mod_aicoach');
        }
        return $lock;
    }

    /**
     * Return the authenticated learner's attempts, without dialogue data.
     *
     * @param int $cmid Course module ID.
     * @return array Attempts keyed by ID, most recent first.
     */
    public static function listing(int $cmid): array {
        global $DB, $USER;
        $activity = learner_access::activity($cmid);
        return $DB->get_records(
            'aicoach_attempts',
            ['aicoachid' => $activity->id, 'userid' => $USER->id],
            'attemptno DESC',
            'id, attemptno, status, revision, timecreated, timefinished, answered, questioncount'
        );
    }

    /**
     * Start only after the first question succeeds, or return the existing attempt for this key.
     *
     * @param int $cmid Course module ID.
     * @param string $key Idempotency key from the start form.
     * @param ai\text_generator|null $generator Optional test double.
     * @param int $replaceid Explicitly replace this owned active attempt; zero means resume as usual.
     * @param int $revision Expected revision of the attempt being replaced.
     * @return int Attempt ID.
     */
    public static function start(
        int $cmid,
        string $key,
        ?ai\text_generator $generator = null,
        int $replaceid = 0,
        int $revision = 0
    ): int {
        global $DB, $USER;
        $activity = learner_access::activity($cmid);
        beta_access::require_writable();
        if (!preg_match('/\A[a-f0-9]{64}\z/', $key)) {
            throw new \moodle_exception('stalesession', 'mod_aicoach');
        }
        $lock = self::lock((int) $activity->id, (int) $USER->id);
        try {
            $key = hash('sha256', $activity->id . ':' . $USER->id . ':' . $key);
            if ($old = $DB->get_record('aicoach_attempts', ['startkey' => $key])) {
                return (int) $old->id;
            }
            $where = ['aicoachid' => $activity->id, 'userid' => $USER->id];
            $active = $DB->get_record('aicoach_attempts', $where + ['status' => 'active']);
            if ($replaceid && (!$active || (int) $active->id !== $replaceid || (int) $active->revision !== $revision)) {
                throw new \moodle_exception('stalesession', 'mod_aicoach');
            }
            if ($active && !$replaceid) {
                return (int) $active->id;
            }
            $total = $DB->count_records('aicoach_attempts', $where);
            $used = $total - $DB->count_records('aicoach_attempts', $where + ['status' => 'interrupted']);
            if (!attempt_policy::can_start((int) $activity->maxattempts, $used, false)) {
                throw new \moodle_exception('attemptlimit', 'mod_aicoach');
            }
            $snapshot = learner_access::snapshot($cmid);
            $difficulty = progression_policy::next(
                $snapshot['progression'],
                $snapshot['initialdifficulty'],
                $snapshot['initialdifficulty'],
                0,
                $snapshot['questioncount']
            );
            $question = generation_recovery::run(
                $snapshot,
                'question',
                static fn($input) => session_ai::question($input, $difficulty, [], self::generator($generator))
            );
            if ($question === null) {
                throw new \moodle_exception('generationunavailable', 'mod_aicoach');
            }
            // Recheck access/content after the provider call, before storing or displaying its output.
            if ($snapshot['fingerprint'] !== learner_access::snapshot($cmid)['fingerprint']) {
                throw new \moodle_exception('sessionchanged', 'mod_aicoach');
            }
            $transaction = $DB->start_delegated_transaction();
            // Keep the current attempt usable if generation fails. Replace atomically only on success.
            if ($active) {
                self::finish($active, 'abandoned');
            }
            $attempt = (object) ($where + [
                'attemptno' => $total + 1, 'status' => 'active', 'startkey' => $key,
                'fingerprint' => $snapshot['fingerprint'], 'language' => $snapshot['language'],
                'languagelevels' => json_encode([$question['languagelevel']]),
                'questioncount' => $activity->maxquestions, 'maxfollowups' => $snapshot['maxfollowups'],
                'answered' => 0, 'revision' => 0,
                'difficulty' => $difficulty, 'initialdifficulty' => $difficulty,
                'progression' => $snapshot['progression'], 'historymode' => $activity->historymode,
                'retentiondays' => $activity->retentiondays, 'timecreated' => time(), 'timemodified' => time(),
            ]);
            $attempt->id = $DB->insert_record('aicoach_attempts', $attempt);
            self::insert_question($attempt, $question);
            $transaction->allow_commit();
            return (int) $attempt->id;
        } finally {
            $lock->release();
        }
    }

    /**
     * Apply one revision-checked action. Failed feedback leaves the submitted answer available for retry.
     *
     * @param int $cmid Course module ID.
     * @param int $attemptid Attempt ID belonging to the current user.
     * @param int $revision Revision printed in the submitted form.
     * @param string $action answer, retry, next or finish.
     * @param string $answer Learner text for an answer action.
     * @param ai\text_generator|null $generator Optional test double.
     */
    public static function act(
        int $cmid,
        int $attemptid,
        int $revision,
        string $action,
        string $answer = '',
        ?ai\text_generator $generator = null
    ): void {
        global $DB, $USER;
        $attempt = self::owned($cmid, $attemptid);
        beta_access::require_writable();
        $lock = self::lock((int) $attempt->aicoachid, (int) $attempt->userid);
        try {
            $attempt = self::owned($cmid, $attemptid);
            if ($attempt->status !== 'active' || (int) $attempt->revision !== $revision) {
                throw new \moodle_exception('stalesession', 'mod_aicoach');
            }
            if ($action === 'finish') {
                $transaction = $DB->start_delegated_transaction();
                self::finish($attempt, 'abandoned');
                $transaction->allow_commit();
                return;
            }
            if (!\core_ai\manager::get_user_policy_status($USER->id)) {
                throw new \moodle_exception('aipolicyrequired', 'mod_aicoach');
            }
            $snapshot = learner_access::unchanged($cmid, $attempt);
            $turn = self::turn($attempt);
            if ($action === 'next' && $turn->status === 'closed' && $attempt->answered < $attempt->questioncount) {
                self::advance($attempt);
                self::next_question($snapshot, $attempt, self::generator($generator));
                return;
            }
            $dialogue = json_decode($turn->dialogue ?? '[]', true);
            if ($action === 'answer' && $turn->status === 'awaiting') {
                $answer = trim($answer);
                if ($answer === '' || \core_text::strlen($answer) > 4000 || strlen($answer) > 16000) {
                    throw new \moodle_exception('invalidlearneranswer', 'mod_aicoach');
                }
                $dialogue[] = ['question' => $turn->prompt, 'answer' => $answer];
                $turn->dialogue = json_encode($dialogue, JSON_UNESCAPED_UNICODE);
                $turn->status = 'retry';
                $turn->timemodified = time();
                $transaction = $DB->start_delegated_transaction();
                $DB->update_record('aicoach_turns', $turn);
                self::advance($attempt);
                $transaction->allow_commit();
            } else if ($action === 'retry' && $turn->status === 'retry') {
                self::advance($attempt);
            } else {
                throw new \moodle_exception('stalesession', 'mod_aicoach');
            }
            $question = json_decode($turn->questiondata, true);
            $result = generation_recovery::run(
                $snapshot,
                'analysis',
                static fn($input) => session_ai::coach($input, $question, $dialogue, self::generator($generator))
            );
            learner_access::unchanged($cmid, $attempt);
            if ($result === null) {
                // A failed assessment is never attributed to the learner. Move on without requiring another submission.
                $turn->assessment = 'notassessed';
                $turn->feedback = null;
                $turn->status = 'closed';
                $turn->timemodified = time();
                $attempt->answered++;
                $transaction = $DB->start_delegated_transaction();
                $DB->update_record('aicoach_turns', $turn);
                if ($attempt->answered >= $attempt->questioncount) {
                    self::finish($attempt, 'interrupted');
                } else {
                    self::advance($attempt);
                }
                $transaction->allow_commit();
                if ($attempt->status === 'active') {
                    self::next_question($snapshot, $attempt, self::generator($generator));
                }
                return;
            }
            self::record_language_level($attempt, $result['languagelevel']);
            $dialogue[count($dialogue) - 1]['reflection'] = $result['reflection'];
            $dialogue[count($dialogue) - 1]['move'] = $result['move'];
            $dialogue[count($dialogue) - 1]['languagelevel'] = $result['languagelevel'];
            $turn->dialogue = json_encode($dialogue, JSON_UNESCAPED_UNICODE);
            $turn->feedback = json_encode($result, JSON_UNESCAPED_UNICODE);
            if ($result['move'] === 'clarify') {
                // Clarifying an incomplete scenario does not assess or spend a pedagogical follow-up.
                $turn->status = 'awaiting';
                $turn->prompt = $result['question'];
            } else {
                $turn->assessment = $result['assessment'];
                $turn->assisted = (int) ($turn->relances > 0);
                if ($result['assessment'] === 'correct' || $turn->relances >= $attempt->maxfollowups) {
                    $turn->status = 'closed';
                    $attempt->answered++;
                } else {
                    $turn->status = 'awaiting';
                    $turn->prompt = $result['question'];
                    $turn->relances++;
                }
            }
            $turn->timemodified = time();
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record('aicoach_turns', $turn);
            if ($attempt->answered >= $attempt->questioncount) {
                self::finish($attempt, 'completed');
            } else {
                self::advance($attempt);
            }
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
    }

    /**
     * Read learner-visible fields; the prepared explanation appears only after exhausted unsuccessful coaching.
     *
     * @param int $cmid Course module ID.
     * @param int $attemptid Attempt ID.
     * @return array Safe presentation data.
     */
    public static function view(int $cmid, int $attemptid): array {
        global $DB, $SESSION;
        $attempt = self::owned($cmid, $attemptid);
        learner_access::unchanged($cmid, $attempt);
        $data = [
            'id' => $attempt->id, 'attemptno' => $attempt->attemptno, 'status' => $attempt->status,
            'coachname' => coach_identity::name((int) $attempt->aicoachid),
            'revision' => $attempt->revision, 'questioncount' => $attempt->questioncount, 'answered' => $attempt->answered,
        ];
        $data['turns'] = [];
        $showmarkers = !empty($DB->get_field('aicoach', 'teachingmarkers', ['id' => $attempt->aicoachid]))
            && has_capability('mod/aicoach:viewreports', \context_module::instance($cmid));
        $turns = array_values($DB->get_records('aicoach_turns', ['attemptid' => $attempt->id], 'position'));
        foreach ($turns as $index => $turn) {
            $visible = self::visible_turn($turn);
            if ($showmarkers) {
                $question = json_decode($turn->questiondata, true);
                $visible['teaching'] = [
                    'difficulty' => (int) $turn->difficulty, 'languagelevel' => $question['languagelevel'] ?? null,
                    'transition' => self::teaching_transition($attempt, $turns, $index),
                ];
            }
            foreach ($visible['dialogue'] as &$exchange) {
                if (!$showmarkers) {
                    unset($exchange['languagelevel']);
                }
            }
            unset($exchange);
            $data['turns'][] = $visible;
        }
        if ($attempt->status !== 'active') {
            $temporary = $SESSION->aicoachsummary[$attemptid] ?? [];
            $data['summary'] = json_decode($attempt->summary ?? '[]', true) ?? [];
            if (!$data['summary'] && ($temporary['time'] ?? 0) >= time() - 900) {
                $data['summary'] = $temporary['summary'];
            } else if (($temporary['time'] ?? 0) < time() - 900) {
                unset($SESSION->aicoachsummary[$attemptid]);
            }
            foreach ($data['summary'] as &$item) {
                if ($showmarkers && isset($item['difficulty'])) {
                    $item['teaching'] = [
                        'difficulty' => (int) $item['difficulty'], 'languagelevel' => $item['languagelevel'] ?? null,
                        'transition' => $item['transition'] ?? [],
                    ];
                }
                unset($item['languagelevel'], $item['transition']);
            }
            unset($item);
            return $data;
        }
        if (!$data['turns']) {
            throw new \moodle_exception('stalesession', 'mod_aicoach');
        }
        $data['turn'] = end($data['turns']);
        return $data;
    }

    /**
     * Whitelist one turn for the conversation; private answer and evidence remain server-side.
     *
     * @param \stdClass $turn Stored turn.
     * @return array Presentation data only.
     */
    private static function visible_turn(\stdClass $turn): array {
        $question = json_decode($turn->questiondata, true);
        return [
            'position' => $turn->position, 'status' => $turn->status, 'question' => $question['question'],
            'prompt' => $turn->prompt, 'dialogue' => json_decode($turn->dialogue ?? '[]', true),
            'relances' => $turn->relances, 'outcome' => self::outcome($turn),
            'reflection' => json_decode($turn->feedback ?? '[]', true)['reflection'] ?? '',
            'explanation' => $turn->status === 'closed' && self::outcome($turn) === 'review' ? $question['answer'] : '',
            'sourcetitle' => $question['title'], 'sourceurl' => $question['url'],
        ];
    }

    /**
     * Fetch an attempt only after checking the activity and authenticated owner.
     *
     * @param int $cmid Course module ID.
     * @param int $attemptid Attempt ID.
     * @return \stdClass Owned attempt.
     */
    private static function owned(int $cmid, int $attemptid): \stdClass {
        global $DB, $USER;
        $activity = learner_access::activity($cmid);
        return $DB->get_record('aicoach_attempts', [
            'id' => $attemptid, 'aicoachid' => $activity->id, 'userid' => $USER->id,
        ], '*', MUST_EXIST);
    }

    /**
     * Get the latest root question, including its private working data.
     *
     * @param \stdClass $attempt Owned attempt.
     * @return \stdClass Latest question record.
     */
    private static function turn(\stdClass $attempt): \stdClass {
        global $DB;
        $turns = $DB->get_records('aicoach_turns', ['attemptid' => $attempt->id], 'position DESC', '*', 0, 1);
        if (!$turns) {
            throw new \moodle_exception('stalesession', 'mod_aicoach');
        }
        return reset($turns);
    }

    /**
     * Store a new root question once its native generation succeeded.
     *
     * @param \stdClass $attempt Current attempt.
     * @param array $question Validated question with private answer.
     */
    private static function insert_question(\stdClass $attempt, array $question): void {
        global $DB;
        $DB->insert_record('aicoach_turns', (object) [
            'attemptid' => $attempt->id, 'position' => $attempt->answered + 1, 'difficulty' => $attempt->difficulty,
            'questiondata' => json_encode($question, JSON_UNESCAPED_UNICODE), 'dialogue' => '[]',
            'prompt' => $question['question'], 'status' => 'awaiting', 'timecreated' => time(), 'timemodified' => time(),
        ]);
    }

    /**
     * Replace rejected questions within the current action, or finish without charging the attempt quota.
     *
     * @param array $snapshot Authorised sources and settings.
     * @param \stdClass $attempt Owned active attempt.
     * @param ai\text_generator $generator Native adapter or test double.
     */
    private static function next_question(array $snapshot, \stdClass $attempt, ai\text_generator $generator): void {
        global $DB;
        $previous = [];
        $usedsources = [];
        $turns = $DB->get_records('aicoach_turns', ['attemptid' => $attempt->id], 'position');
        foreach ($turns as $old) {
            $question = json_decode($old->questiondata, true);
            $previous[] = $question['question'];
            $usedsources[] = $question['sourceid'];
        }
        $difficulty = self::next_difficulty($attempt, $turns);
        $question = generation_recovery::run(
            $snapshot,
            'question',
            static fn($input) => session_ai::question($input, $difficulty, $previous, $generator, $usedsources)
        );
        learner_access::unchanged($snapshot['cmid'], $attempt);
        $transaction = $DB->start_delegated_transaction();
        if ($question === null) {
            self::finish($attempt, 'interrupted');
        } else {
            // Commit the new level only alongside an accepted question, never for a rejected generation.
            $attempt->difficulty = $difficulty;
            self::record_language_level($attempt, $question['languagelevel']);
            self::insert_question($attempt, $question);
            $DB->update_record('aicoach_attempts', $attempt);
        }
        $transaction->allow_commit();
    }

    /**
     * Use completed root questions at the current level, never individual follow-up replies.
     *
     * A level change or an unassessed question breaks the success streak. Technical failures therefore
     * keep the current level and cannot reapply an earlier failure or reuse successes from another level.
     *
     * @param \stdClass $attempt Current attempt.
     * @param array $turns Stored root questions in chronological order.
     * @return int Difficulty proposed for the next root question.
     */
    private static function next_difficulty(\stdClass $attempt, array $turns): int {
        $evidence = [];
        foreach (array_reverse($turns) as $turn) {
            if (
                (int) $turn->difficulty !== (int) $attempt->difficulty || $turn->status !== 'closed'
                || !in_array($turn->assessment, ['correct', 'partial', 'incorrect'], true)
            ) {
                break;
            }
            array_unshift($evidence, ['correct' => $turn->assessment === 'correct', 'assisted' => (bool) $turn->assisted]);
            if (count($evidence) === 2) {
                break;
            }
        }
        return progression_policy::next(
            $attempt->progression,
            (int) $attempt->initialdifficulty,
            (int) $attempt->difficulty,
            (int) $attempt->answered,
            (int) $attempt->questioncount,
            $evidence
        );
    }

    /**
     * Explain the real transition, distinguishing a pending proposal from an accepted next question.
     *
     * @param \stdClass $attempt Attempt settings and status.
     * @param array $turns Chronological stored turns, indexed from zero.
     * @param int $index Current turn index.
     * @return array Numeric metadata; no generated text or private answer.
     */
    private static function teaching_transition(\stdClass $attempt, array $turns, int $index): array {
        $turn = $turns[$index];
        $data = ['mode' => $attempt->progression, 'current' => (int) $turn->difficulty];
        if ($turn->status !== 'closed') {
            return $data + ['state' => 'pending'];
        }
        if (isset($turns[$index + 1])) {
            return $data + ['state' => 'applied', 'next' => (int) $turns[$index + 1]->difficulty];
        }
        if ($attempt->status !== 'active' || (int) $turn->position >= (int) $attempt->questioncount) {
            return $data + ['state' => 'end'];
        }
        $atturn = clone $attempt;
        $atturn->difficulty = $turn->difficulty;
        $atturn->answered = (int) $turn->position;
        return $data + [
            'state' => 'planned', 'next' => self::next_difficulty($atturn, array_slice($turns, 0, $index + 1)),
        ];
    }

    /**
     * Retain each language level actually used by a validated generation, including an unknown legacy period.
     *
     * @param \stdClass $attempt Mutable attempt saved by advance().
     * @param int $level Applied wording level.
     */
    private static function record_language_level(\stdClass $attempt, int $level): void {
        $levels = json_decode($attempt->languagelevels ?? 'null', true) ?? [null];
        if (!in_array($level, $levels, true)) {
            $levels[] = $level;
        }
        $attempt->languagelevels = json_encode($levels);
    }

    /**
     * Invalidate previously printed action forms without storing their tokens.
     *
     * @param \stdClass $attempt Mutable attempt record.
     */
    private static function advance(\stdClass $attempt): void {
        global $DB;
        $attempt->revision++;
        $attempt->timemodified = time();
        $DB->update_record('aicoach_attempts', $attempt);
    }

    /**
     * Map observed performance to a non-certifying, assistance-aware outcome.
     *
     * @param \stdClass $turn Stored root question.
     * @return string Fixed outcome identifier.
     */
    private static function outcome(\stdClass $turn): string {
        if (!$turn->assessment || $turn->assessment === 'notassessed') {
            return 'notassessed';
        }
        if ($turn->assessment === 'correct') {
            return $turn->assisted ? 'assisted' : 'independent';
        }
        return 'review';
    }

    /**
     * Finish with a deterministic summary and apply the activity's retention policy.
     *
     * @param \stdClass $attempt Mutable owned attempt.
     * @param string $status completed, abandoned or interrupted by invalid AI generations.
     */
    private static function finish(\stdClass $attempt, string $status): void {
        global $DB, $SESSION;
        $summary = [];
        $attempt->status = $status;
        $turns = array_values($DB->get_records('aicoach_turns', ['attemptid' => $attempt->id], 'position'));
        foreach ($turns as $index => $turn) {
            $question = json_decode($turn->questiondata, true);
            $summary[] = [
                'question' => $question['question'], 'outcome' => self::outcome($turn),
                'difficulty' => (int) $turn->difficulty, 'languagelevel' => $question['languagelevel'] ?? null,
                'transition' => self::teaching_transition($attempt, $turns, $index),
                'reflection' => json_decode($turn->feedback ?? '[]', true)['reflection'] ?? '',
                'explanation' => $turn->status === 'closed' && self::outcome($turn) === 'review' ? $question['answer'] : '',
                'sourceid' => $question['sourceid'], 'sourcetitle' => $question['title'], 'sourceurl' => $question['url'],
            ];
        }
        $attempt->status = $status;
        $attempt->timefinished = time();
        $attempt->summary = $attempt->historymode === 'none' ? null : json_encode($summary, JSON_UNESCAPED_UNICODE);
        self::advance($attempt);
        if ($attempt->historymode !== 'full') {
            $DB->delete_records('aicoach_turns', ['attemptid' => $attempt->id]);
        }
        if ($attempt->historymode === 'none') {
            $SESSION->aicoachsummary = array_slice($SESSION->aicoachsummary ?? [], -4, null, true);
            $SESSION->aicoachsummary[$attempt->id] = ['time' => time(), 'summary' => $summary];
        }
        if ($status === 'completed') {
            self::update_completion($attempt);
        }
    }

    /**
     * Ask Moodle to recalculate participation completion from the persisted attempt metadata.
     *
     * @param \stdClass $attempt Finished attempt; called inside the finishing transaction.
     */
    private static function update_completion(\stdClass $attempt): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $record = get_coursemodule_from_instance('aicoach', $attempt->aicoachid, 0, false, MUST_EXIST);
        $cm = get_fast_modinfo($record->course, $attempt->userid)->get_cm($record->id);
        $completion = new \completion_info(get_course($cm->course));
        if (
            $completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC
            && !empty($cm->customdata['customcompletionrules']['completionattempt'])
        ) {
            $completion->update_state($cm, COMPLETION_COMPLETE, (int) $attempt->userid);
        }
    }

    /**
     * Resolve the native generator without introducing a provider-specific dependency.
     *
     * @param ai\text_generator|null $generator Optional test double.
     * @return ai\text_generator Generator.
     */
    private static function generator(?ai\text_generator $generator): ai\text_generator {
        return $generator ?? new ai\moodle_text_generator();
    }
}
