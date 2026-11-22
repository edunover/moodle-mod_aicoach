<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Apply Moodle's HTTP policy and keep public learning sources off internal networks.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
final class public_url_security extends \core\files\curl_security_helper {
    /**
     * Augment the site's deny list; the native helper checks and pins the resolved addresses.
     *
     * @return array Address ranges and site rules.
     */
    protected function get_blocked_hosts(): array {
        return array_merge(parent::get_blocked_hosts(), [
            '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
            '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24',
            '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4', '::/3', '4000::/2', '8000::/1', '2001::/23',
            '2001:db8::/32', '2002::/16',
        ]);
    }
}
