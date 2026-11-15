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

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\form\sources::class)]
/**
 * Real Moodle form rendering and source selection validation.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\form\sources
 */
final class sources_form_test extends \advanced_testcase {
    /**
     * Prepare the form context and one Page checkbox.
     *
     * @return array Form custom data and Page ID.
     */
    private function fixture(): array {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $PAGE->set_context(\context_module::instance($activity->cmid));
        $PAGE->set_url('/mod/aicoach/prepare.php', ['id' => $activity->cmid]);
        return [[
            'cmid' => $activity->cmid, 'catalog' => \mod_aicoach\local\source_catalog::list_for_teacher($course->id),
            'sectionnames' => [0 => 'General'],
        ], $page->cmid];
    }

    /**
     * Render native form fields, including a session key and the selected resource.
     */
    public function test_render_and_submit(): void {
        [$custom, $cmid] = $this->fixture();
        \mod_aicoach\form\sources::mock_submit([
            'id' => $custom['cmid'], 'objectives' => 'Comprendre le cours', 'sources' => [$cmid => 1],
        ]);
        $form = new \mod_aicoach\form\sources(null, $custom);
        $data = $form->get_data();
        $this->assertNotFalse($data);
        $this->assertEquals(1, $data->sources[$cmid]);
        $html = $form->render();
        $this->assertStringContainsString('name="sesskey"', $html);
        $this->assertStringContainsString('sources[' . $cmid . ']', $html);
    }

    /**
     * No source selection must produce a form error.
     */
    public function test_empty_selection(): void {
        [$custom] = $this->fixture();
        \mod_aicoach\form\sources::mock_submit(['id' => $custom['cmid'], 'objectives' => 'Comprendre le cours']);
        $form = new \mod_aicoach\form\sources(null, $custom);
        $this->assertNull($form->get_data());
        $this->assertStringContainsString(get_string('selectsources', 'mod_aicoach'), $form->render());
    }
}
