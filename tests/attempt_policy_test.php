<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

namespace mod_aicoach;

use mod_aicoach\local\attempt_policy;

/**
 * Attempt quota tests.
 *
 * @covers \mod_aicoach\local\attempt_policy
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
