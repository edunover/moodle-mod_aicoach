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

use mod_aicoach\local\diagnostic_exception;
use mod_aicoach\local\question_preview;

#[\PHPUnit\Framework\Attributes\CoversClass(diagnostic_exception::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(question_preview::class)]
/**
 * Failure reasons, developer visibility and sensitive-data boundaries.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\diagnostic_exception
 * @covers     \mod_aicoach\local\question_preview
 */
final class diagnostic_exception_test extends \advanced_testcase {
    /**
     * Parse a failed response and return safe diagnostic metadata.
     *
     * @param string $response Untrusted response.
     * @param string $reason Expected diagnostic identifier.
     * @param string $errorcode Expected user-facing language string.
     * @return array Diagnostic metadata.
     */
    private function failure(string $response, string $reason, string $errorcode = 'invalidairesponse'): array {
        $passages = ['cm24' => ['text' => 'Socrates questioned beliefs.', 'title' => 'Socrates', 'url' => '/source/24']];
        try {
            question_preview::parse($response, $passages);
            $this->fail('Invalid response accepted');
        } catch (diagnostic_exception $exception) {
            $this->assertSame($errorcode, $exception->errorcode);
            $this->assertSame(get_string($errorcode, 'mod_aicoach'), $exception->getMessage());
            $data = json_decode($exception->debuginfo, true);
            $this->assertSame($reason, $data['reason']);
            $this->assertSame(strlen($response), $data['response_bytes']);
            $this->assertSame(hash('sha256', $response), $data['response_sha256']);
            $this->assertStringNotContainsString('Secret course text', $exception->debuginfo);
            return $data;
        }
    }

    /**
     * Invalid JSON, wrong root types and oversized responses have distinct reasons.
     */
    public function test_json_failures(): void {
        $this->resetAfterTest();
        $cases = [
            ['{"question":"Secret course text"', 'invalid_json'],
            ["\xEF\xBB\xBF{}", 'invalid_json'],
            ["\xFF", 'invalid_json'],
            ['[]', 'json_not_object'],
            ['null', 'json_not_object'],
            ['"Secret course text"', 'json_not_object'],
            [str_repeat('x', 24001), 'response_too_large'],
        ];
        foreach ($cases as [$response, $reason]) {
            $data = $this->failure($response, $reason);
            if ($reason === 'invalid_json') {
                $this->assertNotSame(JSON_ERROR_NONE, $data['json_error_code']);
                $this->assertNotEmpty($data['json_error_message']);
                $this->assertSame(str_starts_with($response, "\xEF\xBB\xBF"), $data['utf8_bom']);
            }
        }
    }

    /**
     * The requested empty-object fallback is different from a formatting failure.
     */
    public function test_no_grounded_question(): void {
        $this->resetAfterTest();
        $this->failure('{}', 'no_grounded_question', 'ainogroundedquestion');
    }

    /**
     * A report identifies the failing field and its measured character limit.
     */
    public function test_field_failures(): void {
        $this->resetAfterTest();
        $valid = [
            'question' => 'Question ?', 'answer' => 'Answer.', 'sourceid' => 'cm24', 'quote' => 'Socrates questioned beliefs.',
        ];
        $cases = [
            ['answer', null, 'field_not_string'],
            ['answer', ['Secret course text'], 'field_not_string'],
            ['question', '   ', 'empty_field'],
            ['question', str_repeat('é', 1001), 'field_too_long'],
            ['answer', str_repeat('a', 3001), 'field_too_long'],
            ['sourceid', str_repeat('a', 61), 'field_too_long'],
            ['quote', str_repeat('a', 2001), 'field_too_long'],
        ];
        foreach ($cases as [$field, $value, $reason]) {
            $response = $valid;
            $response[$field] = $value;
            $data = $this->failure(json_encode($response), $reason);
            $this->assertSame($field, $data['field']);
            if ($reason === 'field_too_long') {
                $this->assertSame(\core_text::strlen($value), $data['length']);
                $this->assertSame($data['maximum_length'] + 1, $data['length']);
            }
        }
        $missing = $valid;
        unset($missing['quote']);
        $this->assertSame('quote', $this->failure(json_encode($missing), 'missing_field')['field']);
        $extra = $valid + ['Secret course text' => 'Extra field'];
        $this->assertSame(5, $this->failure(json_encode($extra), 'unexpected_fields')['field_count']);
    }

