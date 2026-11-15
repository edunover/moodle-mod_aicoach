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

use mod_aicoach\local\progression_policy;

/**
 * Difficulty progression tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\progression_policy
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\progression_policy::class)]
final class progression_policy_test extends \basic_testcase {
    /**
     * Constant mode preserves the configured difficulty.
     */
    public function test_constant(): void {
        $this->assertSame(2, progression_policy::next('constant', 2, 1, 4, 10));
    }

    /**
     * Progressive mode reaches both endpoints.
     */
    public function test_progressive_endpoints(): void {
        $this->assertSame(1, progression_policy::next('progressive', 3, 3, 0, 10));
        $this->assertSame(2, progression_policy::next('progressive', 1, 1, 5, 10));
        $this->assertSame(3, progression_policy::next('progressive', 1, 2, 9, 10));
        $this->assertSame(1, progression_policy::next('progressive', 1, 1, 0, 1));
    }

    /**
     * Independent success is needed to increase difficulty.
     */
    public function test_adaptive_independent_success(): void {
        $evidence = [['correct' => true, 'assisted' => false], ['correct' => true, 'assisted' => false]];
        $this->assertSame(2, progression_policy::next('adaptive', 1, 1, 2, 10, $evidence));
        $this->assertSame(3, progression_policy::next('adaptive', 1, 3, 2, 10, $evidence));
        $evidence[1]['assisted'] = true;
        $this->assertSame(1, progression_policy::next('adaptive', 1, 1, 2, 10, $evidence));
    }

    /**
     * Incorrect responses decrease difficulty within bounds.
     */
    public function test_adaptive_incorrect_response(): void {
        $evidence = [['correct' => false, 'assisted' => false]];
        $this->assertSame(2, progression_policy::next('adaptive', 1, 3, 2, 10, $evidence));
        $this->assertSame(1, progression_policy::next('adaptive', 1, 1, 2, 10, $evidence));
    }

    /**
     * A finished attempt cannot generate another difficulty.
     */
    public function test_finished_session_is_rejected(): void {
        $this->expectException(\InvalidArgumentException::class);
        progression_policy::next('constant', 1, 1, 10, 10);
    }

    /**
     * Model strings are not silently coerced to booleans.
     */
    public function test_malformed_evidence_is_rejected(): void {
        $this->expectException(\InvalidArgumentException::class);
        progression_policy::next('adaptive', 1, 1, 2, 10, [['correct' => 'false', 'assisted' => false]]);
    }
}
