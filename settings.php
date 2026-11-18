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

/**
 * Site defaults for newly created Coach activities.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
global $PAGE;

if ($ADMIN->fulltree) {
    $languagelevels = \mod_aicoach\local\language_style::options();
    $settings->add(new admin_setting_configselect(
        'mod_aicoach/defaultlanguagelevel',
        get_string('defaultlanguagelevel', 'mod_aicoach'),
        get_string('defaultlanguagelevel_desc', 'mod_aicoach'),
        \mod_aicoach\local\configuration::DEFAULT_LANGUAGE_LEVEL,
        $languagelevels
    ));
    $limits = [
        'maxcorpusbytes' => \mod_aicoach\local\source_limits::CORPUS_BYTES,
        'maxsourcepassages' => \mod_aicoach\local\source_limits::PASSAGES,
        'questioncontextbytes' => \mod_aicoach\local\source_limits::CONTEXT_BYTES,
    ];
    foreach ($limits as $name => $values) {
        $options = [];
        foreach ($values as $value) {
            $options[$value] = $name === 'maxsourcepassages' ? (string) $value
                : get_string('sourcebytesoption', 'mod_aicoach', $value);
        }
        $defaults = ['maxcorpusbytes' => 500000, 'maxsourcepassages' => 1000, 'questioncontextbytes' => 16000];
        $settings->add(new admin_setting_configselect(
            'mod_aicoach/' . $name,
            get_string($name, 'mod_aicoach'),
            get_string($name . '_desc', 'mod_aicoach'),
            $defaults[$name],
            $options
        ));
    }
    $chatstyles = [];
    $presets = \mod_aicoach\local\chat_appearance::presets();
    foreach (array_merge(array_keys($presets), ['custom']) as $style) {
        $chatstyles[$style] = get_string('chatstyle_' . $style, 'mod_aicoach');
    }
    $settings->add(new admin_setting_configselect(
        'mod_aicoach/chatstyle',
        get_string('chatstyle', 'mod_aicoach'),
        get_string('chatstyle_desc', 'mod_aicoach'),
        'green',
        $chatstyles
    ));
    $settings->add(new admin_setting_configtextarea(
        'mod_aicoach/chatcss',
        get_string('chatcss', 'mod_aicoach'),
        get_string('chatcss_desc', 'mod_aicoach'),
        $presets['green'],
        PARAM_RAW,
        70,
        16
    ));
    $PAGE->requires->js(new moodle_url('/mod/aicoach/adminstyles.js'));
    $PAGE->requires->js_init_call('M.mod_aicoach.init_chat_styles', [$presets]);
}
