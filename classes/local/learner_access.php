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
 * Current learner access and bounded source snapshots.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class learner_access {
    /**
     * Require the current, non-guest actor to be allowed to use this activity.
     *
     * @param int $cmid Course module ID.
     * @return \stdClass Activity settings.
     */
    public static function activity(int $cmid): \stdClass {
        global $DB, $USER;
        $cm = get_coursemodule_from_id('aicoach', $cmid, 0, false, MUST_EXIST);
        course_access::require_access((int) $cm->course);
        $info = get_fast_modinfo($cm->course)->get_cm($cmid);
        if (!$info->uservisible) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        if (isguestuser() || !$DB->record_exists('user', ['id' => $USER->id, 'deleted' => 0, 'suspended' => 0])) {
            throw new \moodle_exception('invalidactor', 'mod_aicoach');
        }
        $context = \context_module::instance($cmid);
        require_capability('mod/aicoach:view', $context);
        require_capability('mod/aicoach:attempt', $context);
        $activity = $DB->get_record('aicoach', ['id' => $cm->instance], '*', MUST_EXIST);
        if (!empty($activity->restorepending)) {
            throw new \moodle_exception('restorenotready', 'mod_aicoach');
        }
        return $activity;
    }

    /**
     * Re-extract selected sources with the learner's own permissions.
     *
     * @param int $cmid Course module ID.
     * @param string|null $language Language fixed when the attempt starts.
     * @return array Source snapshot and configuration fingerprint.
     */
    public static function snapshot(int $cmid, ?string $language = null): array {
        global $DB;
        $activity = self::activity($cmid);
        if (
            configuration::errors((array) $activity) || trim($activity->objectives ?? '') === ''
            || strlen($activity->objectives) > 4000
        ) {
            throw new \moodle_exception('coachnotready', 'mod_aicoach');
        }
        if ($activity->progression !== 'constant') {
            throw new \moodle_exception('constantonly', 'mod_aicoach');
        }
        $ids = $DB->get_fieldset_select('aicoach_sources', 'cmid', 'aicoachid = ?', [$activity->id]);
        if (!$ids) {
            throw new \moodle_exception('coachnotready', 'mod_aicoach');
        }
        $snapshot = [
            'cmid' => $cmid,
            'objectives' => $activity->objectives,
            'language' => $language ?? current_language(),
            'initialdifficulty' => (int) $activity->difficulty,
            'progression' => $activity->progression,
            'questioncount' => (int) $activity->maxquestions,
            'historymode' => $activity->historymode,
            'retentiondays' => (int) ($activity->retentiondays ?? 30),
            'passages' => source_material::extract($activity->course, $ids),
        ];
        $snapshot['fingerprint'] = hash('sha256', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        // Keep the 0.3.0 fingerprint stable; this new setting is compared separately on resume.
        $snapshot['maxfollowups'] = (int) ($activity->maxfollowups ?? 3);
        // Wording can be adjusted during an attempt without changing its learning goals or progress.
        $snapshot['languagelevel'] = (int) ($activity->languagelevel ?? configuration::DEFAULT_LANGUAGE_LEVEL);
        return $snapshot;
    }

    /**
     * Refuse changed settings, changed text or revoked source access.
     *
     * @param int $cmid Course module ID.
     * @param \stdClass $attempt Stored attempt.
     * @return array Current snapshot.
     */
    public static function unchanged(int $cmid, \stdClass $attempt): array {
        $snapshot = self::snapshot($cmid, $attempt->language);
        if (
            !hash_equals($attempt->fingerprint, $snapshot['fingerprint'])
            || (int) $attempt->maxfollowups !== $snapshot['maxfollowups']
        ) {
            throw new \moodle_exception('sessionchanged', 'mod_aicoach');
        }
        return $snapshot;
    }
}
