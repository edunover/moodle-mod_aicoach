<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach;

use mod_aicoach\local\attempt_policy;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\attempt_policy::class)]
/**
 * Attempt quota tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 * @covers     \mod_aicoach\local\attempt_policy
 */
final class attempt_policy_test extends \basic_testcase {
    /**
     * Test finite and unlimited limits.
     */
    public function test_limits(): void {
        $this->assertTrue(attempt_policy::can_start(3, 2, false));
        $this->assertFalse(attempt_policy::can_start(3, 3, false));
        $this->assertFalse(attempt_policy::can_start(3, 4, false));
        $this->assertTrue(attempt_policy::can_start(0, 999, false));
    }

    /**
     * An active attempt must be resumed.
     */
    public function test_no_parallel_attempt(): void {
        $this->assertFalse(attempt_policy::can_start(0, 0, true));
    }

    /**
     * Reject negative counters.
     */
    public function test_negative_counter(): void {
        $this->expectException(\InvalidArgumentException::class);
        attempt_policy::can_start(3, -1, false);
    }
}
