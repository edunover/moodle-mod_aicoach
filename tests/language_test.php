<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach;

#[\PHPUnit\Framework\Attributes\CoversNothing]
/**
 * All shipped interface translations retain the same nonempty strings and interpolation variables.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
