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

use mod_aicoach\local\beta_access;

#[\PHPUnit\Framework\Attributes\CoversClass(beta_access::class)]
/**
 * Campaign presence, confirmed absence and bounded network failure handling.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\beta_access
 */
final class beta_access_test extends \advanced_testcase {
    /**
     * A failed probe never extends a positive observation or revives a confirmed denial.
     */
    public function test_marker_transitions(): void {
        $now = 1000;
        $open = beta_access::observation(200, $now, 0);
        $this->assertSame(['nextcheck' => 1060, 'deadline' => 1900], $open);
        foreach ([0, 408, 429, 500, 503] as $status) {
            $this->assertSame(0, beta_access::observation($status, $now, 0)['deadline']);
            $this->assertSame(1900, beta_access::observation($status, 1901, $open['deadline'])['deadline']);
        }
        foreach ([204, 301, 401, 403, 404, 410] as $status) {
            $this->assertSame(0, beta_access::observation($status, 1060, $open['deadline'])['deadline']);
        }
    }

    /**
     * A return visit recovers from a fresh cached 404, including entries written by the previous release.
     */
    public function test_reopening_rechecks_cached_denial(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->libdir . '/filelib.php');
        $cache = \core_cache\cache::make('mod_aicoach', 'betamarker');
        $cache->set('state', beta_access::observation(404, time(), 0));
        $this->assertSame(0, beta_access::write_deadline());
        \curl::mock_response('');
        $reopened = beta_access::state(true);
        $this->assertSame(200, $reopened['status']);
        $this->assertGreaterThan(time(), $reopened['deadline']);
        $this->assertSame($reopened, beta_access::state(true));
        beta_access::require_writable();
    }

    /**
     * An empty marker enables writes, while an expired grace period closes them even during the one-minute cache.
     */
    public function test_empty_file_and_expired_grace(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->libdir . '/filelib.php');
        $cache = \core_cache\cache::make('mod_aicoach', 'betamarker');
        $cache->delete('state');
        \curl::mock_response('');
        $this->assertGreaterThan(time(), beta_access::write_deadline());
        beta_access::require_writable();
        $cache->set('state', ['nextcheck' => time() + 60, 'deadline' => time() - 1]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('betareadonly', 'mod_aicoach', beta_access::release()));
        beta_access::require_writable();
    }
}
