<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

namespace mod_aicoach\local\ai;

use core_ai\aiactions\generate_text;
use core_ai\manager;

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
        if (method_exists($this->manager, 'is_action_enabled_in_context')
                && !$this->manager->is_action_enabled_in_context($context, generate_text::class)) {
            throw new \moodle_exception('aidisabled', 'mod_aicoach');
        }
        if (trim($prompt) === '' || strlen($prompt) > 60000) {
            throw new \moodle_exception('invalidprompt', 'mod_aicoach');
        }
        $action = new generate_text($context->id, $userid, $prompt);
        try {
            $response = $this->manager->process_action($action);
        } catch (\Exception $exception) {
            throw new \moodle_exception('aifailed', 'mod_aicoach');
        }
        if (!$response->get_success()) {
            // Never expose provider error details, credentials or submitted prompts to the UI.
            throw new \moodle_exception('aifailed', 'mod_aicoach');
        }
        $data = $response->get_response_data();
        $text = $data['generatedcontent'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new \moodle_exception('aiempty', 'mod_aicoach');
        }
        return $text;
    }
}
