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
require_once(__DIR__ . '/fixtures/pdf_fixture.php');

use mod_aicoach\local\pdf_source;
use mod_aicoach\local\source_material;
use mod_aicoach\local\source_selection;
use mod_aicoach\local\source_catalog;
use mod_aicoach\local\question_preview;
use mod_aicoach\tests\pdf_fixture;

#[\PHPUnit\Framework\Attributes\CoversClass(pdf_source::class)]
/**
 * Exercise real PDF streams through Moodle's file API.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\pdf_source
 */
final class pdf_source_test extends \advanced_testcase {
    /**
     * Create a local PDF and an editing teacher in the same course as the coach.
     *
     * @param string|null $content Optional PDF bytes.
     * @return array Coach, resource, PDF stored file and teacher.
     */
    private function fixture(?string $content = null): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $activity = $generator->create_module('aicoach', ['course' => $course->id]);
        $resource = $generator->create_module('resource', ['course' => $course->id, 'name' => 'Les sources']);
        $context = \context_module::instance($resource->cmid);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_resource', 'content');
        $file = $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_resource', 'filearea' => 'content',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'sources.pdf', 'mimetype' => 'application/pdf', 'sortorder' => 1,
        ], $content ?? pdf_fixture::make(['Première notion : pensée critique.', null, 'Deuxième notion : Socrate.']));
        $this->setUser($teacher);
        return [$activity, $resource, $file, $teacher];
    }

    /**
     * Select two same-named PDFs by relative path and verify the actual form, citations and learner corpus.
     */
    public function test_folder_pdf_selection(): void {
        global $PAGE, $DB;
        [$coach, , , $teacher] = $this->fixture();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $folder = $generator->create_module('folder', ['course' => $coach->course, 'name' => 'Dossier pédagogique']);
        $cx = \context_module::instance($folder->cmid);
        $fs = get_file_storage();
        $record = ['component' => 'mod_folder', 'filearea' => 'content', 'itemid' => 0, 'contextid' => $cx->id];
        $keys = [];
        foreach (['Syllabus', 'Cas', 'Corrigé'] as $label) {
            $file = $fs->create_file_from_string($record + [
                'filepath' => '/' . $label . '/', 'filename' => 'cours.pdf', 'mimetype' => 'application/pdf',
            ], pdf_fixture::make([null, 'Document ' . $label]));
            $keys[$label] = source_selection::key($folder->cmid, hash('sha256', '/' . $label . '/cours.pdf'));
        }
        $fs->create_file_from_string($record + ['filepath' => '/', 'filename' => 'notes.txt'], 'Notes');
        $this->setUser($teacher);
        $catalog = source_catalog::list_for_teacher($coach->course);
        $this->assertCount(3, $catalog[$folder->cmid]['files']);
        $PAGE->set_context(\context_module::instance($coach->cmid));
        $PAGE->set_url('/mod/aicoach/prepare.php', ['id' => $coach->cmid]);
        $checked = [$keys['Syllabus'] => 1, $keys['Cas'] => 1];
        \mod_aicoach\form\sources::mock_submit(['id' => $coach->cmid, 'sources' => $checked, 'objectives' => 'Objectif']);
        $form = new \mod_aicoach\form\sources(null, [
            'cmid' => $coach->cmid, 'catalog' => $catalog, 'sectionnames' => [0 => 'General'],
        ]);
        $data = $form->get_data();
        $this->assertNotNull($data);
        source_selection::save($coach->cmid, array_keys(array_filter($data->sources)), $data->objectives);
        $this->assertEqualsCanonicalizing(array_keys($checked), source_selection::selected($coach->cmid));
        $this->assertStringContainsString('sources[' . $keys['Syllabus'] . ']', $form->render());
        $preview = question_preview::snapshot($coach->cmid);
        $this->assertCount(2, $preview['passages']);
        $this->assertEqualsCanonicalizing(['Document Syllabus', 'Document Cas'], array_column($preview['passages'], 'text'));
        foreach ($preview['passages'] as $passage) {
            $label = substr($passage['text'], strlen('Document '));
            $this->assertStringContainsString($label . '/cours.pdf', $passage['title']);
            $this->assertStringEndsWith($label . '/cours.pdf#page=2', $passage['url']);
        }

        \core_ai\manager::user_policy_accepted($teacher->id, \context_module::instance($coach->cmid)->id);
        $target = \mod_aicoach\local\source_context::select($preview['passages'], $preview['objectives'])['targetid'];
        $token = question_preview::issue_token($coach->cmid, $preview['fingerprint']);
        $ai = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $ai->expects($this->once())->method('generate')->with(
            $this->isInstanceOf(\context_module::class),
            (int) $teacher->id,
            $this->callback(function (string $prompt): bool {
                $this->assertStringNotContainsString('Document Corrigé', $prompt);
                $this->assertStringContainsString('Document Cas', $prompt);
                $this->assertStringContainsString('Document Syllabus', $prompt);
                return true;
            })
        )->willReturn(json_encode([
            'question' => 'Quel document est cité ?', 'answer' => $preview['passages'][$target]['text'],
            'sourceid' => $target, 'quote' => $preview['passages'][$target]['text'],
        ]));
        $question = question_preview::generate($coach->cmid, $preview['fingerprint'], $token, $ai);
        $this->assertSame($preview['passages'][$target]['url'], $question['url']);

        $this->setAdminUser();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $coach->course, 'student');
        $this->setUser($student);
        $snapshot = \mod_aicoach\local\learner_access::snapshot($coach->cmid);
        $this->assertSame($preview['passages'], $snapshot['passages']);

        $this->setAdminUser();
        $file->delete(); // The unselected answer key does not invalidate the learner's attempt.
        $this->setUser($student);
        $this->assertSame($snapshot['fingerprint'], \mod_aicoach\local\learner_access::snapshot($coach->cmid)['fingerprint']);
        $this->setAdminUser();
        $fs->get_file($cx->id, 'mod_folder', 'content', 0, '/Cas/', 'cours.pdf')->delete();
        $fs->create_file_from_string($record + [
            'filepath' => '/Cas/', 'filename' => 'cours.pdf', 'mimetype' => 'application/pdf',
        ], pdf_fixture::make(['Nouveau cas']));
        $this->setUser($student);
        $this->assertNotSame($snapshot['fingerprint'], \mod_aicoach\local\learner_access::snapshot($coach->cmid)['fingerprint']);
        $this->setAdminUser();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability('mod/folder:view', CAP_PROHIBIT, $roleid, $cx->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($student);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        $this->expectException(\moodle_exception::class);
        \mod_aicoach\local\learner_access::snapshot($coach->cmid);
    }

    /**
     * Reject a whole Folder or a stale file choice without importing other files.
     */
    public function test_folder_requires_available_individual_pdf(): void {
        [$coach] = $this->fixture();
        $this->setAdminUser();
        $folder = $this->getDataGenerator()->create_module('folder', ['course' => $coach->course]);
        $cx = \context_module::instance($folder->cmid);
        $file = get_file_storage()->create_file_from_string([
            'component' => 'mod_folder', 'filearea' => 'content', 'itemid' => 0, 'contextid' => $cx->id,
            'filepath' => '/', 'filename' => 'source.pdf', 'mimetype' => 'application/pdf',
        ], pdf_fixture::make(['Source approuvée']));
        $key = source_selection::key($folder->cmid, hash('sha256', '/source.pdf'));
        source_selection::save($coach->cmid, [$key], 'Objectif');
        foreach ([$folder->cmid, source_selection::key($folder->cmid, hash('sha256', '/inconnu.pdf'))] as $invalid) {
            try {
                source_selection::save($coach->cmid, [$invalid], 'Objectif');
                $this->fail('Unexpected Folder selection');
            } catch (\moodle_exception $exception) {
                $this->assertSame('sourceunavailable', $exception->errorcode);
            }
        }
        $this->assertSame([$key], source_selection::selected($coach->cmid));
        $file->delete();
        $this->expectExceptionMessage(get_string('folderpdfunavailable', 'mod_aicoach'));
        $this->expectException(\moodle_exception::class);
        question_preview::snapshot($coach->cmid);
    }

    /**
     * Preserve accents, page order and physical page numbers despite an image-only page.
     */
    public function test_pdf_selection_and_extraction(): void {
        [$activity, $resource, $file] = $this->fixture();
        $catalog = source_catalog::list_for_teacher($activity->course);
        $this->assertTrue($catalog[$resource->cmid]['supported']);
        source_selection::save($activity->cmid, [$resource->cmid], 'Comprendre la pensée critique');
        $passages = question_preview::snapshot($activity->cmid)['passages'];
        $key = 'cm' . $resource->cmid;
        $this->assertSame([$key . 'p1', $key . 'p3'], array_keys($passages));
        $this->assertSame('Première notion : pensée critique.', $passages[$key . 'p1']['text']);
        $this->assertSame('Deuxième notion : Socrate.', $passages[$key . 'p3']['text']);
        $this->assertSame($file->get_contenthash(), $passages[$key . 'p1']['revision']);
        $url = new \moodle_url('/mod/resource/view.php', ['id' => $resource->cmid]);
        $this->assertSame($url->out(false), $passages[$key . 'p1']['url']);
        $this->assertStringContainsString(get_string('pdfpage', 'mod_aicoach', 3), $passages[$key . 'p3']['title']);
    }

    /**
     * Uncompressed streams must be readable as well.
     */
    public function test_uncompressed_pdf(): void {
        $pdf = pdf_fixture::make(['Texte sans compression.'], false);
        $this->assertSame([1 => 'Texte sans compression.'], pdf_source::page_texts($pdf));
    }

    /**
     * Image-only PDF files need OCR, which this extractor does not pretend to perform.
     */
    public function test_image_only_pdf(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdfnotext', 'mod_aicoach'));
        pdf_source::page_texts(pdf_fixture::make([null]));
    }

    /**
     * A malformed upload is reported without exposing raw document data.
     */
    public function test_invalid_pdf(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdfunreadable', 'mod_aicoach'));
        pdf_source::page_texts('This is not a PDF.');
    }

    /**
     * Password-protected documents have a distinct actionable message.
     */
    public function test_encrypted_pdf(): void {
        $pdf = str_replace('/Root 1 0 R >>', '/Root 1 0 R /Encrypt 999 0 R >>', pdf_fixture::make(['Text']));
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdfencrypted', 'mod_aicoach'));
        pdf_source::page_texts($pdf);
    }

    /**
     * Reject an oversized upload before parsing it.
     */
    public function test_file_size_limit(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdftoolarge', 'mod_aicoach'));
        pdf_source::page_texts(str_repeat('x', pdf_source::MAX_FILE_BYTES + 1));
    }

    /**
     * Page-count limits include pages without text.
     */
    public function test_page_count_limit(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdftoolarge', 'mod_aicoach'));
        pdf_source::page_texts(pdf_fixture::make(array_fill(0, 101, 'Text')));
    }

    /**
     * Do not silently truncate a long document to fit the prompt budget.
     */
    public function test_text_limit(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('corpusbytesexceeded', 'mod_aicoach', (object) [
            'used' => 500001, 'limit' => 500000,
        ]));
        pdf_source::page_texts(pdf_fixture::make([str_repeat('a', 500001)]));
    }

    /**
     * A textual PDF above the old 40 KB ceiling is preserved in full.
     */
    public function test_large_textual_pdf_is_not_truncated(): void {
        $text = str_repeat('Un contenu pédagogique complet. ', 3000);
        $this->assertSame([1 => trim($text)], pdf_source::page_texts(pdf_fixture::make([$text])));
    }

    /**
     * Reject unsupported stream filters, instead of accepting an incomplete text.
     */
    public function test_unsupported_stream_filter(): void {
        $pdf = str_replace('/FlateDecode', '/OtherDecode', pdf_fixture::make(['Text']));
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdfunreadable', 'mod_aicoach'));
        pdf_source::page_texts($pdf);
    }

    /**
     * Reject excessive expansion in a highly compressed PDF stream.
     */
    public function test_decompression_limit(): void {
        $pdf = pdf_fixture::make([str_repeat('a', 4200000)]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdftoolarge', 'mod_aicoach'));
        pdf_source::page_texts($pdf);
    }

    /**
     * Deep dictionaries must fail explicitly, including comments that upstream depth counters skip.
     */
    public function test_excessive_token_nesting(): void {
        foreach ([str_repeat('% comment' . "\n", 200), '/Nested ' . str_repeat('[', 200) . '0' . str_repeat(']', 200)] as $extra) {
            try {
                pdf_source::page_texts(pdf_fixture::make(['Text'], true, $extra));
                $this->fail('Excessive PDF token nesting was accepted.');
            } catch (\moodle_exception $exception) {
                $this->assertSame('pdftoolarge', $exception->errorcode);
            }
        }
    }

    /**
     * A removed uploaded PDF is not replaced with an old cached text.
     */
    public function test_deleted_pdf(): void {
        [$activity, $resource, $file] = $this->fixture();
        source_selection::save($activity->cmid, [$resource->cmid], 'Objectif');
        $file->delete();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdfunavailable', 'mod_aicoach'));
        question_preview::snapshot($activity->cmid);
    }

    /**
     * Only the resource main file determines support, not an attached secondary PDF.
     */
    public function test_non_pdf_main_file(): void {
        [$activity, $resource] = $this->fixture();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_module::instance($resource->cmid)->id, 'component' => 'mod_resource', 'filearea' => 'content',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'index.html', 'mimetype' => 'text/html', 'sortorder' => 2,
        ], '<p>Main file</p>');
        $this->assertFalse(source_catalog::list_for_teacher($activity->course)[$resource->cmid]['supported']);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdfunavailable', 'mod_aicoach'));
        source_material::extract($activity->course, [$resource->cmid]);
    }

    /**
     * A resource read capability remains mandatory even for a teacher.
     */
    public function test_pdf_capability(): void {
        global $DB;
        [$activity, $resource, , $teacher] = $this->fixture();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('mod/resource:view', CAP_PROHIBIT, $roleid, \context_module::instance($resource->cmid)->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($teacher);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        source_material::extract($activity->course, [$resource->cmid]);
    }

    /**
     * PDF resources from a different course cannot be read through this activity.
     */
    public function test_foreign_course_pdf(): void {
        [, $resource] = $this->fixture();
        $this->setAdminUser();
        $other = $this->getDataGenerator()->create_course();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        source_material::extract($other->id, [$resource->cmid]);
    }

    /**
     * Replacing a PDF, even with equivalent text, invalidates an already reviewed snapshot.
     */
    public function test_changed_file_prevents_ai_request(): void {
        [$activity, $resource, $file] = $this->fixture();
        source_selection::save($activity->cmid, [$resource->cmid], 'Objectif');
        $snapshot = question_preview::snapshot($activity->cmid);
        $token = question_preview::issue_token($activity->cmid, $snapshot['fingerprint']);
        $record = [
            'contextid' => $file->get_contextid(), 'component' => 'mod_resource', 'filearea' => 'content',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'sources.pdf', 'mimetype' => 'application/pdf', 'sortorder' => 1,
        ];
        $replacement = $file->get_content() . "% Changed metadata\n";
        $file->delete();
        get_file_storage()->create_file_from_string($record, $replacement);
        $generator = $this->createMock(\mod_aicoach\local\ai\text_generator::class);
        $generator->expects($this->never())->method('generate');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('stalesources', 'mod_aicoach'));
        question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $generator);
    }

    /**
     * Retain valid accents and flag isolated unmapped glyphs without leaking mbstring settings.
     */
    public function test_isolated_unmapped_glyphs(): void {
        $text = str_repeat('Texte expliqué et lisible. ', 12);
        $pdf = pdf_fixture::make([$text . "\0ß Fin."], true, '', true);
        $before = mb_substitute_character();
        try {
            mb_substitute_character('none');
            $pages = pdf_source::page_texts($pdf, $warnings);
            $this->assertSame('none', mb_substitute_character());
            $this->assertSame([1 => 2], $warnings);
            $this->assertSame($text . " \u{FFFD} Fin.", $pages[1]);
            $this->assertTrue(mb_check_encoding($pages[1], 'UTF-8'));
            $this->assertStringNotContainsString("\0", $pages[1]);
            pdf_source::page_texts(pdf_fixture::make(['Un texte valide.']), $warnings);
            $this->assertSame([], $warnings);
        } finally {
            mb_substitute_character($before);
        }
    }

    /**
     * The preview snapshot identifies only the pages needing teacher review.
     */
    public function test_repaired_pages_are_flagged(): void {
        $pdf = pdf_fixture::make(['Page valide.', str_repeat('Texte expliqué. ', 20) . 'ß'], true, '', true);
        [$activity, $resource] = $this->fixture($pdf);
        source_selection::save($activity->cmid, [$resource->cmid], 'Objectif');
        $passages = question_preview::snapshot($activity->cmid)['passages'];
        $this->assertFalse($passages['cm' . $resource->cmid . 'p1']['pdftextrepaired']);
        $this->assertTrue($passages['cm' . $resource->cmid . 'p2']['pdftextrepaired']);
        $this->assertStringContainsString("\u{FFFD}", $passages['cm' . $resource->cmid . 'p2']['text']);
    }

    /**
     * Significant encoding loss is rejected with page-level counts, not guessed as another encoding.
     */
    public function test_damaged_encoding_still_rejected(): void {
        $before = mb_substitute_character();
        try {
            pdf_source::page_texts(pdf_fixture::make(['Un texte ßßß.'], true, '', true));
            $this->fail('Substantial glyph loss was accepted.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('pdfunreadable', $exception->errorcode);
            $details = json_decode($exception->debuginfo, true);
            $this->assertSame('pdf_invalid_text_encoding', $details['reason']);
            $this->assertSame(1, $details['page']);
            $this->assertSame(3, $details['invalid_sequences']);
            $this->assertArrayNotHasKey('text', $details);
            $this->assertSame($before, mb_substitute_character());
        }
    }

    /**
     * The absolute repair cap also applies to large pages below the percentage threshold.
     */
    public function test_repair_count_limit(): void {
        $text = str_repeat('Texte expliqué. ', 300) . str_repeat('ß', 33);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdfunreadable', 'mod_aicoach'));
        pdf_source::page_texts(pdf_fixture::make([$text], true, '', true));
    }
}
