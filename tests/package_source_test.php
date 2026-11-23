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
use mod_aicoach\local\package_manifest;
use mod_aicoach\local\package_page;
use mod_aicoach\local\package_source;
use mod_aicoach\local\source_catalog;
use mod_aicoach\local\source_material;
use mod_aicoach\local\source_restore;
use mod_aicoach\local\source_selection;
use mod_aicoach\tests\office_fixture;
use mod_aicoach\tests\pdf_fixture;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/fixtures/office_fixture.php');
require_once(__DIR__ . '/fixtures/pdf_fixture.php');

#[\PHPUnit\Framework\Attributes\CoversClass(package_source::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(package_manifest::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(package_page::class)]
/**
 * Read IMS and SCORM packages through the Moodle generators, form and learner access checks.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\package_source
 * @covers     \mod_aicoach\local\package_manifest
 * @covers     \mod_aicoach\local\package_page
 */
final class package_source_test extends \advanced_testcase {
    /**
     * Build a two-level local package including the xml:base produced by Moodle Book exports.
     *
     * @return string ZIP path for the Moodle generator.
     */
    private function ims_fixture(): string {
        $path = make_request_directory() . '/teaching.zip';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $files = [
            'intro.html' => '<main><h1>Navigation</h1><p>Name the destination of a link.</p>'
                . '<span hidden>Hidden answer</span><script>hiddenScript()</script></main>',
            'media.html' => '<html><body><video><track src="fr.vtt" srclang="fr">'
                . '<track src="nl.srt" srclang="nl"></video></body></html>',
            'fr.vtt' => "WEBVTT\n\n00:00:01.000 --> 00:00:03.000\nUne sonnerie retentit.",
            'nl.srt' => "1\n00:00:01,000 --> 00:00:03,000\nEen bel gaat.",
            'silent.html' => '<video src="demo.mp4"></video>',
            'shell.html' => '<h1>Player</h1><script>launch()</script>',
            'handout.pdf' => pdf_fixture::make(['Evidence on paper.']),
            'words.docx' => office_fixture::make(true),
            'slides.pptx' => office_fixture::make(false),
        ];
        foreach ($files as $file => $content) {
            $zip->addFromString('unit/' . $file, $content);
        }
        $items = '';
        $resources = '';
        foreach (
            ['intro.html', 'media.html', 'silent.html', 'shell.html', 'handout.pdf', 'words.docx', 'slides.pptx',
                'https://example.org/remote.html'] as $i => $file
        ) {
            $items .= '<item identifier="i' . $i . '" identifierref="r' . $i . '"><title>' . $file . '</title></item>';
            $resources .= '<resource identifier="r' . $i . '" type="webcontent" xml:base="unit/" href="' . $file . '"/>';
        }
        $items .= '<item identifier="private" isvisible="false" identifierref="r0"><title>Private</title></item>';
        $zip->addFromString('imsmanifest.xml', '<manifest xmlns="http://www.imsglobal.org/xsd/imscp_v1p1" identifier="demo">'
            . '<organizations default="org"><organization identifier="org"><title>Course</title>'
            . '<item identifier="group"><title>Chapter</title>' . $items . '</item></organization></organizations>'
            . '<resources>' . $resources . '</resources></manifest>');
        $zip->close();
        return $path;
    }

