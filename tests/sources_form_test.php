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
     * Keep every section and its controls inside the preparation fieldset.
     */
    public function test_sections_are_nested_in_preparation(): void {
        [$custom, $cmid] = $this->fixture();
        $custom['catalog'][99999] = $custom['catalog'][$cmid];
        $custom['catalog'][99999]['cmid'] = 99999;
        $custom['catalog'][99999]['section'] = 1;
        $custom['sectionnames'][1] = 'Second section';
        $form = new \mod_aicoach\form\sources(null, $custom);
        $dom = new \DOMDocument();
        $dom->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        $panels = $xpath->query('//fieldset[@id="id_objectivesheader"]//details');
        $this->assertSame(2, $panels->length);
        foreach ($panels as $panel) {
            $this->assertTrue($panel->hasAttribute('open'));
            $this->assertSame(1, $xpath->query('.//input[@type="checkbox"]', $panel)->length);
        }
        $this->assertSame(0, $xpath->query('//fieldset[starts-with(@id, "id_section_")]')->length);
    }

    /**
     * Follow the course sequence, use each module's real icon and expose visibility in its label.
     */
    public function test_course_outline_and_visibility_badges(): void {
        global $DB;
        [$custom, $pageid] = $this->fixture();
        $page = get_coursemodule_from_id('page', $pageid);
        $course = get_course($page->course);
        $g = $this->getDataGenerator();
        $topic = $g->create_course_section(['course' => $course->id, 'section' => 1]);
        $book = $g->create_module('book', ['course' => $course->id, 'name' => 'Hidden book', 'visible' => 0, 'section' => 1]);
        $forum = $g->create_module('forum', ['course' => $course->id, 'name' => 'Peer discussion']);
        $h5p = $g->create_module('h5pactivity', ['course' => $course->id, 'name' => 'Empty H5P']);
        get_file_storage()->delete_area_files(\context_module::instance($h5p->cmid)->id, 'mod_h5pactivity', 'package');
        // Subsections are optional on Moodle 4.5 sites.
        \core\plugininfo\mod::enable_plugin('subsection', 1);
        $sub = $g->create_module('subsection', ['course' => $course->id, 'name' => 'Case study']);
        $subsection = get_fast_modinfo($course)->get_cm($sub->cmid)->get_delegated_section_info();
        $child = $g->create_module('page', ['course' => $course->id, 'name' => 'Case notes', 'section' => $subsection->section]);
        $last = $g->create_module('page', ['course' => $course->id, 'name' => 'Final reading']);
        $DB->set_field('course_sections', 'visible', 0, ['id' => $topic->id]);
        rebuild_course_cache($course->id, true);
        $custom['catalog'] = \mod_aicoach\local\source_catalog::list_for_teacher($course->id);
        $custom['sectionnames'][1] = 'Hidden topic';
        $form = new \mod_aicoach\form\sources(null, $custom);
        $form->set_data(['sources' => [$child->cmid => 1]]);
        $dom = new \DOMDocument();
        $dom->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        $section = '//details[@id="aicoach-section-0"]';
        $labels = $xpath->query($section . '//input[@type="checkbox" and @name]');
        $this->assertSame(
            ['sources[' . $pageid . ']', 'sources[' . $child->cmid . ']', 'sources[' . $last->cmid . ']'],
            array_map(static fn($node) => $node->getAttribute('name'), iterator_to_array($labels))
        );
        $childbox = $labels->item(1);
        $this->assertTrue($childbox->hasAttribute('checked'));
        $parent = $xpath->query('ancestor::details[1]', $childbox)->item(0);
        $this->assertSame('aicoach-section-' . $subsection->section, $parent->getAttribute('id'));
        $this->assertSame(1, $xpath->query('//details[@id="aicoach-section-' . $subsection->section . '"]')->length);
        $label = $xpath->query('//label[@for="' . $childbox->getAttribute('id') . '"]')->item(0);
        $this->assertStringContainsString('Case notes', $label->textContent);
        $icon = $xpath->query('.//img', $label)->item(0);
        $expectedicon = get_fast_modinfo($course)->get_cm($child->cmid)->get_icon_url()->out(false);
        $this->assertSame($expectedicon, $icon->getAttribute('src'));
        $this->assertSame(get_string('modulename', 'mod_page'), $icon->getAttribute('alt'));
        $heading = $xpath->query('//details[@id="aicoach-section-1"]/summary')->item(0);
        $this->assertStringContainsString(get_string('hiddenfromstudents'), $heading->textContent);
        $bookbox = $xpath->query('//input[@type="checkbox" and @name="sources[' . $book->cmid . ']"]')->item(0);
        $booklabel = $xpath->query('//label[@for="' . $bookbox->getAttribute('id') . '"]')->item(0);
        $this->assertStringContainsString(get_string('hiddenfromstudents'), $booklabel->textContent);
        $unsupported = $xpath->query($section . '//label[input[@disabled] and contains(., "Peer discussion")]')->item(0);
        $forumbadge = $xpath->query('.//span[contains(@class, "aicoach-empty-source-badge")]', $unsupported);
        $this->assertSame(1, $forumbadge->length);
        $this->assertSame(get_string('noforumsources', 'mod_aicoach'), $forumbadge->item(0)->textContent);
        $this->assertSame(0, $xpath->query('//input[@name="sources[' . $forum->cmid . ']"]')->length);
        $h5pbadge = $xpath->query($section . '//label[input[@disabled] and contains(., "Empty H5P")]'
            . '//span[contains(@class, "aicoach-empty-source-badge")]');
        $this->assertSame(1, $h5pbadge->length);
        $this->assertSame(get_string('noh5pactivitysources', 'mod_aicoach'), $h5pbadge->item(0)->textContent);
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
