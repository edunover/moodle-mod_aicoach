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
 * Fixed user messages with content-free diagnostics for site developers.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class diagnostic_exception extends \moodle_exception {
    /** @var array Trusted diagnostic metadata, never prompts, replies or provider messages. */
    private array $diagnostics;

    /**
     * Return the fixed rejection identifier for content-free staff notifications.
     *
     * @return string Trusted reason identifier.
     */
    public function reason(): string {
        return $this->diagnostics['reason'];
    }

    /**
     * Attach a precise failure reason without changing the public language string.
     *
     * @param string $errorcode Plugin language string identifier.
     * @param string $reason Fixed diagnostic identifier defined by the caller.
     * @param array $details Measurements and fixed labels only; never untrusted content.
     */
    public function __construct(string $errorcode, string $reason, array $details = []) {
        $this->diagnostics = ['reason' => $reason] + $details;
        // Moodle may append constructor debuginfo to the public message in debug mode.
        // Attach it afterwards so only report() controls disclosure on this page.
        parent::__construct($errorcode, 'mod_aicoach');
        $this->debuginfo = json_encode($this->diagnostics);
    }

    /**
     * Report a caught exception through Moodle, after the page header is rendered.
     *
     * Moodle controls display versus server logging. Only site administrators or
     * users with site configuration permission receive these developer reports.
     * Raw debuginfo from other exceptions and stack arguments are never copied.
     *
     * @param \moodle_exception $exception Caught exception.
     */
    public static function report(\moodle_exception $exception): void {
        global $CFG, $USER;
        if (!debugging('', DEBUG_DEVELOPER) || !has_capability('moodle/site:config', \context_system::instance())) {
            return;
        }
        $report = [
            'component' => 'mod_aicoach',
            'errorcode' => $exception->errorcode,
            'installed_plugin_version' => get_config('mod_aicoach', 'version'),
            'moodle_version' => $CFG->version,
            'php_version' => PHP_VERSION,
        ];
        if ($exception instanceof self) {
            $report += $exception->diagnostics;
        }
        $trace = [['file' => $exception->getFile(), 'line' => $exception->getLine(), 'exception' => get_class($exception)]];
        foreach ($exception->getTrace() as $frame) {
            $trace[] = array_intersect_key($frame, array_flip(['file', 'line', 'class', 'function', 'type']));
        }
        $message = 'mod_aicoach diagnostic: ' . json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $display = !empty($CFG->debugdisplay) || in_array((string) $USER->id, explode(',', $CFG->debugusers ?? ''), true);
        if (!CLI_SCRIPT && !NO_DEBUG_DISPLAY && $display) {
            $message = \html_writer::tag('pre', s($message));
        }
        debugging($message, DEBUG_DEVELOPER, $trace);
    }
}
