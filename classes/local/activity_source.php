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
 * Read explicitly selected parts of Lesson, Wiki and Database activities as the current reader.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class activity_source {
    /** @var array Module name to selection key prefix and native restore mapping. */
    public const TYPES = [
        'lesson' => ['l', 'lesson_page'],
        'wiki' => ['w', 'wiki_page'],
        'forum' => ['p', 'forum_post'],
        'data' => ['d', 'data_content'],
    ];

    /**
     * List authorised checkboxes without extracting all of the course content.
     *
     * @param \cm_info $cm Source module.
     * @param array|null $records Receives field labels grouped by Database record ID.
     * @return array Labels by portable selection key.
     */
    public static function entries(\cm_info $cm, ?array &$records = null): array {
        $items = self::items($cm, null);
        $entries = [];
        $records = [];
        foreach ($items as $id => $item) {
            $key = self::TYPES[$cm->modname][0] . $id;
            $entries[$key] = $item['title'];
            if (isset($item['discussionid'])) {
                $records[$item['discussionid']]['name'] = $item['discussion'];
                $records[$item['discussionid']]['items'][$key] = $item['subject'];
            }
            if (isset($item['recordid'])) {
                $records[$item['recordid']][$key] = $item['fieldname'];
            }
        }
        return $entries;
    }

    /**
     * Recheck access to the selected item, normalise its text and build its citation.
     *
     * @param \cm_info $cm Source module.
     * @param string $key Stored selection key.
     * @return array Source passage.
     */
    public static function passage(\cm_info $cm, string $key): array {
        $id = (int) substr($key, 1);
        if ($key !== self::TYPES[$cm->modname][0] . $id || $id < 1) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        $items = self::items($cm, $id);
        if (!isset($items[$id])) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        $passage = self::format_passage($cm, $items[$id]);
        if ($passage === null) {
            throw new \moodle_exception('emptysource', 'mod_aicoach');
        }
        return $passage;
    }

    /**
     * Read only explicitly selected cells, in bounded batches and in the original citation order.
     *
     * @param \cm_info $cm Authorised Database activity.
     * @param array $keys Selected cell keys in this activity.
     * @return \Generator Nonempty passages by cell key.
     */
    public static function database_passages(\cm_info $cm, array $keys): \Generator {
        if ($cm->modname !== 'data' || !has_capability(source_catalog::VIEW_CAPABILITIES['data'], $cm->context)) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        foreach (array_chunk(array_unique($keys), 32) as $batch) {
            $ids = [];
            foreach ($batch as $key) {
                if (!preg_match('/^d([1-9][0-9]{0,18})$/D', $key, $match)) {
                    throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
                }
                $ids[$key] = (int) $match[1];
            }
            $items = self::database($cm, array_values($ids));
            foreach ($ids as $key => $id) {
                if (!isset($items[$id])) {
                    throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
                }
                $passage = self::format_passage($cm, $items[$id]);
                if ($passage !== null) {
                    yield $key => $passage;
                }
            }
        }
    }

    /**
     * Convert an authorised item into a cited passage when its field contains readable text.
     *
     * @param \cm_info $cm Source module.
     * @param array $item Authorised source item.
     * @return array|null Plain text and citation, or null for an empty field.
     */
    private static function format_passage(\cm_info $cm, array $item): ?array {
        $text = source_material::plain_text($item['content'], $item['format'], $cm->context, false);
        if ($text === '') {
            return null;
        }
        return [
            'title' => trim(html_to_text($cm->name, 0)) . ' — ' . $item['title'],
            'text' => $text, 'url' => $item['url']->out(false), 'revision' => (string) $item['revision'],
        ];
    }

    /**
     * Select a module-specific reader after checking the native capability.
     *
     * @param \cm_info $cm Source module.
     * @param int|null $id Request a single item with content, or list available items.
     * @return array Authorised items.
     */
    private static function items(\cm_info $cm, ?int $id): array {
        if (!has_capability(source_catalog::VIEW_CAPABILITIES[$cm->modname], $cm->context)) {
            return [];
        }
        return match ($cm->modname) {
            'lesson' => self::lesson($cm, $id),
            'wiki' => self::wiki($cm, $id),
            'forum' => self::forum($cm, $id),
            'data' => self::database($cm, $id === null ? null : [$id]),
        };
    }

    /**
     * Read content pages only, applying effective user and group overrides without starting an attempt.
     *
     * @param \cm_info $cm Lesson module.
     * @param int|null $id Selected page ID.
     * @return array Visible content pages.
     */
    private static function lesson(\cm_info $cm, ?int $id): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/lesson/locallib.php');
        require_once($CFG->dirroot . '/mod/lesson/pagetypes/branchtable.php');
        $lesson = \lesson::load($cm->instance);
        $lesson->update_effective_access($USER->id);
        if (!$lesson->can_manage()) {
            if (
                $lesson->get_time_restriction_status() || $lesson->get_password_restriction_status('')
                || $lesson->get_dependencies_restriction_status()
            ) {
                return [];
            }
            if (!$lesson->retake && !$lesson->modattempts && $lesson->count_user_retries($USER->id)) {
                return [];
            }
            if ($lesson->timelimit) {
                $timers = $lesson->get_user_timers($USER->id, 'starttime DESC', '*', 0, 1);
                $timer = reset($timers);
                if (!$timer || $timer->completed || time() >= $timer->starttime + $lesson->timelimit) {
                    return [];
                }
            }
        }
        if ($id === null) {
            $items = [];
            foreach ($lesson->load_all_pages() as $page) {
                if ((int) $page->qtype === (int) LESSON_PAGE_BRANCHTABLE) {
                    $items[$page->id] = ['title' => $page->title];
                }
            }
            return $items;
        }
        $page = $DB->get_record('lesson_pages', ['id' => $id, 'lessonid' => $cm->instance, 'qtype' => LESSON_PAGE_BRANCHTABLE]);
        return $page ? [$id => [
            'title' => $page->title, 'content' => $page->contents, 'format' => $page->contentsformat,
            'revision' => $page->timemodified,
            'url' => new \moodle_url('/mod/lesson/view.php', ['id' => $cm->id, 'pageid' => $id]),
        ]] : [];
    }

    /**
     * Read selected public posts through the native per-reader visibility checks.
     *
     * @param \cm_info $cm Forum course module.
     * @param int|null $id Post to read, or null to list selectable subjects.
     * @return array Accessible messages keyed by post ID.
     */
    private static function forum(\cm_info $cm, ?int $id): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $forum = $DB->get_record('forum', ['id' => $cm->instance], '*', MUST_EXIST);
        $columns = $id === null ? '' : ', p.message, p.messageformat';
        $sql = "SELECT p.id, p.discussion, p.parent, p.userid, p.subject, p.modified, p.privatereplyto, p.deleted $columns
                  FROM {forum_posts} p JOIN {forum_discussions} d ON d.id = p.discussion
                 WHERE d.forum = ? AND p.deleted = 0 AND p.privatereplyto = 0";
        $params = [$forum->id];
        if ($id !== null) {
            $sql .= " AND p.id = ?";
            $params[] = $id;
        }
        $items = [];
        $discussion = null;
        $posts = $DB->get_recordset_sql($sql . ' ORDER BY d.id, p.created, p.id', $params);
        try {
            foreach ($posts as $post) {
                if (!$discussion || $discussion->id != $post->discussion) {
                    $discussion = $DB->get_record('forum_discussions', ['id' => $post->discussion, 'forum' => $forum->id]);
                }
                if (!$discussion || !forum_user_can_see_post($forum, $discussion, $post, null, $cm)) {
                    continue;
                }
                $items[$post->id] = [
                    'title' => $discussion->name . ' — ' . $post->subject,
                    'discussionid' => $discussion->id, 'discussion' => $discussion->name, 'subject' => $post->subject,
                ];
                if ($id !== null) {
                    $items[$id] += [
                        'content' => $post->message, 'format' => (int) $post->messageformat, 'revision' => $post->modified,
                        'url' => new \moodle_url('/mod/forum/discuss.php', ['d' => $discussion->id], 'p' . $id),
                    ];
                }
            }
        } finally {
            $posts->close();
        }
        return $items;
    }

    /**
     * Check the native subwiki permission before offering a title or reading the current version.
     *
     * @param \cm_info $cm Wiki module.
     * @param int|null $id Selected page ID.
     * @return array Readable wiki pages.
     */
    private static function wiki(\cm_info $cm, ?int $id): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/wiki/locallib.php');
        $wiki = wiki_get_wiki($cm->instance);
        $sql = "SELECT p.id, p.title, p.subwikiid, s.wikiid, s.groupid, s.userid
                  FROM {wiki_pages} p JOIN {wiki_subwikis} s ON s.id = p.subwikiid
                 WHERE s.wikiid = ?";
        $params = [$cm->instance];
        if ($id !== null) {
            $sql .= " AND p.id = ?";
            $params[] = $id;
        }
        $items = [];
        $visible = [];
        $labels = [];
        foreach ($DB->get_records_sql($sql . " ORDER BY p.title, p.id", $params) as $page) {
            $visible[$page->subwikiid] ??= wiki_user_can_view($page, $wiki);
            if (!$visible[$page->subwikiid]) {
                continue;
            }
            if ($id === null) {
                if (!isset($labels[$page->subwikiid])) {
                    $parts = [];
                    if ($page->groupid && ($name = groups_get_group_name($page->groupid))) {
                        $parts[] = $name;
                    }
                    if ($page->userid && ($owner = \core_user::get_user($page->userid))) {
                        $parts[] = fullname($owner);
                    }
                    $labels[$page->subwikiid] = $parts ? ' — ' . implode(' · ', $parts) : '';
                }
                $items[$page->id] = ['title' => $page->title . $labels[$page->subwikiid]];
            } else if ($version = wiki_get_current_version($id)) {
                $html = $version->content;
                if ($version->contentformat !== 'html') {
                    $parsed = wiki_parse_content($version->contentformat, $html, ['swid' => $page->subwikiid, 'pageid' => $id]);
                    $html = $parsed['parsed_text'];
                }
                $items[$id] = [
                    'title' => $page->title, 'content' => $html, 'format' => FORMAT_HTML,
                    'revision' => $version->id, 'url' => new \moodle_url('/mod/wiki/view.php', ['pageid' => $id]),
                ];
            }
        }
        return $items;
    }

    /**
     * Read only text and textarea cells of accessible entries. Each cell is selected independently.
     *
     * @param \cm_info $cm Database module.
     * @param array|null $ids Selected data_content IDs, or null to list available labels.
     * @return array Readable text fields by cell ID.
     */
    private static function database(\cm_info $cm, ?array $ids): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/data/lib.php');
        require_once($CFG->dirroot . '/mod/data/locallib.php');
        $data = $DB->get_record('data', ['id' => $cm->instance], '*', MUST_EXIST);
        $manage = has_capability('mod/data:manageentries', $cm->context);
        [$available] = data_get_time_availability_status($data, $manage, $cm->context);
        if (!$available) {
            return [];
        }
        $needsentries = $data->requiredentriestoview && data_get_entries_left_to_view($data, data_numentries($data), $manage);
        $columns = $ids === null ? '' : ', c.content, c.content1';
        $sql = "SELECT c.id, r.id AS recordid, r.userid, r.groupid, r.timemodified, f.name, f.type $columns
                  FROM {data_records} r
                  JOIN {data_content} c ON c.recordid = r.id
                  JOIN {data_fields} f ON f.id = c.fieldid AND f.dataid = r.dataid
                 WHERE r.dataid = ? AND f.type IN ('text', 'textarea')";
        $params = [$cm->instance];
        if ($data->approval) {
            $sql .= " AND r.approved = 1";
        }
        if ($needsentries) {
            $sql .= " AND r.userid = ?";
            $params[] = $USER->id;
        }
        if ($ids !== null) {
            [$insql, $cellparams] = $DB->get_in_or_equal($ids);
            $sql .= " AND c.id $insql";
            $params = array_merge($params, $cellparams);
        }
        $items = [];
        $groups = [0 => true];
        foreach ($DB->get_records_sql($sql . " ORDER BY r.id, f.id", $params) as $cell) {
            $groups[$cell->groupid] ??= groups_group_visible($cell->groupid, $cm->get_course(), $cm);
            if (!$groups[$cell->groupid]) {
                continue;
            }
            $title = get_string('sourcerecord', 'mod_aicoach', $cell->recordid) . ' — ' . $cell->name;
            $items[$cell->id] = ['title' => $title, 'recordid' => $cell->recordid, 'fieldname' => $cell->name];
            if ($ids !== null) {
                $items[$cell->id] += [
                    'content' => (string) $cell->content,
                    'format' => $cell->type === 'textarea' ? (int) $cell->content1 : FORMAT_PLAIN,
                    'url' => new \moodle_url('/mod/data/view.php', ['d' => $data->id, 'rid' => $cell->recordid]),
                    'revision' => $cell->timemodified,
                ];
            }
        }
        return $items;
    }
}
