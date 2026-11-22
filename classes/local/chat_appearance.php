<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Chat colour presets and administrator-authored CSS served as a separate stylesheet.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
final class chat_appearance {
    /**
     * Build four institutional colour presets scoped to the conversation.
     *
     * @return array Preset name to editable CSS source.
     */
    public static function presets(): array {
        $colours = [
            'green' => ['#075e54', '#087467', '#d9fdd3', '#efece4'],
            'blue' => ['#174b7a', '#1b5c96', '#e3effb', '#edf2f7'],
            'burgundy' => ['#70263f', '#8a2e4e', '#f9e6ed', '#f5edf0'],
            'purple' => ['#55347b', '#684196', '#eee5fb', '#f1edf6'],
        ];
        $presets = [];
        foreach ($colours as $name => [$primary, $button, $bubble, $background]) {
            $root = '#aicoach-chat-root';
            $presets[$name] = $root . " .aicoach-chat-header { background: $primary; color: #fff; }\n"
                . $root . " .aicoach-chat-title, $root .aicoach-chat-progress { color: #fff; }\n"
                . $root . " .aicoach-chat-thread { background-color: $background; }\n"
                . $root . " .aicoach-message-learner { background: $bubble; border-color: $bubble; }\n"
                . $root . " .aicoach-message-author, $root .aicoach-message-source { color: $primary; }\n"
                . $root . " .aicoach-message-marker { background: $bubble; color: $primary; }\n"
                . $root . " .aicoach-message-result { border-left-color: $primary; color: #334155; }\n"
                . $root . " .aicoach-send { background: $button; border-color: $button; color: #fff; }\n"
                . $root . " .aicoach-send:hover { background: $primary; border-color: $primary; color: #fff; }\n";
        }
        return $presets;
    }

    /**
     * Read the selected preset or the custom CSS without interpreting it as HTML or executable PHP.
     *
     * @return string Stylesheet content.
     */
    public static function css(): string {
        $presets = self::presets();
        $style = get_config('mod_aicoach', 'chatstyle');
        if ($style === 'custom') {
            $css = get_config('mod_aicoach', 'chatcss');
            return $css === false ? $presets['green'] : $css;
        }
        return $presets[$style ?: 'green'] ?? $presets['green'];
    }
}
