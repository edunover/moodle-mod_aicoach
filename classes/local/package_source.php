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
 * Read local IMS and SCORM 1.2 launch resources from Moodle's current extracted package.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package_source {
    /** @var string[] Package modules read by this class. */
    public const TYPES = ['imscp', 'scorm'];
    /** @var int Per-file inspection budget for HTML, captions and the manifest. */
    private const MAX_TEXT_FILE = 1000000;
    /** @var int Maximum total text bytes inspected in one package inventory. */
    private const MAX_INVENTORY = 16777216;

    /**
     * Index the current manifest and eligible units without reading tracking data or executing package code.
     *
     * @param \cm_info $cm Accessible Moodle module.
     * @return array Ordered nodes, keyed selectable units and an optional reason for the whole package.
     */
    public static function inventory(\cm_info $cm): array {
        global $CFG, $DB;
        $result = ['nodes' => [], 'units' => [], 'reason' => 'no' . $cm->modname . 'sources'];
        $scorm = $cm->modname === 'scorm';
        $instance = $DB->get_record($cm->modname, ['id' => $cm->instance], '*', MUST_EXIST);
        $component = 'mod_' . $cm->modname;
        $fs = get_file_storage();
        $itemid = $scorm ? 0 : $instance->revision;
        if ($scorm) {
            require_once($CFG->dirroot . '/mod/scorm/locallib.php');
            if ($instance->scormtype !== SCORM_TYPE_LOCAL || $instance->version !== 'SCORM_1.2') {
                $result['reason'] = 'packagescormtype';
                return $result;
            }
            if (!scorm_get_availability_status($instance)[0] || ($instance->lastattemptlock && $instance->maxattempt)) {
                $result['reason'] = 'packagescormrestricted';
                return $result;
            }
            $archive = $fs->get_file($cm->context->id, $component, 'package', 0, '/', $instance->reference);
            if (!$archive || $archive->is_external_file()) {
                return $result;
            }
        } else if (!has_capability('mod/imscp:view', $cm->context)) {
            return $result;
        }
        $manifest = $fs->get_file($cm->context->id, $component, 'content', $itemid, '/', 'imsmanifest.xml');
        if (!$manifest || $manifest->is_external_file() || $manifest->get_filesize() > self::MAX_TEXT_FILE) {
            return $result;
        }
        $items = package_manifest::items($manifest->get_content(), $scorm);
        $scoes = [];
        if ($scorm && $items) {
            $first = reset($items);
            $scoes = $DB->get_records('scorm_scoes', [
                'scorm' => $cm->instance, 'organization' => $first['org'], 'manifest' => $first['manifest'],
            ], '', 'identifier, id, launch');
        }
        $budget = self::MAX_INVENTORY;
        foreach ($items as $id => $item) {
            $node = ['name' => $item['name'], 'units' => [], 'children' => [], 'reason' => ''];
            $result['nodes'][$id] = $node;
            if ($item['parent'] !== '') {
                $result['nodes'][$item['parent']]['children'][] = $id;
            }
            $result['nodes'][$id]['parent'] = $item['parent'];
            if ($item['ref'] === '') {
                continue;
            }
            $path = $item['path'];
            $test = $item['trail'] . '/' . $path;
            if (
                $path === '' || $item['parameters'] !== '' || ($scorm && (!isset($scoes[$id])
                    || package_manifest::path($scoes[$id]->launch, package_manifest::BASE) !== $path))
                    || preg_match('~(?:^|[\s/_.-])(quiz|assessment|testbank|corrigés?|answer.?key|solutions?)\b~iu', $test)
            ) {
                $result['nodes'][$id]['reason'] = 'packageunitunavailable';
                continue;
            }
            $file = self::file($cm, $itemid, $path);
            if (!$file) {
                $result['nodes'][$id]['reason'] = 'packageunitunavailable';
                continue;
            }
            $url = $scorm ? new \moodle_url('/mod/scorm/player.php', ['cm' => $cm->id, 'scoid' => $scoes[$id]->id])
                : \moodle_url::make_pluginfile_url(
                    $cm->context->id,
                    $component,
                    'content',
                    $itemid,
                    $file->get_filepath(),
                    $file->get_filename()
                );
            $base = [
                'label' => $item['name'], 'trail' => $item['trail'], 'file' => $file, 'url' => $url->out(false),
                'revision' => $manifest->get_contenthash() . ':' . $file->get_contenthash(),
            ];
            $identity = $item['org'] . "\n" . $id . "\n" . $path;
            $key = 'u' . substr(hash('sha256', $identity), 0, 63);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $units = [];
            $reason = 'packageunitunavailable';
            if (in_array($ext, ['html', 'htm', 'xhtml'], true)) {
                $html = self::bounded_text($file, $budget);
                [$text, $tracks, $media] = package_page::read($html, $path, $cm->context);
                if ($text !== '') {
                    $units[$key] = $base + ['text' => $text];
                }
                foreach ($tracks as $src => $label) {
                    $track = self::file($cm, $itemid, $src);
                    if (!$track) {
                        continue;
                    }
                    $cues = package_page::captions(self::bounded_text($track, $budget));
                    if ($cues) {
                        $trackkey = 'u' . substr(hash('sha256', $identity . "\n" . $src), 0, 63);
                        $tracklabel = get_string('packagecaptions', 'mod_aicoach', $label);
                        $units[$trackkey] = [
                            'label' => $tracklabel, 'trail' => $item['trail'] . ' — ' . $tracklabel, 'cues' => $cues,
                            'revision' => $base['revision'] . ':' . $track->get_contenthash(),
                        ] + $base;
                    }
                }
                if ($media && !$units) {
                    $reason = 'packagenocaptions';
                }
            } else if (in_array($file->get_mimetype(), ['application/pdf', resource_file::DOCX, resource_file::PPTX], true)) {
                $units[$key] = $base;
            } else if (preg_match('~^(audio|video)/~', $file->get_mimetype())) {
                $reason = 'packagenocaptions';
            }
            $result['nodes'][$id]['units'] = array_keys($units);
            $result['nodes'][$id]['reason'] = $units ? '' : $reason;
            $result['units'] += $units;
        }
        $reasons = array_filter(array_column($result['nodes'], 'reason'));
        if (!$result['units'] && $reasons && !array_diff($reasons, ['packagenocaptions'])) {
            $result['reason'] = 'packagenocaptions';
        }
        return $result;
    }

    /**
     * Locate an already extracted file strictly inside the module's current content area.
     *
     * @param \cm_info $cm Source module.
     * @param int $itemid Current IMS revision or SCORM content area zero.
     * @param string $path Normalised relative path.
     * @return \stored_file|null Local file.
     */
    private static function file(\cm_info $cm, int $itemid, string $path): ?\stored_file {
        $dir = dirname($path);
        $file = get_file_storage()->get_file(
            $cm->context->id,
            'mod_' . $cm->modname,
            'content',
            $itemid,
            $dir === '.' ? '/' : '/' . $dir . '/',
            basename($path)
        );
        return $file && !$file->is_directory() && !$file->is_external_file() ? $file : null;
    }

    /**
     * Enforce per-file and aggregate limits before accessing stored bytes.
     *
     * @param \stored_file $file Local manifest resource.
     * @param int $budget Remaining cumulative text budget.
     * @return string File bytes or empty for an oversized individual file.
     */
    private static function bounded_text(\stored_file $file, int &$budget): string {
        $size = $file->get_filesize();
        if ($size > self::MAX_TEXT_FILE) {
            return '';
        }
        $budget -= $size;
        if ($budget < 0) {
            throw new \moodle_exception('packagebudget', 'mod_aicoach');
        }
        return $file->get_content();
    }

    /**
     * Read a single selected page, Office document, PDF or track, preserving its native citation.
     *
     * @param \cm_info $cm Current module.
     * @param string $key Validated unit key.
     * @param array $unit Inventory entry.
     * @return array Cited passages.
     */
    public static function passages(\cm_info $cm, string $key, array $unit): array {
        $prefix = 'cm' . $cm->id . 'u' . substr($key, 0, 32);
        $name = trim(html_to_text($cm->name, 0));
        $title = $name . ' — ' . $unit['trail'];
        $base = ['url' => $unit['url'], 'revision' => $unit['revision']];
        if (isset($unit['text'])) {
            return [$prefix => ['title' => $title, 'text' => $unit['text']] + $base];
        }
        $parts = [];
        if (isset($unit['cues'])) {
            foreach ($unit['cues'] as $i => [$times, $text]) {
                $parts[$prefix . 't' . $i] = ['title' => $title . ' — ' . $times, 'text' => $text] + $base;
            }
            return $parts;
        }
        $file = $unit['file'];
        if ($file->get_mimetype() === 'application/pdf') {
            if ($file->get_filesize() > pdf_source::MAX_FILE_BYTES) {
                throw new \moodle_exception('pdftoolarge', 'mod_aicoach');
            }
            foreach (pdf_source::page_texts($file->get_content(), $warnings) as $page => $text) {
                $parts[$prefix . 'p' . $page] = ['title' => $title . ' — ' . get_string('pdfpage', 'mod_aicoach', $page),
                    'text' => $text, 'pdftextrepaired' => isset($warnings[$page])] + $base;
            }
        } else {
            foreach (office_source::extract($cm, $file) as $id => $passage) {
                $passage['title'] = $title . substr($passage['title'], strlen($name));
                $parts[$prefix . substr($id, strlen('cm' . $cm->id))] = $base + $passage;
            }
        }
        return $parts;
    }
}
