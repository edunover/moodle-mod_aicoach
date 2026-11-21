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
use mod_aicoach\local\source_restore;
use mod_aicoach\local\source_selection;
use mod_aicoach\tests\pdf_fixture;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/backup/moodle2/backup_stepslib.php');
require_once($CFG->dirroot . '/backup/moodle2/restore_stepslib.php');
require_once($CFG->dirroot . '/backup/moodle2/backup_activity_task.class.php');
require_once($CFG->dirroot . '/backup/moodle2/restore_activity_task.class.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once(__DIR__ . '/fixtures/pdf_fixture.php');
require_once(__DIR__ . '/../backup/moodle2/backup_aicoach_activity_task.class.php');
require_once(__DIR__ . '/../backup/moodle2/restore_aicoach_activity_task.class.php');

#[\PHPUnit\Framework\Attributes\CoversClass(source_restore::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_aicoach_activity_task::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_aicoach_activity_task::class)]
/**
 * Real MBZ round trips and source reconciliation boundaries, without an AI provider.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\source_restore
 * @covers     \backup_aicoach_activity_task
 * @covers     \restore_aicoach_activity_task
 */
final class backup_restore_test extends \advanced_testcase {
    /**
     * Create a coach before its Page, Book and local PDF so late restore mapping is necessary.
     *
     * @return array Course, coach and source instances.
     */
    private function fixture(): array {
        global $CFG;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        set_config('enablecompletion', 1);
        set_config('backup_general_users', 1, 'backup');
        set_config('backup_general_logs', 1, 'backup');
        $g = $this->getDataGenerator();
        $course = $g->create_course(['enablecompletion' => 1]);
        $coach = $g->create_module('aicoach', [
            'course' => $course->id, 'name' => 'Coach portable', 'coachname' => 'Ada',
            'objectives' => 'Comprendre le cron', 'maxattempts' => 5, 'maxquestions' => 4,
            'difficulty' => 3, 'progression' => 'constant', 'historymode' => 'full', 'retentiondays' => 60,
            'maxfollowups' => 2, 'languagelevel' => 12, 'teachingmarkers' => 1, 'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionattempt' => 1, 'intro' => '<p>Description avec fichier.</p>', 'introformat' => FORMAT_HTML,
        ]);
        $page = $g->create_module('page', [
            'course' => $course->id, 'name' => 'La page', 'content' => 'Le cron exécute les tâches planifiées.',
        ]);
        $book = $g->create_module('book', ['course' => $course->id, 'name' => 'Le livre']);
        $g->get_plugin_generator('mod_book')->create_chapter([
            'bookid' => $book->id, 'title' => 'Chapitre', 'content' => 'Le cron automatise les tâches.',
        ]);
        $pdf = $g->create_module('resource', ['course' => $course->id, 'name' => 'Le PDF']);
        $context = \context_module::instance($pdf->cmid);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_resource', 'content');
        $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_resource', 'filearea' => 'content',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'source.pdf', 'mimetype' => 'application/pdf', 'sortorder' => 1,
        ], pdf_fixture::make(['Le cron traite les tâches planifiées.']));
        $fs->create_file_from_string([
            'contextid' => \context_module::instance($coach->cmid)->id, 'component' => 'mod_aicoach',
            'filearea' => 'intro', 'itemid' => 0, 'filepath' => '/', 'filename' => 'description.txt',
        ], 'Description conservée');
        source_selection::save($coach->cmid, [$page->cmid, $book->cmid, $pdf->cmid], $coach->objectives);
        return [$course, $coach, [$page, $book, $pdf]];
    }

    /**
     * Build an actual MBZ and restore it, optionally omitting sources in either wizard.
     *
     * @param \stdClass $course Original course.
     * @param \stdClass $coach Original coach.
     * @param int|null $targetid Existing destination course, or null for a new course.
     * @param bool $activityonly Back up the coach alone.
     * @param array $omitbackup Native included setting names to disable in backup.
     * @param array $omitrestore Native included setting names to disable in restore.
     * @param bool $import Use the native course-import pipeline without creating an MBZ.
     * @return array Destination course ID and restored coach record with cmid.
     */
    private function roundtrip(
        \stdClass $course,
        \stdClass $coach,
        ?int $targetid = null,
        bool $activityonly = false,
        array $omitbackup = [],
        array $omitrestore = [],
        bool $import = false
    ): array {
        global $CFG, $DB, $USER;
        $mode = $import ? \backup::MODE_IMPORT : \backup::MODE_GENERAL;
        $bc = new \backup_controller(
            $activityonly ? \backup::TYPE_1ACTIVITY : \backup::TYPE_1COURSE,
            $activityonly ? $coach->cmid : $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            $mode,
            $USER->id
        );
        $setting = $bc->get_plan()->get_setting('aicoach_' . $coach->cmid . '_userinfo');
        $this->assertFalse((bool) $setting->get_value());
        $this->assertEquals(\base_setting::LOCKED_BY_CONFIG, $setting->get_status());
        foreach ($omitbackup as $name) {
            $bc->get_plan()->get_setting($name)->set_value(false);
        }
        $bc->execute_plan();
        if ($import) {
            $folder = $bc->get_backupid();
        } else {
            $results = $bc->get_results();
            $folder = 'aicoach-test-' . uniqid();
            $results['backup_destination']->extract_to_pathname(
                get_file_packer('application/vnd.moodle.backup'),
                $CFG->dataroot . '/temp/backup/' . $folder
            );
        }
        foreach (['completion.xml', 'logs.xml', 'logstores.xml'] as $filename) {
            $this->assertFileDoesNotExist(
                $CFG->dataroot . '/temp/backup/' . $folder . '/activities/aicoach_' . $coach->cmid . '/' . $filename
            );
        }
        $bc->destroy();
        $target = $targetid === null ? \backup::TARGET_NEW_COURSE : \backup::TARGET_CURRENT_ADDING;
        $targetid = $targetid ?? \restore_dbops::create_new_course(
            $course->fullname,
            $course->shortname . '-' . uniqid(),
            $course->category
        );
        $rc = new \restore_controller(
            $folder,
            $targetid,
            \backup::INTERACTIVE_NO,
            $mode,
            $USER->id,
            $target
        );
        $this->assertFalse((bool) $rc->get_plan()->get_setting('aicoach_' . $coach->cmid . '_userinfo')->get_value());
        foreach ($omitrestore as $name) {
            $rc->get_plan()->get_setting($name)->set_value(false);
        }
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        $copies = $DB->get_records('aicoach', ['course' => $targetid], 'id DESC');
        $copy = reset($copies);
        $copy->cmid = get_coursemodule_from_instance('aicoach', $copy->id)->id;
        return [$targetid, $copy];
    }

    /**
     * Map individually selected PDFs to the restored Folder without importing the unselected answer key.
     */
    public function test_restored_folder_preserves_individual_pdf_choices(): void {
        [$course, $coach] = $this->fixture();
        $folder = $this->getDataGenerator()->create_module('folder', ['course' => $course->id]);
        $cx = \context_module::instance($folder->cmid);
        $keys = [];
        foreach (['Cours', 'Exercice', 'Corrige'] as $label) {
            get_file_storage()->create_file_from_string([
                'contextid' => $cx->id, 'component' => 'mod_folder', 'filearea' => 'content', 'itemid' => 0,
                'filepath' => '/' . $label . '/', 'filename' => 'source.pdf', 'mimetype' => 'application/pdf',
            ], pdf_fixture::make(['Texte ' . $label]));
            $keys[] = source_selection::key($folder->cmid, hash('sha256', '/' . $label . '/source.pdf'));
        }
        source_selection::save($coach->cmid, array_slice($keys, 0, 2), $coach->objectives);
        [$courseid, $copy] = $this->roundtrip($course, $coach);
        $this->assertNull($copy->restorepending);
        $selections = source_selection::selected($copy->cmid);
        $this->assertCount(2, $selections);
        foreach ($selections as $selection) {
            [$cmid] = source_selection::decode($selection);
            $this->assertNotEquals($folder->cmid, $cmid);
            $this->assertEquals($courseid, get_coursemodule_from_id('folder', $cmid)->course);
        }
        $passages = question_preview::snapshot($copy->cmid)['passages'];
        $this->assertEqualsCanonicalizing(['Texte Cours', 'Texte Exercice'], array_column($passages, 'text'));
    }

    /**
     * A restored coach cites the inline source in the destination course.
     */
    public function test_restored_label_links_to_new_module(): void {
        [$course, $coach] = $this->fixture();
        $label = $this->getDataGenerator()->create_module('label', [
            'course' => $course->id, 'name' => 'Consigne', 'intro' => '<p>Suivez la règle de tri.</p>',
            'introformat' => FORMAT_HTML,
        ]);
        source_selection::save($coach->cmid, [$label->cmid], $coach->objectives);
        [$courseid, $copy] = $this->roundtrip($course, $coach);
        $this->assertNull($copy->restorepending);
        $selected = source_selection::selected($copy->cmid);
        $this->assertCount(1, $selected);
        $cmid = reset($selected);
        $this->assertNotEquals($label->cmid, $cmid);
        $this->assertEquals($courseid, get_coursemodule_from_id('label', $cmid)->course);
        $passage = question_preview::snapshot($copy->cmid)['passages']['cm' . $cmid];
        $this->assertStringContainsString('Suivez la règle de tri.', $passage['text']);
        $this->assertSame((new \moodle_url('/mod/label/view.php', ['id' => $cmid]))->out(false), $passage['url']);
    }

    /**
     * A course backup remaps selected entry IDs and retains the two Office main files.
     */
    public function test_restored_glossary_and_office_sources(): void {
        require_once(__DIR__ . '/fixtures/office_fixture.php');
        [$course, $coach] = $this->fixture();
        $g = $this->getDataGenerator();
        $glossary = $g->create_module('glossary', ['course' => $course->id]);
        $gg = $g->get_plugin_generator('mod_glossary');
        $entry = $gg->create_content($glossary, ['concept' => 'Fusion', 'approved' => 1]);
        $gg->create_content($glossary, ['concept' => 'Glace', 'approved' => 1]);
        $keys = [source_selection::key($glossary->cmid, 'e' . $entry->id)];
        foreach ([true, false] as $word) {
            $file = $g->create_module('resource', ['course' => $course->id]);
            $keys[] = $file->cmid;
            $context = \context_module::instance($file->cmid);
            $fs = get_file_storage();
            $fs->delete_area_files($context->id, 'mod_resource', 'content');
            $fs->create_file_from_string([
                'contextid' => $context->id, 'component' => 'mod_resource', 'filearea' => 'content', 'itemid' => 0,
                'filepath' => '/', 'filename' => $word ? 'source.docx' : 'source.pptx', 'sortorder' => 1,
                'mimetype' => $word ? \mod_aicoach\local\resource_file::DOCX : \mod_aicoach\local\resource_file::PPTX,
            ], \mod_aicoach\tests\office_fixture::make($word));
        }
        source_selection::save($coach->cmid, $keys, 'Les états de la matière');
        [, $copy] = $this->roundtrip($course, $coach);
        $this->assertNull($copy->restorepending);
        $parts = question_preview::snapshot($copy->cmid)['passages'];
        $this->assertCount(3, $parts);
        $this->assertEmpty(array_intersect(array_keys($parts), array_keys(question_preview::snapshot($coach->cmid)['passages'])));
        $this->assertStringContainsString('Fusion', implode(' ', array_column($parts, 'text')));
        [, $duplicate] = $this->roundtrip($course, $coach, (int) $course->id, true);
        $this->assertEqualsCanonicalizing($keys, source_selection::selected($duplicate->cmid));
        [, $partial] = $this->roundtrip($course, $coach, null, false, ['glossary_' . $glossary->cmid . '_userinfo']);
        $this->assertCount(2, source_selection::selected($partial->cmid));
        $this->assertSame('glossary', source_restore::missing($partial)[0]['modname']);
    }

    /**
     * A restored URL follows its native module. A forum selection follows its mapped post or requests review.
     */
    public function test_forum_and_url_restore(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $coach = $g->create_module('aicoach', ['course' => $course->id]);
        $url = $g->create_module('url', ['course' => $course->id, 'externalurl' => 'https://example.org/guide']);
        $forum = $g->create_module('forum', ['course' => $course->id]);
        $discussion = $g->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $course->id, 'forum' => $forum->id, 'userid' => get_admin()->id, 'message' => 'Selected public post.',
        ]);
        $postid = $DB->get_field('forum_discussions', 'firstpost', ['id' => $discussion->id], MUST_EXIST);
        source_selection::save($coach->cmid, [$url->cmid, source_selection::key($forum->cmid, 'p' . $postid)], 'Study this.');
        [, $copy] = $this->roundtrip($course, $coach);
        $this->assertEmpty($copy->restorepending);
        $this->assertCount(2, source_selection::selected($copy->cmid));
        [, $partial] = $this->roundtrip($course, $coach, null, false, ['forum_' . $forum->cmid . '_userinfo']);
        $this->assertNotEmpty($partial->restorepending);
        $this->assertCount(1, source_selection::selected($partial->cmid));
    }

    /**
     * Native page and cell mappings reconnect only the selected material after a full restore.
     */
    public function test_restored_lesson_wiki_and_database_items(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $args = ['course' => $course->id];
        $coach = $g->create_module('aicoach', $args);
        $lesson = $g->create_module('lesson', $args);
        $lp = $g->get_plugin_generator('mod_lesson')->create_content($lesson);
        $wiki = $g->create_module('wiki', $args);
        $wp = $g->get_plugin_generator('mod_wiki')->create_page($wiki, ['format' => 'html']);
        $data = $g->create_module('data', $args);
        $dg = $g->get_plugin_generator('mod_data');
        $field = $dg->create_field((object) ['type' => 'text', 'name' => 'Definition'], $data)->field->id;
        $keys = [
            source_selection::key($lesson->cmid, 'l' . $lp->id),
            source_selection::key($wiki->cmid, 'w' . $wp->id),
        ];
        for ($i = 1; $i <= 21; $i++) {
            $entry = $dg->create_entry($data, [$field => 'Definition ' . $i]);
            $cell = $DB->get_field('data_content', 'id', ['recordid' => $entry, 'fieldid' => $field], MUST_EXIST);
            $keys[] = source_selection::key($data->cmid, 'd' . $cell);
        }
        source_selection::save($coach->cmid, $keys, 'Explain these examples.');
        $before = question_preview::snapshot($coach->cmid)['passages'];
        [, $copy] = $this->roundtrip($course, $coach);
        $this->assertEmpty($copy->restorepending);
        $after = question_preview::snapshot($copy->cmid)['passages'];
        $this->assertEqualsCanonicalizing(array_column($before, 'text'), array_column($after, 'text'));
        $this->assertEmpty(array_intersect($keys, source_selection::selected($copy->cmid)));
    }

    /**
     * Full-course restoration maps later sources, PDF files, configuration, intro files and native completion rules.
     */
    public function test_full_course_restores_configuration_and_later_sources(): void {
        global $DB, $CFG;
        [$course, $coach, $sources] = $this->fixture();
        $intro = '<a href="' . $CFG->wwwroot . '/mod/aicoach/view.php?id=' . $coach->cmid . '">Coach</a>';
        $DB->set_field('aicoach', 'intro', $intro, ['id' => $coach->id]);
        [$courseid, $copy] = $this->roundtrip($course, $coach);
        $original = $DB->get_record('aicoach', ['id' => $coach->id]);
        $fields = [
            'name', 'coachname', 'objectives', 'maxattempts', 'maxquestions', 'difficulty', 'progression',
            'historymode', 'retentiondays', 'maxfollowups', 'languagelevel', 'completionattempt', 'introformat', 'teachingmarkers',
        ];
        foreach ($fields as $field) {
            $this->assertSame($original->$field, $copy->$field, $field);
        }
        $this->assertNull($copy->restorepending);
        $selected = source_selection::selected($copy->cmid);
        $this->assertCount(3, $selected);
        foreach ($sources as $source) {
            $this->assertNotContains((int) $source->cmid, $selected);
        }
        foreach ($selected as $id) {
            $this->assertEquals($courseid, get_coursemodule_from_id(null, $id)->course);
        }
        $this->assertCount(3, question_preview::snapshot($copy->cmid)['passages']);
        $this->assertStringContainsString('/mod/aicoach/view.php?id=' . $copy->cmid, $copy->intro);
        $file = get_file_storage()->get_file(
            \context_module::instance($copy->cmid)->id,
            'mod_aicoach',
            'intro',
            0,
            '/',
            'description.txt'
        );
        $this->assertNotFalse($file);
        $this->assertSame('Description conservée', $file->get_content());
        $cm = get_coursemodule_from_instance('aicoach', $copy->id);
        $this->assertEquals(COMPLETION_TRACKING_AUTOMATIC, $cm->completion);
        $this->assertTrue(aicoach_supports(FEATURE_BACKUP_MOODLE2));
        // Reconciliation is idempotent after a successful restore.
        source_restore::resolve($copy->id, static fn(int $id): int => 0, false);
        $this->assertSame($selected, source_selection::selected($copy->cmid));
    }

    /**
     * Copying a coach alone within the same course reuses its original sources.
     */
    public function test_same_course_duplicate_keeps_existing_sources(): void {
        [$course, $coach] = $this->fixture();
        [, $copy] = $this->roundtrip($course, $coach, (int) $course->id, true);
        $this->assertNotEquals($coach->id, $copy->id);
        $this->assertNull($copy->restorepending);
        $this->assertSame(source_selection::selected($coach->cmid), source_selection::selected($copy->cmid));
    }

    /**
     * A coach alone in another course needs a teacher's new selection, even with identical resource names.
     */
    public function test_other_course_requires_review_and_blocks_learner(): void {
        global $DB;
        [$course, $coach] = $this->fixture();
        $g = $this->getDataGenerator();
        $target = $g->create_course();
        $page = $g->create_module('page', ['course' => $target->id, 'name' => 'La page', 'content' => 'Autre contenu.']);
        [, $copy] = $this->roundtrip($course, $coach, (int) $target->id, true);
        $this->assertCount(3, source_restore::missing($copy));
        $this->assertSame([], source_selection::selected($copy->cmid));
        $student = $g->create_user();
        $teacher = $g->create_user();
        $g->enrol_user($student->id, $target->id, 'student');
        $g->enrol_user($teacher->id, $target->id, 'editingteacher');
        $this->setUser($student);
        try {
            learner_access::snapshot($copy->cmid);
            $this->fail('A learner opened an unresolved coach');
        } catch (\moodle_exception $exception) {
            $this->assertSame('restorenotready', $exception->errorcode);
        }
        try {
            source_selection::save($copy->cmid, [$page->cmid], 'Nouveau cours');
            $this->fail('A learner cleared the review requirement');
        } catch (\required_capability_exception $exception) {
            $this->assertNotEmpty($DB->get_field('aicoach', 'restorepending', ['id' => $copy->id]));
        }
        $this->setUser($teacher);
        try {
            question_preview::snapshot($copy->cmid);
            $this->fail('Teacher preview accepted unresolved references');
        } catch (\moodle_exception $exception) {
            $this->assertSame('restoresourcesreview', $exception->errorcode);
        }
        source_selection::save($copy->cmid, [$page->cmid], 'Nouveau cours');
        $this->assertNull($DB->get_field('aicoach', 'restorepending', ['id' => $copy->id]));
        $this->setUser($student);
        $this->assertCount(1, learner_access::snapshot($copy->cmid)['passages']);
    }

    /**
     * Omitting a source in either wizard preserves other mappings and retains the missing source name.
     */
    public function test_partial_restore_keeps_valid_sources_and_missing_labels(): void {
        [$course, $coach, $sources] = $this->fixture();
        $omitted = 'page_' . $sources[0]->cmid . '_included';
        foreach ([true, false] as $omitfrombackup) {
            [, $copy] = $this->roundtrip(
                $course,
                $coach,
                null,
                false,
                $omitfrombackup ? [$omitted] : [],
                $omitfrombackup ? [] : [$omitted]
            );
            $selected = source_selection::selected($copy->cmid);
            $this->assertCount(2, $selected);
            $this->assertSame([['name' => 'La page', 'modname' => 'page']], source_restore::missing($copy));
            // A second callback must not discard the valid references while review is pending.
            source_restore::resolve($copy->id, static fn(int $id): int => 0, false);
            $this->assertSame($selected, source_selection::selected($copy->cmid));
            source_selection::save($copy->cmid, $selected, $copy->objectives);
            $this->assertCount(2, question_preview::snapshot($copy->cmid)['passages']);
        }
    }

    /**
     * Backing up an unresolved copy preserves warnings, including when its next copy remains in the same course.
     */
    public function test_unresolved_copy_cannot_reconnect_old_foreign_ids(): void {
        [$course, $coach] = $this->fixture();
        [$targetid, $copy] = $this->roundtrip($course, $coach, null, true);
        $target = get_course($targetid);
        [, $second] = $this->roundtrip($target, $copy, $targetid, true);
        $this->assertSame([], source_selection::selected($second->cmid));
        $this->assertSame(source_restore::missing($copy), source_restore::missing($second));
        $this->assertStringNotContainsString('cmid', $second->restorepending);
    }

    /**
     * Global backup user data does not export this activity's attempts or native learner completion states.
     */
    public function test_learner_data_and_completion_states_are_not_restored(): void {
        global $DB;
        [$course, $coach, $sources] = $this->fixture();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $attemptid = $DB->insert_record('aicoach_attempts', (object) [
            'aicoachid' => $coach->id, 'userid' => $student->id, 'status' => 'completed', 'questioncount' => 4,
            'answered' => 4, 'startkey' => str_repeat('a', 64), 'fingerprint' => str_repeat('f', 64),
            'summary' => '[{"private":"Student assessment"}]',
        ]);
        $cm = get_fast_modinfo($course)->get_cm($coach->cmid);
        (new \completion_info($course))->update_state($cm, COMPLETION_COMPLETE, $student->id);
        $this->assertTrue($DB->record_exists('course_modules_completion', ['coursemoduleid' => $coach->cmid]));
        // The same global backup must still carry completion data for other activities.
        $DB->set_field('course_modules', 'completion', COMPLETION_TRACKING_MANUAL, ['id' => $sources[0]->cmid]);
        rebuild_course_cache($course->id, true);
        $pagecm = get_fast_modinfo($course)->get_cm($sources[0]->cmid);
        (new \completion_info($course))->update_state($pagecm, COMPLETION_COMPLETE, $student->id);
        [, $copy] = $this->roundtrip($course, $coach);
        $this->assertFalse($DB->record_exists('aicoach_attempts', ['aicoachid' => $copy->id]));
        $this->assertFalse($DB->record_exists('course_modules_completion', ['coursemoduleid' => $copy->cmid]));
        $this->assertTrue($DB->record_exists('aicoach_attempts', ['id' => $attemptid]));
        $pages = get_fast_modinfo($copy->course)->get_instances_of('page');
        $restoredpage = reset($pages);
        $this->assertEquals(COMPLETION_COMPLETE, $DB->get_field('course_modules_completion', 'completionstate', [
            'coursemoduleid' => $restoredpage->id, 'userid' => $student->id,
        ]));
    }

    /**
     * A mapping to another course, a wrong module type, a deleted module or a missing PDF is never accepted.
     */
    public function test_invalid_mappings_and_deleted_sources_remain_pending(): void {
        global $DB;
        [$course, $coach, $sources] = $this->fixture();
        $othercourse = $this->getDataGenerator()->create_course();
        $foreign = $this->getDataGenerator()->create_module('page', ['course' => $othercourse->id]);
        $oldid = (int) $sources[0]->cmid;
        $cases = [
            [$foreign->cmid, 'page'], [$sources[1]->cmid, 'page'], [999999, 'page'], [$coach->cmid, 'aicoach'],
        ];
        get_file_storage()->delete_area_files(\context_module::instance($sources[2]->cmid)->id, 'mod_resource', 'content');
        $cases[] = [$sources[2]->cmid, 'resource'];
        $DB->set_field('course_modules', 'deletioninprogress', 1, ['id' => $sources[0]->cmid]);
        $cases[] = [$sources[0]->cmid, 'page'];
        foreach ($cases as [$targetid, $type]) {
            $DB->set_field('aicoach', 'restorepending', json_encode(['pending' => [
                ['cmid' => $oldid, 'name' => 'Missing', 'modname' => $type],
            ]]), ['id' => $coach->id]);
            source_restore::resolve($coach->id, static fn(int $id): int => (int) $targetid, false);
            $this->assertSame([], source_selection::selected($coach->cmid));
            $activity = $DB->get_record('aicoach', ['id' => $coach->id]);
            $this->assertCount(1, source_restore::missing($activity));
            $this->assertStringNotContainsString('cmid', $activity->restorepending);
        }
    }

    /**
     * The native course-import pipeline includes the coach and reconnects selected resources in an existing course.
     */
    public function test_native_course_import_with_and_without_sources(): void {
        [$course, $coach] = $this->fixture();
        $g = $this->getDataGenerator();
        $target = $g->create_course();
        $existing = $g->create_module('page', ['course' => $target->id, 'name' => 'La page']);
        [, $copy] = $this->roundtrip($course, $coach, (int) $target->id, false, [], [], true);
        $this->assertNull($copy->restorepending);
        $selected = source_selection::selected($copy->cmid);
        $this->assertCount(3, $selected);
        $this->assertNotContains((int) $existing->cmid, $selected);
        $this->assertCount(3, question_preview::snapshot($copy->cmid)['passages']);
        [, $alone] = $this->roundtrip($course, $coach, (int) $target->id, true, [], [], true);
        $this->assertSame([], source_selection::selected($alone->cmid));
        $this->assertCount(3, source_restore::missing($alone));
    }

    /**
     * A coincidental old module ID on another site cannot bypass the native same-site check.
     */
    public function test_foreign_site_does_not_reuse_coincidental_source_ids(): void {
        global $DB;
        [, $coach, $sources] = $this->fixture();
        $page = $sources[0];
        $DB->set_field('aicoach', 'restorepending', json_encode(['pending' => [
            ['cmid' => $page->cmid, 'name' => 'La page', 'modname' => 'page'],
        ]]), ['id' => $coach->id]);
        source_restore::resolve($coach->id, static fn(int $id): int => 0, false);
        $this->assertSame([], source_selection::selected($coach->cmid));
        $activity = $DB->get_record('aicoach', ['id' => $coach->id]);
        $this->assertSame([['name' => 'La page', 'modname' => 'page']], source_restore::missing($activity));
    }

    /**
     * Invalid review metadata stays blocked rather than silently becoming a valid configuration.
     */
    public function test_malformed_review_metadata_stays_blocked(): void {
        global $DB;
        [, $coach] = $this->fixture();
        foreach (['broken json', '{"missing":"bad"}', '{"pending":42}'] as $value) {
            $DB->set_field('aicoach', 'restorepending', $value, ['id' => $coach->id]);
            source_restore::resolve($coach->id, static fn(int $id): int => 0, false);
            $this->assertSame($value, $DB->get_field('aicoach', 'restorepending', ['id' => $coach->id]));
            $this->assertSame([], source_restore::missing((object) ['restorepending' => $value]));
        }
    }
}
