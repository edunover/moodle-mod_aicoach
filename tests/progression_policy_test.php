<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach;

use mod_aicoach\local\progression_policy;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\progression_policy::class)]
/**
 * Difficulty progression tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 * @covers     \mod_aicoach\local\progression_policy
 */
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
