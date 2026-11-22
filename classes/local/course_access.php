<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Check access without changing the course or theme of the current output page.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
