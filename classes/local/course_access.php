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

namespace mod_aicoach\local;

/**
 * Check access without changing the course or theme of the current output page.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_access {
    /**
     * Recheck authentication and course access after the controller's course login.
     *
     * Controllers must call require_login with their course and module before any
     * output setup. Services can then repeat these checks without resetting PAGE.
     *
     * @param int $courseid Course being read.
     * @return \stdClass Accessible course record.
     */
    public static function require_access(int $courseid): \stdClass {
        global $DB, $USER;
        // No course argument: Moodle explicitly supports this call after theme setup.
        require_login(null, false, null, false, true);
        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
        if (!empty($course->deletioninprogress)) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        if ($courseid !== SITEID && !can_access_course($course, null, '', true)) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        if ($courseid !== SITEID && \core\session\manager::is_loggedinas()) {
            if (
                $USER->loginascontext->contextlevel === CONTEXT_COURSE
                && (int) $USER->loginascontext->instanceid !== $courseid
            ) {
                throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
            }
            $realuser = \core\session\manager::get_realuser();
            $context = \context_course::instance($courseid);
            if (
                !is_enrolled($context, $realuser->id, '', true)
                && !is_viewing($context, $realuser->id) && !is_siteadmin($realuser->id)
            ) {
                throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
            }
        }
        return $course;
    }
}
