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

use mod_aicoach\local\source_catalog;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\source_catalog::class)]
/**
 * Course inventory isolation and permission tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
