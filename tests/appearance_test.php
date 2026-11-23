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

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\chat_appearance::class)]
/**
 * Chat presets, custom CSS persistence and actual Moodle administration controls.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\chat_appearance
 */
final class appearance_test extends \advanced_testcase {
    /**
     * Presets ignore stale custom text, while Custom restores precisely the stored CSS.
     */
    public function test_presets_and_custom_css(): void {
        $this->resetAfterTest();
        $presets = \mod_aicoach\local\chat_appearance::presets();
        $this->assertSame(['green', 'blue', 'burgundy', 'purple'], array_keys($presets));
        $this->assertCount(4, array_unique($presets));
        $this->assertSame($presets['green'], \mod_aicoach\local\chat_appearance::css());
        $custom = '#aicoach-chat-root .aicoach-chat-header { background: #123456; }';
        set_config('chatcss', $custom, 'mod_aicoach');
        foreach ($presets as $name => $css) {
            set_config('chatstyle', $name, 'mod_aicoach');
            $this->assertSame($css, \mod_aicoach\local\chat_appearance::css());
            foreach (explode("\n", trim($css)) as $rule) {
                $this->assertStringStartsWith('#aicoach-chat-root ', $rule);
            }
        }
        set_config('chatstyle', 'custom', 'mod_aicoach');
        $this->assertSame($custom, \mod_aicoach\local\chat_appearance::css());
        unset_config('chatcss', 'mod_aicoach');
        $this->assertSame($presets['green'], \mod_aicoach\local\chat_appearance::css());
        set_config('chatstyle', 'invalid', 'mod_aicoach');
        $this->assertSame($presets['green'], \mod_aicoach\local\chat_appearance::css());
    }

    /**
     * The native settings form exposes the field names used by the preset editor script.
     */
    public function test_native_administration_controls(): void {
        global $CFG, $PAGE;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/admin/settings.php', ['section' => 'modsettingaicoach']);
        $ADMIN = (object) ['fulltree' => true];
        $settings = new \admin_settingpage('modsettingaicoach', 'AI Coach');
        require($CFG->dirroot . '/mod/aicoach/settings.php');
        $dom = new \DOMDocument();
        $dom->loadHTML($settings->output_html(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(5, $xpath->query('//select[@name="s_mod_aicoach_chatstyle"]/option')->length);
        $this->assertSame(1, $xpath->query('//textarea[@name="s_mod_aicoach_chatcss"]')->length);
    }
}