    /**
     * Citation diagnostics reveal the failed check without revealing the source.
     */
    public function test_citation_failures(): void {
        $this->resetAfterTest();
        $valid = [
            'question' => 'Question ?', 'answer' => 'Answer.', 'sourceid' => 'cm24', 'quote' => 'Socrates questioned beliefs.',
        ];
        $cases = [
            ['sourceid', 'Secret course text', 'unknown_source', 'invalidaisource'],
            ['quote', 'abcd', 'quote_too_short', 'invalidaiquoteshort'],
            ['quote', 'Secret course text', 'quote_not_found', 'invalidaiquote'],
        ];
        foreach ($cases as [$field, $value, $reason, $errorcode]) {
            $response = $valid;
            $response[$field] = $value;
            $this->failure(json_encode($response), $reason, $errorcode);
        }
    }

    /**
     * Developer reports are silent unless the native developer level is enabled.
     */
    public function test_debug_level_required(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $exception = new diagnostic_exception('invalidairesponse', 'invalid_json');
        foreach ([DEBUG_NONE, DEBUG_NORMAL, DEBUG_ALL] as $level) {
            // Moodle 5.0+ aliases DEBUG_ALL to DEBUG_DEVELOPER.
            if ($level === DEBUG_DEVELOPER) {
                continue;
            }
            $CFG->debug = $level;
            diagnostic_exception::report($exception);
            $this->assertDebuggingNotCalled();
        }
        $CFG->debug = DEBUG_DEVELOPER;
        diagnostic_exception::report($exception);
        $this->assertDebuggingCalled(null, DEBUG_DEVELOPER);
    }

    /**
     * A course teacher does not receive site developer diagnostics.
     */
    public function test_site_configuration_permission_required(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->setUser($teacher);
        $CFG->debug = DEBUG_DEVELOPER;
        $CFG->debugdisplay = true;
        $exception = new diagnostic_exception('invalidairesponse', 'invalid_json');
        $this->assertSame(get_string('invalidairesponse', 'mod_aicoach'), $exception->getMessage());
        diagnostic_exception::report($exception);
        $this->assertDebuggingNotCalled();
    }

    /**
     * Reports are sent to Moodle even when browser debug display is disabled.
     */
    public function test_logging_without_browser_display(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->debug = DEBUG_DEVELOPER;
        $CFG->debugdisplay = false;
        try {
            question_preview::parse('{"question":"Secret course text"', []);
            $this->fail('Invalid JSON accepted');
        } catch (diagnostic_exception $exception) {
            diagnostic_exception::report($exception);
        }
        $messages = $this->getDebuggingMessages();
        $this->assertDebuggingCalled(null, DEBUG_DEVELOPER);
        $this->assertStringContainsString('invalid_json', $messages[0]->message);
        $this->assertStringContainsString('installed_plugin_version', $messages[0]->message);
        $this->assertStringNotContainsString('Secret course text', $messages[0]->message . $messages[0]->from);
    }

    /**
     * Arbitrary native exception debuginfo and messages must not enter our report.
     */
    public function test_other_exception_details_are_not_copied(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->debug = DEBUG_DEVELOPER;
        $exception = new \moodle_exception('aifailed', 'mod_aicoach', '', null, 'Secret course text sk-private');
        diagnostic_exception::report($exception);
        $messages = $this->getDebuggingMessages();
        $this->assertDebuggingCalled(null, DEBUG_DEVELOPER);
        $this->assertStringContainsString('aifailed', $messages[0]->message);
        $this->assertStringNotContainsString('sk-private', $messages[0]->message . $messages[0]->from);
    }
}
