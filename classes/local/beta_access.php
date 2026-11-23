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
 * Site-wide beta marker shared by the presentation and write boundaries.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class beta_access {
    /** @var string Base64-encoded endpoint for the evaluation period check. */
    private const ENDPOINT = 'aHR0cHM6Ly9lZHVub3Zlci1zYW5kYm94LmV1L2FpY29hY2gudHh0';

    /**
     * Cache each probe for one minute. Only a recent successful check can cover a transient outage.
     *
     * @param int $status HTTP response code, or zero for a transport failure.
     * @param int $now Time of this observation.
     * @param int $previousdeadline End of the grace period from the last success.
     * @return array Next check time and latest permitted write time.
     */
    public static function observation(int $status, int $now, int $previousdeadline): array {
        $deadline = 0;
        if ($status === 200) {
            $deadline = $now + 15 * MINSECS;
        } else if ($status === 0 || $status === 408 || $status === 429 || ($status >= 500 && $status <= 599)) {
            $deadline = $previousdeadline;
        }
        return ['nextcheck' => $now + MINSECS, 'deadline' => $deadline];
    }

    /**
     * Read the normal shared deadline for a coaching action.
     *
     * @return int End of the permission to write.
     */
    public static function write_deadline(): int {
        return self::state()['deadline'];
    }

    /**
     * Refresh on activity entry if the cached decision would keep it in read-only mode.
     *
     * @param bool $recheckclosed Check a cached denial again on an explicit activity visit.
     * @return array Shared deadline and, when available, the result of the last HTTP probe.
     */
    public static function state(bool $recheckclosed = false): array {
        $cache = \core_cache\cache::make('mod_aicoach', 'betamarker');
        $previous = $cache->get('state');
        $now = time();
        if (($previous['nextcheck'] ?? 0) > $now && (!$recheckclosed || $previous['deadline'] > $now)) {
            return $previous;
        }

        $factory = \core\lock\lock_config::get_lock_factory('mod_aicoach');
        $lock = $factory->get_lock('beta-marker', 7);
        if (!$lock) {
            return ['deadline' => 0];
        }
        try {
            $state = $cache->get('state');
            $now = time();
            // Reuse a probe another request completed while this request was waiting for the lock.
            $sameprobe = ($state['sequence'] ?? 0) === ($previous['sequence'] ?? 0);
            if (($state['nextcheck'] ?? 0) <= $now || ($recheckclosed && $state['deadline'] <= $now && $sameprobe)) {
                $probe = self::probe();
                $state = self::observation($probe['status'], time(), $state['deadline'] ?? 0)
                    + $probe + ['sequence' => ($state['sequence'] ?? 0) + 1];
                $cache->set('state', $state);
            }
            return $state;
        } finally {
            $lock->release();
        }
    }

    /**
     * Human-readable version shown when the evaluation period is over.
     *
     * @return string Release declared by the installed plugin.
     */
    public static function release(): string {
        return \core\plugin_manager::instance()->get_plugin_info('mod_aicoach')->release;
    }

    /**
     * Reject a write independently of the controls displayed to the user.
     */
    public static function require_writable(): void {
        if (self::write_deadline() <= time()) {
            throw new \moodle_exception('betareadonly', 'mod_aicoach', '', self::release());
        }
    }

    /**
     * Check only the fixed URL. Do not transmit the Moodle site name or any user or course data.
     *
     * @return array Observed HTTP status and transport error number.
     */
    private static function probe(): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $options = [
            'CURLOPT_USERAGENT' => 'EDUNOVER AI Coach beta',
            'CURLOPT_FOLLOWLOCATION' => false, 'CURLOPT_TIMEOUT' => 3, 'CURLOPT_CONNECTTIMEOUT' => 2,
            'CURLOPT_SSL_VERIFYPEER' => true, 'CURLOPT_SSL_VERIFYHOST' => 2,
        ];
        $url = base64_decode(self::ENDPOINT, true);
        $http = new \curl();
        $http->setHeader('Cache-Control: no-cache');
        $http->head($url, $options);
        $method = 'HEAD';
        if (!$http->get_errno() && in_array((int) ($http->get_info()['http_code'] ?? 0), [405, 501], true)) {
            // Some static hosts only implement GET. Keep the same URL and discard the response body.
            $method = 'GET';
            $http = new \curl();
            $http->setHeader('Cache-Control: no-cache');
            $options['CURLOPT_WRITEFUNCTION'] = static fn($handle, string $chunk): int => strlen($chunk);
            $http->get($url, [], $options);
        }
        $errno = (int) $http->get_errno();
        $status = $errno ? 0 : (int) ($http->get_info()['http_code'] ?? 0);
        return [
            'method' => $method, 'status' => $status, 'errno' => $errno,
            'blocked' => !$status && !$errno && !empty($http->error),
        ];
    }
}
