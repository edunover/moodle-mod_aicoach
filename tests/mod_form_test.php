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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/aicoach/mod_form.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach_mod_form::class)]
/**
 * Real activity settings form: wording options, defaults and existing values.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach_mod_form
 */
final class mod_form_test extends \advanced_testcase {
    /**
     * The native completion panel offers a checked participation rule and preserves existing unchecked settings.
     */
    public function test_completion_form_default_and_existing_choice(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $PAGE->set_course($course);
        $PAGE->set_context(\context_course::instance($course->id));
        $PAGE->set_url('/course/modedit.php');
        $current = (object) ['course' => $course->id, 'instance' => 0];
        foreach ([null, 0, 1] as $value) {
            $form = new \mod_aicoach_mod_form($current, 0, null, $course);
            $data = clone $current;
            if ($value !== null) {
                $data->completionattempt = $value;
            }
            $form->set_data($data);
            $dom = new \DOMDocument();
            $dom->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
            $xpath = new \DOMXPath($dom);
            $rule = $xpath->query('//input[@type="checkbox" and @name="completionattempt"]')->item(0);
            $this->assertNotNull($rule);
            $this->assertSame($value !== 0, $rule->hasAttribute('checked'));
            $this->assertTrue($form->completion_rule_enabled(['completionattempt' => 1]));
            $this->assertFalse($form->completion_rule_enabled(['completionattempt' => 0]));
            $this->assertFalse($form->completion_rule_enabled([]));
        }
    }

    /**
     * Clearing automatic completion persists zero; locked settings remain absent and bulk suffixes are respected.
     */
    public function test_completion_form_postprocessing(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $PAGE->set_course($course);
        $PAGE->set_context(\context_course::instance($course->id));
        $PAGE->set_url('/course/modedit.php');
        $current = (object) ['course' => $course->id, 'instance' => 0];
        $forms = [new \mod_aicoach_mod_form($current, 0, null, $course)];
        $forms[] = new class ($current, 0, null, $course) extends \mod_aicoach_mod_form {
            /**
             * Simulate a native bulk editor's suffixed field names.
             *
             * @return string Field suffix.
             */
            public function get_suffix(): string {
                return '_bulk';
            }
        };
        foreach ($forms as $form) {
            $suffix = $form->get_suffix();
            $field = 'completionattempt' . $suffix;
            $cases = [
                [1, COMPLETION_TRACKING_AUTOMATIC, 1, 1],
                [1, COMPLETION_TRACKING_AUTOMATIC, null, 0],
                [1, COMPLETION_TRACKING_MANUAL, 1, 0],
                [1, COMPLETION_TRACKING_NONE, 1, 0],
                [0, COMPLETION_TRACKING_AUTOMATIC, null, null],
                [0, COMPLETION_TRACKING_AUTOMATIC, 1, 1],
            ];
            foreach ($cases as [$unlocked, $mode, $value, $expected]) {
                $data = (object) ['completionunlocked' => $unlocked, 'completion' . $suffix => $mode];
                if ($value !== null) {
                    $data->{$field} = $value;
                }
                $form->data_postprocessing($data);
                $this->assertSame($expected, $data->{$field} ?? null);
            }
            $this->assertTrue($form->completion_rule_enabled([$field => 1]));
            $this->assertFalse($form->completion_rule_enabled([$field => 0]));
        }
    }

    /**
     * Four profiles follow the site default for new activities and retain an existing activity's selection.
     */
    public function test_language_level_selector(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('aicoach', [
            'course' => $course->id, 'languagelevel' => 14, 'coachname' => 'Socrate',
        ]);
        $cm = get_coursemodule_from_instance('aicoach', $activity->id);
        $PAGE->set_course($course);
        $PAGE->set_context(\context_course::instance($course->id));
        $PAGE->set_url('/course/modedit.php');
        $cases = [[null, false, '13'], [11, false, '11'], [11, true, '14']];
        foreach ($cases as [$default, $editing, $expected]) {
            if ($default === null) {
                unset_config('defaultlanguagelevel', 'mod_aicoach');
            } else {
                set_config('defaultlanguagelevel', $default, 'mod_aicoach');
            }
            $current = $editing ? clone $activity : (object) ['course' => $course->id];
            $current->instance = $editing ? $activity->id : 0;
            $form = new \mod_aicoach_mod_form($current, 0, $editing ? $cm : null, $course);
            $form->set_data($current);
            $dom = new \DOMDocument();
            $dom->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
            $xpath = new \DOMXPath($dom);
            $name = $xpath->query('//input[@name="coachname"]')->item(0);
            $this->assertNotNull($name);
            $this->assertSame($editing ? 'Socrate' : '', $name->getAttribute('value'));
            $options = $xpath->query('//select[@name="languagelevel"]/option');
            $this->assertSame(4, $options->length);
            foreach ($options as $index => $option) {
                $this->assertSame((string) ($index + 11), $option->getAttribute('value'));
            }
            $selected = $xpath->query('//select[@name="languagelevel"]/option[@selected]');
            $this->assertSame(1, $selected->length);
            $this->assertSame($expected, $selected->item(0)->getAttribute('value'));
            $this->assertSame(3, $xpath->query('//select[@name="difficulty"]/option')->length);
        }
    }
}
