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

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\privacy\provider::class)]
/**
 * Teacher preparation integration and boundary tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\privacy\provider
 */
final class privacy_test extends \advanced_testcase {

    /**
     * Report processing by core_ai without claiming ownership of its shared records.
     */
    public function test_metadata_and_owned_contexts(): void {
        $this->resetAfterTest();
        $collection = new \core_privacy\local\metadata\collection('mod_aicoach');
        $metadata = \mod_aicoach\privacy\provider::get_metadata($collection)->get_collection();
        $this->assertCount(1, $metadata);
        $this->assertSame('core_ai', $metadata[0]->get_name());
        $user = $this->getDataGenerator()->create_user();
        $this->assertSame([], \mod_aicoach\privacy\provider::get_contexts_for_userid($user->id)->get_contextids());
    }
}
