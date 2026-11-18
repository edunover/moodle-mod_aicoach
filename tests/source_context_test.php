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

use mod_aicoach\local\source_context;
use mod_aicoach\local\source_limits;

#[\PHPUnit\Framework\Attributes\CoversClass(source_context::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(source_limits::class)]
/**
 * Exact text preservation, bounded retrieval, stable references and document coverage.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\source_context
 * @covers     \mod_aicoach\local\source_limits
 */
final class source_context_test extends \advanced_testcase {
    /**
     * Administrator choices are bounded; invalid stored values revert to safe defaults.
     */
    public function test_limits_and_invalid_settings(): void {
        $this->resetAfterTest();
        $cases = [
            ['maxcorpusbytes', source_limits::CORPUS_BYTES, 500000],
            ['maxsourcepassages', source_limits::PASSAGES, 1000],
            ['questioncontextbytes', source_limits::CONTEXT_BYTES, 16000],
        ];
        foreach ($cases as [$name, $options, $default]) {
            $this->assertSame($default, source_limits::get($name));
            foreach ($options as $value) {
                set_config($name, $value, 'mod_aicoach');
                $this->assertSame($value, source_limits::get($name));
            }
            foreach ([-1, 0, 'invalid', '1.5', 99999999] as $value) {
                set_config($name, $value, 'mod_aicoach');
                $this->assertSame($default, source_limits::get($name));
            }
        }
        source_limits::check(500000, 1000);
        $cases = [[500001, 1000, 'corpusbytesexceeded'], [1, 1001, 'corpuspassagesexceeded']];
        foreach ($cases as [$bytes, $count, $key]) {
            try {
                source_limits::check($bytes, $count);
                $this->fail('Limit accepted.');
            } catch (\moodle_exception $exception) {
                $this->assertSame($key, $exception->errorcode);
                $this->assertSame($key === 'corpusbytesexceeded' ? 500001 : 1001, $exception->a->used);
            }
        }
    }

    /**
     * Accents, emoji, newlines and long words survive splitting exactly, with stable IDs and source links.
     */
    public function test_chunks_preserve_all_bytes_and_links(): void {
        $this->resetAfterTest();
        $texts = [str_repeat("Éducation 🧭 et compréhension.\n", 2000), str_repeat('é', 10000)];
        foreach ($texts as $text) {
            $source = ['title' => 'Cours', 'text' => $text, 'url' => '/mod/page/view.php?id=10', 'revision' => 'abc'];
            $chunks = source_context::chunks(['cm10' => $source]);
            $this->assertGreaterThan(1, count($chunks));
            $this->assertSame($text, implode('', array_column($chunks, 'text')));
            foreach ($chunks as $id => $chunk) {
                $this->assertLessThanOrEqual(4000, strlen($chunk['text']));
                $this->assertTrue(mb_check_encoding($chunk['text'], 'UTF-8'));
                $this->assertSame($source['url'], $chunk['url']);
                $this->assertSame('abc', $chunk['revision']);
                $this->assertSame($chunk, source_context::resolve(['cm10' => $source], $id));
            }
            $this->assertSame($chunks, source_context::chunks(['cm10' => $source]));
            $this->assertSame($source, source_context::resolve(['cm10' => $source], 'cm10'));
            $this->assertNull(source_context::resolve(['cm10' => $source], 'cm99c1s1'));
        }
    }

    /**
     * Budgets count encoded JSON, not characters; unrelated source URLs never enter the payload.
     */
    public function test_bounded_payload_and_complete_corpus(): void {
        $this->resetAfterTest();
        $text = str_repeat('Pensée critique : une proposition à examiner. ', 3000);
        $corpus = ['cm1' => ['title' => 'Cours', 'text' => $text, 'url' => 'PRIVATE_URL']];
        foreach (source_limits::CONTEXT_BYTES as $maximum) {
            set_config('questioncontextbytes', $maximum, 'mod_aicoach');
            $selected = source_context::select($corpus, 'Pensée critique');
            $payload = json_encode(source_context::payload($selected['passages']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->assertLessThanOrEqual($maximum, strlen($payload));
            $this->assertStringNotContainsString('PRIVATE_URL', $payload);
            $this->assertArrayHasKey($selected['targetid'], $selected['passages']);
            $this->assertLessThan(count(source_context::chunks($corpus)), count($selected['passages']));
            $this->assertSame($text, $corpus['cm1']['text']);
        }
    }

    /**
     * Objective terms choose relevant text within equally used documents; accepted sources then rotate fairly.
     */
    public function test_objective_relevance_and_document_rotation(): void {
        $this->resetAfterTest();
        $corpus = [
            'cm1ch1' => ['title' => 'Autre sujet', 'text' => 'Une notion différente.', 'url' => '/1'],
            'cm1ch2' => ['title' => 'Planification', 'text' => 'Le cron exécute les tâches planifiées.', 'url' => '/2'],
            'cm2' => ['title' => 'Autre document', 'text' => 'Les notifications sont envoyées.', 'url' => '/3'],
        ];
        $used = [];
        $targets = [];
        for ($i = 0; $i < 3; $i++) {
            $selection = source_context::select($corpus, 'Comprendre le cron', $used);
            $used[] = $selection['targetid'];
            $targets[] = $selection['targetid'];
        }
        $this->assertSame(['cm1ch2', 'cm2', 'cm1ch1'], $targets);
        $first = source_context::select($corpus, 'Comprendre le cron');
        $second = source_context::select($corpus, 'Comprendre le cron', [], 1);
        $this->assertNotSame($first['targetid'], $second['targetid']);
        $this->assertSame($first, source_context::select($corpus, 'Comprendre le cron'));
    }

    /**
     * Long titles and escaped text remain bounded, without cutting a UTF-8 character or losing a byte.
     */
    public function test_json_expansion_and_index_count_limit(): void {
        $this->resetAfterTest();
        $text = str_repeat("\t\n\x1b", 4000);
        $corpus = ['cm1' => ['title' => str_repeat('é', 255), 'text' => $text, 'url' => '/1']];
        $chunks = source_context::chunks($corpus);
        $this->assertSame($text, implode('', array_column($chunks, 'text')));
        $selected = source_context::select($corpus, 'contexte');
        $payload = json_encode(source_context::payload($selected['passages']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertLessThanOrEqual(16000, strlen($payload));
        set_config('maxsourcepassages', 100, 'mod_aicoach');
        $corpus['cm1']['text'] = str_repeat('x', 400001);
        $this->expectException(\moodle_exception::class);
        $counts = (object) ['used' => 101, 'limit' => 100];
        $this->expectExceptionMessage(get_string('corpuspassagesexceeded', 'mod_aicoach', $counts));
        source_context::chunks($corpus);
    }
}
