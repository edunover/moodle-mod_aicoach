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
     * Build chronological messages, grouping each reflection with the following question exactly once.
     *
     * @param array $turns Safe turns from sessions::view().
     * @param int $total Number of root questions.
     * @return array Template messages.
     */
    public static function messages(array $turns, int $total): array {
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
            foreach ($turn['dialogue'] as $index => $exchange) {
                $messages[] = self::bubble($prefix . '-coach-' . $index, 'coach', $reflection, $exchange['question']);
                $messages[] = self::bubble($prefix . '-learner-' . $index, 'learner', '', $exchange['answer']);
                $reflection = $exchange['reflection'] ?? '';
            }
            $question = $turn['status'] === 'awaiting' ? $turn['prompt'] : '';
            if ($reflection !== '' || $question !== '') {
                $messages[] = self::bubble($prefix . '-coach-' . count($turn['dialogue']), 'coach', $reflection, $question);
            }
            if ($turn['status'] === 'closed') {
                $messages[] = [
                    'key' => $prefix . '-outcome', 'result' => true,
                    'text' => get_string('outcome_' . $turn['outcome'], 'mod_aicoach'),
                    'sourceurl' => (new \moodle_url($turn['sourceurl']))->out(false),
                    'sourcetitle' => $turn['sourcetitle'],
                ];
            }
        }
        return $messages;
    }

    /**
     * Prepare one bubble without converting its untrusted text to HTML.
     *
     * @param string $key Stable message identifier.
     * @param string $speaker coach or learner.
     * @param string $reflection Optional previous coaching reflection.
     * @param string $text Question or learner response.
     * @return array Template bubble.
     */
    private static function bubble(string $key, string $speaker, string $reflection, string $text): array {
        return [
            'key' => $key, 'bubble' => true, 'speaker' => $speaker,
            'author' => get_string('chat' . $speaker, 'mod_aicoach'),
            'text' => trim($reflection . ($reflection !== '' && $text !== '' ? "\n\n" : '') . $text),
        ];
    }

    /**
     * Render the chat and ordinary POST forms, also usable without JavaScript.
     *
     * @param array $state Owned presentation state.
     * @param int $cmid Course module identifier.
     * @param string $draft Retain an invalid answer for correction.
     * @return string Escaped Moodle template output.
     */
    public static function render(array $state, int $cmid, string $draft = ''): string {
        global $OUTPUT;
        $active = $state['status'] === 'active';
        $status = $state['turn']['status'] ?? '';
        $url = new \moodle_url('/mod/aicoach/session.php');
        $messages = self::messages($state['turns'], (int) $state['questioncount']);
        $data = [
            'messages' => $messages, 'hasmessages' => !empty($messages),
            'cmid' => $cmid, 'attempt' => $state['id'], 'revision' => $state['revision'],
            'sesskey' => sesskey(), 'actionurl' => $url->out(false),
            'active' => $active, 'awaiting' => $active && $status === 'awaiting',
            'retry' => $active && $status === 'retry', 'next' => $active && $status === 'closed',
            'draft' => $draft, 'finished' => !$active,
            'progress' => $active ? get_string('questionposition', 'mod_aicoach', (object) [
                'current' => $state['turn']['position'], 'total' => $state['questioncount'],
            ]) : get_string('status_' . $state['status'], 'mod_aicoach'),
            'summary' => [], 'nosummary' => !$active && empty($state['summary']),
            'attemptsurl' => (new \moodle_url($url, ['id' => $cmid]))->out(false),
        ];
        foreach ($state['summary'] ?? [] as $item) {
            $data['summary'][] = [
                'question' => $item['question'], 'outcome' => get_string('outcome_' . $item['outcome'], 'mod_aicoach'),
                'reflection' => $messages ? '' : $item['reflection'], 'sourcetitle' => $item['sourcetitle'],
                'sourceurl' => (new \moodle_url($item['sourceurl']))->out(false),
            ];
        }
        return $OUTPUT->render_from_template('mod_aicoach/conversation', $data);
    }
}
