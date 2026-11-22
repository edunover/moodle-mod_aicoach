<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach;

use mod_aicoach\local\source_catalog;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\source_catalog::class)]
/**
 * Course inventory isolation and permission tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 * @covers     \mod_aicoach\local\source_catalog
 */
final class source_catalog_test extends \advanced_testcase {
    /**
     * Only the requested course is returned, excluding the coach.
     */
    public function test_course_isolation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $other = $generator->create_course();
        $page = $generator->create_module('page', ['course' => $course->id]);
        $generator->create_module('page', ['course' => $other->id]);
        $generator->create_module('aicoach', ['course' => $course->id]);
        $catalog = source_catalog::list_for_teacher($course->id);
        $this->assertCount(1, $catalog);
        $this->assertTrue($catalog[$page->cmid]['supported']);
    }

    /**
     * Learners cannot inspect the teacher inventory.
     */
    public function test_student_is_denied(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $this->expectException(\required_capability_exception::class);
        source_catalog::list_for_teacher($course->id);
    }
}
