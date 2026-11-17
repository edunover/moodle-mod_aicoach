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
 * Chat colour presets and administrator-authored CSS served as a separate stylesheet.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