    /**
     * Check independent unit selection, timestamps, citations, restore identities and document readers.
     */
    public function test_ims_selected_pages_and_tracks(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $coach = $g->create_module('aicoach', ['course' => $course->id]);
        $ims = $g->create_module('imscp', ['course' => $course->id, 'packagepath' => $this->ims_fixture()]);
        $item = source_catalog::list_for_teacher($course->id)[$ims->cmid];
        $this->assertTrue($item['supported']);
        $this->assertCount(6, $item['entries']);
        $this->assertArrayNotHasKey('private', $item['outline']);
        $this->assertSame('packagenocaptions', $item['outline']['i2']['reason']);
        $this->assertSame('packageunitunavailable', $item['outline']['i3']['reason']);
        $this->assertSame('packageunitunavailable', $item['outline']['i7']['reason']);
        $keys = array_map(static fn($key) => source_selection::key($ims->cmid, $key), array_keys($item['entries']));
        source_selection::save($coach->cmid, array_reverse($keys), 'Read the selected materials.');
        $student = $g->create_user();
        $g->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $passages = learner_access::snapshot($coach->cmid)['passages'];
        $first = reset($passages);
        $this->assertStringContainsString('Name the destination', $first['text']);
        $this->assertStringNotContainsString('Hidden answer', $first['text']);
        $this->assertStringNotContainsString('hiddenScript', $first['text']);
        $this->assertStringContainsString('Chapter › intro.html', $first['title']);
        $this->assertStringContainsString('unit/intro.html', $first['url']);
        $this->assertStringContainsString('Evidence on paper.', implode(' ', array_column($passages, 'text')));
        $selected = source_material::extract($course->id, [$keys[1]]);
        $this->assertCount(1, $selected);
        $part = reset($selected);
        $this->assertSame('Une sonnerie retentit.', $part['text']);
        $this->assertStringContainsString('00:00:01.000 – 00:00:03.000', $part['title']);
        $this->setAdminUser();
        $pending = ['pending' => source_restore::backup_sources($coach->id)];
        $DB->set_field('aicoach', 'restorepending', json_encode($pending), ['id' => $coach->id]);
        source_restore::resolve($coach->id, static fn($cmid) => $cmid, true);
        $this->assertEqualsCanonicalizing($keys, source_selection::keys_for_activity($coach->id));
        $DB->set_field('imscp', 'revision', 77, ['id' => $ims->id]);
        $this->expectException(\moodle_exception::class);
        source_material::extract($course->id, [$keys[0]]);
    }

    /**
     * Omit restricted branches and retain only the default organisation's own static references.
     */
    public function test_manifest_visibility_and_launch_targets(): void {
        $xml = '<manifest xmlns="http://www.imsproject.org/xsd/imscp_rootv1p1p2" xmlns:adlcp="urn:adl" identifier="m">'
            . '<metadata><schemaversion>1.2</schemaversion></metadata><organizations default="public">'
            . '<organization identifier="other"><item identifier="ignored"/></organization>'
            . '<organization identifier="public"><item identifier="unit" identifierref="r"/><item identifier="gate">'
            . '<adlcp:prerequisites>prior</adlcp:prerequisites><item identifier="dependent" identifierref="r"/></item>'
            . '</organization></organizations><resources><resource identifier="r" type="webcontent" xml:base="book/" '
            . 'href="Page%201.html"/></resources></manifest>';
        $items = package_manifest::items($xml, true);
        $this->assertSame(['unit'], array_keys($items));
        $this->assertSame('book/Page 1.html', $items['unit']['path']);
        $this->assertSame([], package_manifest::items(str_replace('1.2</', '2004</', $xml), true));
        $this->assertSame('', package_manifest::path('https://example.org/captions.vtt', package_manifest::BASE));
        $this->assertSame('', package_manifest::path('page.html', 'https://example.org/'));
    }

    /**
     * Verify real SCORM 1.2 units, native citations and dates without creating learner attempts.
     */
    public function test_scorm_native_golf_package(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $scorm = $g->create_module('scorm', ['course' => $course->id,
            'packagefilepath' => $CFG->dirroot . '/mod/scorm/tests/packages/RuntimeMinimumCalls_SCORM12.zip']);
        $source = source_catalog::list_for_teacher($course->id)[$scorm->cmid];
        $this->assertTrue($source['supported']);
        $key = array_search('How to Play', $source['entries'], true);
        $this->assertNotFalse($key);
        $this->assertNotContains('Playing Golf Quiz', $source['entries']);
        $student = $g->create_user();
        $g->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $selection = [source_selection::key($scorm->cmid, $key)];
        $passages = source_material::extract($course->id, $selection);
        $this->assertCount(1, $passages);
        $unit = reset($passages);
        $this->assertStringContainsString('Playing the Game › How to Play', $unit['title']);
        $this->assertStringContainsString('golf', strtolower($unit['text']));
        $this->assertStringContainsString('/mod/scorm/player.php?cm=', $unit['url']);
        $this->assertSame(0, $DB->count_records('scorm_attempt', ['scormid' => $scorm->id]));
        $DB->set_field('scorm', 'timeclose', time() - 60, ['id' => $scorm->id]);
        $this->expectException(\moodle_exception::class);
        source_material::extract($course->id, $selection);
    }
}
