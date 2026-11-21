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
 * Bounded replacement of rejected AI content, with staff notifications outside the learner response.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class generation_recovery {
    /** @var int Maximum provider calls per generation, including the first call. */
    public const MAX_CALLS = 3;

    /**
     * Retry only invalid generated content; provider, access and configuration failures are never retried here.
     *
     * @param array $snapshot Authorised sources and settings.
     * @param string $stage question or analysis.
     * @param callable $generate Operation receiving the current snapshot.
     * @return array|null Validated output, or null after three rejected outputs.
     */
    public static function run(array $snapshot, string $stage, callable $generate): ?array {
        $rejections = 0;
        $contextoffset = 0;
        $reason = '';
        $outcome = 'stopped';
        try {
            for ($call = 0; $call < self::MAX_CALLS; $call++) {
                $current = learner_access::snapshot($snapshot['cmid'], $snapshot['language']);
                if (
                    $current['fingerprint'] !== $snapshot['fingerprint']
                    || $current['maxfollowups'] !== $snapshot['maxfollowups']
                ) {
                    throw new \moodle_exception('sessionchanged', 'mod_aicoach');
                }
                $current['replacement'] = $call > 0;
                $current['replacementreason'] = $reason;
                $current['contextoffset'] = $contextoffset;
                try {
                    $result = $generate($current);
                    $result['languagelevel'] = $current['languagelevel'];
                    $outcome = 'recovered';
                    return $result;
                } catch (\moodle_exception $exception) {
                    $codes = [
                        'invalidaiquote', 'invalidaiquoteshort', 'invalidaisource', 'invalidairesponse',
                        'ainogroundedquestion', 'repeatedquestion', 'invalidaiquestioncontext',
                    ];
                    if ($exception->module !== 'mod_aicoach' || !in_array($exception->errorcode, $codes, true)) {
                        throw $exception;
                    }
                    $rejections++;
                    $reason = $exception instanceof diagnostic_exception ? $exception->reason() : $exception->errorcode;
                    if ($reason !== 'unnamed_subject') {
                        $contextoffset++;
                    }
                }
            }
            $outcome = 'exhausted';
            return null;
        } finally {
            if ($rejections) {
                $task = new \mod_aicoach\task\notify_generation_incident();
                $task->set_component('mod_aicoach');
                $task->set_custom_data((object) [
                    'cmid' => $snapshot['cmid'], 'stage' => $stage, 'rejections' => $rejections,
                    'reason' => $reason, 'outcome' => $outcome, 'time' => time(),
                ]);
                \core\task\manager::queue_adhoc_task($task);
            }
        }
    }
}
