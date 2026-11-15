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

use mod_aicoach\local\attempt_policy;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\attempt_policy::class)]
/**
 * Attempt quota tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
