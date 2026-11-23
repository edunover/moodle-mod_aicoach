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

use mod_aicoach\local\learner_access;
use mod_aicoach\local\question_preview;
use mod_aicoach\local\resource_file;
use mod_aicoach\local\source_catalog;
use mod_aicoach\local\source_material;
use mod_aicoach\local\source_selection;
use mod_aicoach\tests\office_fixture;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/fixtures/office_fixture.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\office_source::class)]
/**
 * Combined glossary and Office selection through teacher and learner entry points.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\office_source
 */
final class office_source_test extends \advanced_testcase {
    /**
     * Deposit a local main file, replacing the generator's placeholder file.
     *
     * @param \stdClass $resource Resource.
     * @param bool $word DOCX or PPTX.
     * @param string $bytes File bytes.
     */
    private function upload(\stdClass $resource, bool $word, string $bytes): void {
        $fs = get_file_storage();
        $context = \context_module::instance($resource->cmid);
        $fs->delete_area_files($context->id, 'mod_resource', 'content');
        $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_resource', 'filearea' => 'content', 'itemid' => 0,
            'filepath' => '/', 'filename' => $word ? 'cours.docx' : 'cours.pptx', 'sortorder' => 1,
            'mimetype' => $word ? resource_file::DOCX : resource_file::PPTX,
        ], $bytes);
    }

    /**
     * Mix individual approved entries, Word tables and slide text; repeat access checks as a student.
     */
    public function test_mixed_stealth_sources_and_citations(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('allowstealth', 1);
        $g = $this->getDataGenerator();
        $course = $g->create_course(['format' => 'topics']);
        $fields = ['course' => $course->id];
        $coach = $g->create_module('aicoach', $fields);
        $glossary = $g->create_module('glossary', $fields);
        $word = $g->create_module('resource', $fields);
        $slides = $g->create_module('resource', $fields);
        foreach ([$glossary, $word, $slides] as $module) {
            $DB->set_field('course_modules', 'visibleoncoursepage', 0, ['id' => $module->cmid]);
        }
        rebuild_course_cache($course->id, true);
        $gg = $g->get_plugin_generator('mod_glossary');
        $entry = $gg->create_content($glossary, ['concept' => 'Fusion', 'definition' => 'Passage à l’état liquide.']);
        $other = $gg->create_content($glossary, ['concept' => 'Condensation']);
        $draft = $gg->create_content($glossary, ['approved' => 0]);
        $this->upload($word, true, office_fixture::make(true));
        $this->upload($slides, false, office_fixture::make(false));
        $catalog = source_catalog::list_for_teacher($course->id);
        $this->assertArrayNotHasKey('e' . $draft->id, $catalog[$glossary->cmid]['entries']);
        $PAGE->set_context(\context_module::instance($coach->cmid));
        $PAGE->set_url('/mod/aicoach/prepare.php', ['id' => $coach->cmid]);
        $keys = [source_selection::key($glossary->cmid, 'e' . $entry->id), $word->cmid, $slides->cmid];
        \mod_aicoach\form\sources::mock_submit([
            'id' => $coach->cmid, 'objectives' => 'Les états de la matière', 'sources' => array_fill_keys($keys, 1),
        ]);
        $form = new \mod_aicoach\form\sources(null, [
            'cmid' => $coach->cmid, 'catalog' => $catalog, 'sectionnames' => [0 => 'General'],
        ]);
        $dom = new \DOMDocument();
        $dom->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        $marker = get_string('sourcestealth', 'mod_aicoach');
        $summary = $xpath->query('//details[@id="aicoach-glossary-' . $glossary->cmid . '"]/summary')->item(0);
        $this->assertStringContainsString($marker, $summary->textContent);
        foreach ([$word, $slides] as $filemodule) {
            $checkbox = '//input[@type="checkbox" and @name="sources[' . $filemodule->cmid . ']"]';
            $row = $xpath->query($checkbox . '/ancestor::div[contains(concat(" ", @class, " "), " fitem ")][1]')->item(0);
            $this->assertNotNull($row);
            $this->assertStringContainsString($marker, $row->textContent);
        }
        $data = $form->get_data();
        $this->assertNotNull($data);
        source_selection::save($coach->cmid, array_keys(array_filter($data->sources)), $data->objectives);
        $teacher = question_preview::snapshot($coach->cmid);
        $sources = $teacher['passages'];
        $this->assertCount(3, $sources);
        $this->assertArrayNotHasKey('cm' . $glossary->cmid . 'e' . $other->id, $sources);
        $gloss = $sources['cm' . $glossary->cmid . 'e' . $entry->id];
        $this->assertStringContainsString('Fusion', $gloss['text']);
        $this->assertStringEndsWith('/mod/glossary/showentry.php?eid=' . $entry->id, $gloss['url']);
        $this->assertSame("Équilibre\nTempérature\n18 °C", $sources['cm' . $word->cmid . 'w']['text']);
        $slide = $sources['cm' . $slides->cmid . 's1'];
        $this->assertSame('Évaporation', $slide['text']);
        $this->assertStringEndsWith(get_string('officeslide', 'mod_aicoach', 1) . ' — Évaporation', $slide['title']);
        $this->assertSame('2', $slide['emptyslides']);
        $this->assertStringEndsWith('/mod/resource/view.php?id=' . $slides->cmid, $slide['url']);
        foreach ($sources as $id => $passage) {
            $response = json_encode([
                'question' => 'Quel terme figure dans cette source ?', 'answer' => $passage['text'],
                'sourceid' => $id, 'quote' => $passage['text'],
            ]);
            $citation = question_preview::parse($response, $sources);
            $this->assertSame($passage['url'], $citation['url']);
            $this->assertSame($passage['title'], $citation['title']);
        }
        $student = $g->create_user();
        $g->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        foreach ([$glossary, $word, $slides] as $module) {
            $cm = get_fast_modinfo($course)->get_cm($module->cmid);
            $this->assertTrue($cm->uservisible);
            $this->assertFalse($cm->is_visible_on_course_page());
        }
        $this->assertSame($sources, learner_access::snapshot($coach->cmid)['passages']);
        $this->setAdminUser();
        $this->upload($word, true, office_fixture::make(true, '<w:p><w:r><w:t>Révision</w:t></w:r></w:p>'));
        $this->assertNotSame($teacher['fingerprint'], question_preview::snapshot($coach->cmid)['fingerprint']);
        $DB->set_field('glossary_entries', 'approved', 0, ['id' => $entry->id]);
        $this->setUser($student);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('glossaryunavailable', 'mod_aicoach'));
        learner_access::snapshot($coach->cmid);
    }

    /**
     * An image-only, damaged or excessively large document produces a preparation error.
     */
    public function test_office_read_errors(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $resource = $g->create_module('resource', ['course' => $course->id]);
        $cases = [
            [true, office_fixture::make(true, '<w:p><w:r><w:drawing/></w:r></w:p>'), 'officenotext'],
            [false, office_fixture::make(false, '<p:pic/>'), 'officenotext'],
            [true, 'damaged package', 'officeunreadable'],
            [true, office_fixture::make(true, str_repeat(' ', 4200000)), 'officetoolarge'],
        ];
        foreach ($cases as [$word, $file, $error]) {
            $this->upload($resource, $word, $file);
            try {
                source_material::extract($course->id, [$resource->cmid]);
                $this->fail('Unexpected extraction success.');
            } catch (\moodle_exception $e) {
                $this->assertSame($error, $e->errorcode);
            }
        }
    }
}
