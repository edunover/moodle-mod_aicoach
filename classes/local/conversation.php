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
 * Accessible continuous conversation, built exclusively from learner-visible data.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class conversation {
    /**
     * Explain validation failures at the current stage, with guidance matching site configuration permission.
     *
     * @param \moodle_exception $exception Original exception, retained separately for authorised diagnostics.
     * @param string $stage question, analysis or next, according to the current saved state and action.
     * @return string Plain text to escape when rendering.
     */
    public static function error_message(\moodle_exception $exception, string $stage): string {
        if ($exception->module !== 'mod_aicoach') {
            return $exception->getMessage();
        }
        $message = $exception->getMessage();
        $key = null;
        if (in_array($exception->errorcode, ['invalidaiquote', 'invalidaiquoteshort', 'invalidaisource'], true)) {
            $key = $stage === 'analysis' ? 'chatinvalidanalysisquote' : 'chatinvalidquestionquote';
        } else if ($exception->errorcode === 'invalidairesponse') {
            $key = $stage === 'analysis' ? 'chatinvalidanalysis' : 'chatinvalidquestion';
        } else if ($exception->errorcode === 'ainogroundedquestion') {
            $key = 'chatnogroundedquestion';
        } else if ($exception->errorcode === 'invalidaiquestioncontext') {
            $key = 'chatinvalidquestion';
        }
        if ($key !== null) {
            $help = has_capability('moodle/site:config', \context_system::instance())
                ? 'chatvalidationadminhelp' : 'chatvalidationlearnerhelp';
            $message = get_string($key, 'mod_aicoach') . ' ' . get_string($help, 'mod_aicoach');
        }
        return $stage === 'next' ? get_string('chatnextfailed', 'mod_aicoach', $message) : $message;
    }

    /**
     * Show resume and new-attempt controls, respecting the configured total including abandoned attempts.
     *
     * @param \stdClass $activity Activity settings.
     * @param array $attempts Current user's attempt metadata.
     * @param int $cmid Course module ID.
     * @return string Rendered controls.
     */
    public static function attempt_actions(\stdClass $activity, array $attempts, int $cmid): string {
        global $OUTPUT;
        $active = array_filter($attempts, static fn($attempt) => $attempt->status === 'active');
        $current = $active ? reset($active) : null;
        $used = count(array_filter($attempts, static fn($attempt) => $attempt->status !== 'interrupted'));
        $canstart = attempt_policy::can_start((int) $activity->maxattempts, $used, false);
        return $OUTPUT->render_from_template('mod_aicoach/attempt_actions', [
            'cmid' => $cmid, 'attempt' => $current->id ?? 0, 'revision' => $current->revision ?? 0,
            'sesskey' => sesskey(), 'startkey' => bin2hex(random_bytes(32)),
            'actionurl' => (new \moodle_url('/mod/aicoach/session.php'))->out(false),
            'resumeurl' => $current ? (new \moodle_url('/mod/aicoach/session.php', [
                'id' => $cmid, 'attempt' => $current->id,
            ]))->out(false) : '',
            'canstart' => $canstart, 'limitreached' => !$canstart,
            'replace' => $canstart && $current, 'action' => $current ? 'restart' : 'start',
            'label' => get_string($attempts ? 'newattempt' : 'startattempt', 'mod_aicoach'),
        ]);
    }

    /**
     * Build chronological messages, grouping each reflection with the following question exactly once.
     *
     * @param array $turns Safe turns from sessions::view().
     * @param int $total Number of root questions.
     * @param string $coachname Optional activity-specific coach name.
     * @return array Template messages.
     */
    public static function messages(array $turns, int $total, string $coachname = ''): array {
        $messages = [];
        foreach ($turns as $turn) {
            $prefix = 'turn-' . $turn['position'];
            $messages[] = [
                'key' => $prefix, 'marker' => true,
                'text' => get_string('questionposition', 'mod_aicoach', (object) [
                    'current' => $turn['position'], 'total' => $total,
                ]),
            ];
            $reflection = '';
            $teaching = $turn['teaching'] ?? [];
            $questionmarker = self::question_marker($teaching);
            foreach ($turn['dialogue'] as $index => $exchange) {
                $messages[] = self::bubble(
                    $prefix . '-coach-' . $index,
                    'coach',
                    $reflection,
                    $exchange['question'],
                    $coachname
                ) + ['teachingmarker' => $questionmarker];
                $messages[] = self::bubble($prefix . '-learner-' . $index, 'learner', '', $exchange['answer']);
                $reflection = $exchange['reflection'] ?? '';
                if ($teaching) {
                    $teaching['languagelevel'] = $exchange['languagelevel'] ?? null;
                    $questionmarker = self::question_marker($teaching);
                }
            }
            $question = $turn['status'] === 'awaiting' ? $turn['prompt'] : '';
            if ($reflection !== '' || $question !== '') {
                $messages[] = self::bubble(
                    $prefix . '-coach-' . count($turn['dialogue']),
                    'coach',
                    $reflection,
                    $question,
                    $coachname
                ) + ['teachingmarker' => $question !== '' ? $questionmarker : ''];
            }
            if ($turn['status'] === 'closed') {
                $messages[] = [
                    'key' => $prefix . '-outcome', 'result' => true,
                    'text' => get_string('outcome_' . $turn['outcome'], 'mod_aicoach'),
                    'explanation' => $turn['explanation'] ?? '',
                    'teachingmarker' => self::transition_marker($teaching['transition'] ?? []),
                    'sourceurl' => (new \moodle_url($turn['sourceurl']))->out(false),
                    'sourcetitle' => $turn['sourcetitle'],
                ];
            }
        }
        return $messages;
    }

    /**
     * Translate the saved generation settings, never the activity's current profile.
     *
     * @param array $data Staff-only metadata, empty for learners or disabled markers.
     * @return string Discreet plain text label.
     */
    private static function question_marker(array $data): string {
        if (!$data) {
            return '';
        }
        $level = $data['difficulty'];
        $label = get_string([1 => 'easy', 2 => 'medium', 3 => 'hard'][$level], 'mod_aicoach');
        return get_string('teachingquestion', 'mod_aicoach', (object) [
            'difficulty' => $level . '/3 — ' . $label,
            'language' => language_style::label($data['languagelevel'] ?? null),
        ]);
    }

    /**
     * Describe an applied or proposed change without implying an AI decision or inventing a final question.
     *
     * @param array $data Staff-only transition metadata.
     * @return string Translated plain text, or empty when no decision was recorded.
     */
    private static function transition_marker(array $data): string {
        $state = $data['state'] ?? 'pending';
        if ($state === 'pending') {
            return '';
        }
        if ($state === 'end') {
            return get_string('teachingend', 'mod_aicoach');
        }
        $direction = $data['next'] <=> $data['current'];
        return get_string('teaching' . $state, 'mod_aicoach', (object) [
            'change' => get_string('teachingchange' . [0 => 'same', 1 => 'up', -1 => 'down'][$direction], 'mod_aicoach'),
            'current' => $data['current'], 'next' => $data['next'],
            'mode' => get_string('progression_' . $data['mode'], 'mod_aicoach'),
        ]);
    }

    /**
     * Prepare one bubble without converting its untrusted text to HTML.
     *
     * @param string $key Stable message identifier.
     * @param string $speaker coach or learner.
     * @param string $reflection Optional previous coaching reflection.
     * @param string $text Question or learner response.
     * @param string $coachname Optional activity-specific coach name.
     * @return array Template bubble.
     */
    private static function bubble(
        string $key,
        string $speaker,
        string $reflection,
        string $text,
        string $coachname = ''
    ): array {
        return [
            'key' => $key, 'bubble' => true, 'speaker' => $speaker,
            'author' => $speaker === 'coach' && $coachname !== '' ? $coachname : get_string('chat' . $speaker, 'mod_aicoach'),
            'text' => trim($reflection . ($reflection !== '' && $text !== '' ? "\n\n" : '') . $text),
        ];
    }

    /**
     * Render the chat and ordinary POST forms, also usable without JavaScript.
     *
     * @param array $state Owned presentation state.
     * @param int $cmid Course module identifier.
     * @param string $draft Retain an invalid answer for correction.
     * @param bool $resultsonly Show assessed turns without coaching controls.
     * @return string Escaped Moodle template output.
     */
    public static function render(array $state, int $cmid, string $draft = '', bool $resultsonly = false): string {
        global $OUTPUT;
        $active = $state['status'] === 'active';
        $status = $state['turn']['status'] ?? '';
        $url = new \moodle_url('/mod/aicoach/session.php');
        $coachname = $state['coachname'] ?? get_string('chatcoach', 'mod_aicoach');
        $turns = $state['turns'];
        if ($resultsonly) {
            $turns = array_filter($turns, static fn($turn) => $turn['status'] === 'closed');
        }
        $messages = self::messages($turns, (int) $state['questioncount'], $coachname);
        $data = [
            'messages' => $messages, 'hasmessages' => !empty($messages), 'coachname' => $coachname,
            'cmid' => $cmid, 'attempt' => $state['id'], 'revision' => $state['revision'],
            'sesskey' => sesskey(), 'actionurl' => $url->out(false),
            'active' => $active && !$resultsonly, 'awaiting' => $active && $status === 'awaiting',
            'retry' => $active && $status === 'retry', 'next' => $active && $status === 'closed',
            'draft' => $draft, 'finished' => !$active,
            'interrupted' => $state['status'] === 'interrupted',
            'progress' => $active ? get_string('questionposition', 'mod_aicoach', (object) [
                'current' => $state['turn']['position'], 'total' => $state['questioncount'],
            ]) : get_string('status_' . $state['status'], 'mod_aicoach'),
            'summary' => [], 'nosummary' => !$active && empty($state['summary']),
            'attemptsurl' => (new \moodle_url($url, ['id' => $cmid, 'results' => (int) $resultsonly]))->out(false),
        ];
        foreach ($state['summary'] ?? [] as $item) {
            $data['summary'][] = [
                'questionmarker' => self::question_marker($item['teaching'] ?? []),
                'transitionmarker' => self::transition_marker($item['teaching']['transition'] ?? []),
                'question' => $item['question'], 'outcome' => get_string('outcome_' . $item['outcome'], 'mod_aicoach'),
                'reflection' => $messages ? '' : $item['reflection'], 'sourcetitle' => $item['sourcetitle'],
                'explanation' => $messages ? '' : ($item['explanation'] ?? ''),
                'sourceurl' => (new \moodle_url($item['sourceurl']))->out(false),
            ];
        }
        return $OUTPUT->render_from_template('mod_aicoach/conversation', $data);
    }
}
