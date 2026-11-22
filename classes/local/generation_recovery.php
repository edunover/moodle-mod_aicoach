<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Bounded replacement of rejected AI content, with staff notifications outside the learner response.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
