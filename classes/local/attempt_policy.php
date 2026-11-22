<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Attempt entitlement independent of storage. Atomic persistence is a later milestone.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
final class attempt_policy {
    /**
     * Check whether a learner can start a new attempt.
     *
     * @param int $limit Maximum attempts; zero means unlimited.
     * @param int $used Already started attempts, including abandoned attempts.
     * @param bool $inprogress Whether an existing attempt must be resumed.
     * @return bool Whether a new attempt is permitted.
     */
    public static function can_start(int $limit, int $used, bool $inprogress): bool {
        if ($limit < 0 || $used < 0) {
            throw new \InvalidArgumentException('Attempt counts cannot be negative.');
        }
        return !$inprogress && ($limit === 0 || $used < $limit);
    }
}
