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

namespace mod_aicoach\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\contextlist;

/**
 * Declare native AI processing; this module owns no persistent personal records.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_user_data_provider {
    /**
     * Declare data passed to the subsystem that owns its storage and privacy operations.
     *
     * @param collection $collection Metadata collection.
     * @return collection Updated metadata.
     */
    public static function get_metadata(collection $collection): collection {
        return $collection->add_subsystem_link('core_ai', [
            'userid' => 'privacy:metadata:core_ai:userid',
            'contextid' => 'privacy:metadata:core_ai:contextid',
            'prompt' => 'privacy:metadata:core_ai:prompt',
            'generatedcontent' => 'privacy:metadata:core_ai:generatedcontent',
        ], 'privacy:metadata:core_ai');
    }

    /**
     * The selection table contains course configuration, not user records.
     *
     * @param int $userid User being queried.
     * @return contextlist Empty list; core_ai locates its own records.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    /**
     * No personal records are owned by this module; core_ai exports its own logs.
     *
     * @param approved_contextlist $contextlist Approved request.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
    }

    /**
     * No module-owned personal records to delete; never delete shared AI logs here.
     *
     * @param \context $context Approved context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
    }

    /**
     * Core AI manages deletion of its own records.
     *
     * @param approved_contextlist $contextlist Approved request.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
    }
}
