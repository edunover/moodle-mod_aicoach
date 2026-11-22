<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Identify the local main file of a Moodle File resource.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
