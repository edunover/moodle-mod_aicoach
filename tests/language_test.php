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

#[\PHPUnit\Framework\Attributes\CoversNothing]
/**
 * All shipped interface translations retain the same nonempty strings and interpolation variables.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class language_test extends \advanced_testcase {
    /**
     * Compare complete French, Dutch and English dictionaries independently of installed Moodle language packs.
     */
    public function test_translation_keys_and_placeholders(): void {
        global $CFG;
        $translations = [];
        foreach (['en', 'fr', 'nl'] as $language) {
            $string = [];
            require($CFG->dirroot . '/mod/aicoach/lang/' . $language . '/aicoach.php');
            $translations[$language] = $string;
        }
        foreach (['fr', 'nl'] as $language) {
            $this->assertSame(array_keys($translations['en']), array_keys($translations[$language]));
            foreach ($translations['en'] as $key => $value) {
                $this->assertNotSame('', trim($translations[$language][$key]));
                preg_match_all('/\{\$a(?:->\w+)?\}/', $value, $expected);
                preg_match_all('/\{\$a(?:->\w+)?\}/', $translations[$language][$key], $actual);
                sort($expected[0]);
                sort($actual[0]);
                $this->assertSame($expected[0], $actual[0], $language . ':' . $key);
            }
        }
    }
}
