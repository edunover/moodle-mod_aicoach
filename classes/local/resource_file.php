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
 * Identify the local main file of a Moodle File resource.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class resource_file {
    /** @var string Open XML Word document MIME type. */
    public const DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    /** @var string Open XML presentation MIME type. */
    public const PPTX = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';

    /**
     * Read file metadata without fetching external aliases or selecting secondary files.
     *
     * @param \cm_info $cm File resource.
     * @return \stored_file|null Supported local file.
     */
    public static function main_file(\cm_info $cm): ?\stored_file {
        $files = get_file_storage()->get_area_files(
            $cm->context->id,
            'mod_resource',
            'content',
            0,
            'sortorder DESC, id ASC',
            false
        );
        $file = reset($files);
        $types = ['application/pdf', self::DOCX, self::PPTX];
        if (!$file || $file->is_external_file() || !in_array($file->get_mimetype(), $types, true)) {
            return null;
        }
        return $file;
    }
}
