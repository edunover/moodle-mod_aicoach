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

namespace mod_aicoach\local\ai;

use core_ai\aiactions\generate_text;
use core_ai\manager;
use mod_aicoach\local\diagnostic_exception;

/**
 * Native Moodle AI adapter. No provider credentials or HTTP client in this plugin.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class moodle_text_generator implements text_generator {
    /** @var manager AI manager, injectable for offline tests. */
    private manager $manager;

    /**
     * Construct the adapter through Moodle dependency injection for version compatibility.
     *
     * @param manager|null $manager Test double or native manager.
     */
    public function __construct(?manager $manager = null) {
        $this->manager = $manager ?? \core\di::get(manager::class);
    }

    /**
     * Generate text only after authentication, capabilities and native AI policy checks.
     *
     * @param \context_module $context Activity context.
     * @param int $userid Authenticated actor.
     * @param string $prompt Bounded prompt, at most 60000 bytes.
     * @return string Untrusted output; callers must escape it for display.
     */
    public function generate(\context_module $context, int $userid, string $prompt): string {
        global $USER;
        if (!isloggedin() || isguestuser() || (int) $USER->id !== $userid) {
            throw new \moodle_exception('invalidactor', 'mod_aicoach');
        }
        $cm = get_coursemodule_from_id('aicoach', $context->instanceid, 0, false, MUST_EXIST);
        require_login($cm->course, false, $cm);
        require_capability('mod/aicoach:attempt', $context);
        if (!manager::get_user_policy_status($userid)) {
            throw new \moodle_exception('aipolicyrequired', 'mod_aicoach');
        }
        // Newer Moodle versions can disable AI at course/category level.
        if (
            method_exists($this->manager, 'is_action_enabled_in_context')
            && !$this->manager->is_action_enabled_in_context($context, generate_text::class)
        ) {
            throw new \moodle_exception('aidisabled', 'mod_aicoach');
        }
        if (trim($prompt) === '' || strlen($prompt) > 60000) {
            throw new \moodle_exception('invalidprompt', 'mod_aicoach');
        }
        \mod_aicoach\local\beta_access::require_writable();
        $action = new generate_text($context->id, $userid, $prompt);
        try {
            $response = $this->manager->process_action($action);
        } catch (\Exception $exception) {
            throw new diagnostic_exception('aifailed', 'native_manager_exception', [
                'stage' => 'native_generation', 'exception_class' => get_class($exception),
            ]);
        }
        if (!$response->get_success()) {
            $error = self::failure_string($response->get_errorcode(), $response->get_errormessage());
            throw new diagnostic_exception($error, 'native_action_failed', [
                'stage' => 'native_generation', 'native_error_code' => $response->get_errorcode(),
            ]);
        }
        $data = $response->get_response_data();
        $text = $data['generatedcontent'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new diagnostic_exception('aiempty', 'empty_generated_content', [
                'stage' => 'native_generation', 'actual_type' => gettype($text),
                'response_bytes' => is_string($text) ? strlen($text) : 0,
            ]);
        }
        return $text;
    }

    /**
     * Translate provider failures into fixed, actionable messages without disclosing raw details.
     *
     * Moodle may redact upstream details according to its debug configuration. An
     * unexplained 429 can mean either exhausted quota or temporary rate limiting.
     * Never infer an exhausted balance from the status code alone.
     *
     * @param int $code Native response error code.
     * @param string $message Untrusted provider detail, used only for classification.
     * @return string Plugin language string identifier.
     */
    private static function failure_string(int $code, string $message): string {
        $message = strtolower($message);
        if (in_array($code, [402, 429], true)) {
            foreach (['no credits remaining', 'insufficient credits', 'credit balance is too low'] as $indicator) {
                if (str_contains($message, $indicator)) {
                    return 'aicreditexhausted';
                }
            }
            foreach (['insufficient_quota', 'exceeded your current quota'] as $indicator) {
                if (str_contains($message, $indicator)) {
                    return 'aiquotaexhausted';
                }
            }
            if ($code === 402) {
                return 'aipaymentrequired';
            }
            foreach (['rate limit', 'too many requests', 'requests per minute', 'tokens per minute'] as $indicator) {
                if (str_contains($message, $indicator)) {
                    return 'airatelimited';
                }
            }
            return 'aiusagelimit';
        }
        if ($code >= 500 && $code <= 599) {
            return 'aiserviceunavailable';
        }
        return match ($code) {
            -1 => 'ainoprovider',
            400 => 'airequestrejected',
            401 => 'aiauthfailed',
            403 => 'aiaccessdenied',
            404 => 'aiendpointunavailable',
            default => 'aifailed',
        };
    }
}
