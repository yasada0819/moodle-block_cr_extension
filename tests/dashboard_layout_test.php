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

namespace block_cr_extension\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for dashboard layout normalisation (the layout comes from the browser).
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\dashboard
 */
#[CoversClass(\block_cr_extension\local\dashboard::class)]
final class dashboard_layout_test extends \basic_testcase {

    /**
     * Rows get exactly cols cells; bad cells become empty.
     */
    public function test_normalise_layout(): void {
        $layout = dashboard::normalise_layout(['rows' => [
            ['cols' => 3, 'cells' => [
                ['type' => 'chart', 'chartid' => '7'],
                ['type' => 'chart', 'chartid' => 0],
                ['type' => 'table', 'reportid' => 4, 'rows' => 33],
                ['type' => 'chart', 'chartid' => 8],
            ]],
            ['cols' => 9, 'cells' => []],
            'not a row',
            ['cols' => 1, 'cells' => [['type' => 'script', 'text' => 'x']]],
        ]]);
        $this->assertCount(3, $layout['rows']);
        $this->assertSame(['type' => 'chart', 'chartid' => 7], $layout['rows'][0]['cells'][0]);
        $this->assertSame(['type' => 'empty'], $layout['rows'][0]['cells'][1]);
        $this->assertSame(['type' => 'table', 'reportid' => 4, 'rows' => 10], $layout['rows'][0]['cells'][2]);
        $this->assertCount(3, $layout['rows'][0]['cells'], 'extra cells dropped');
        $this->assertSame(dashboard::MAX_COLS, $layout['rows'][1]['cols']);
        $this->assertCount(dashboard::MAX_COLS, $layout['rows'][1]['cells']);
        $this->assertSame(['type' => 'empty'], $layout['rows'][2]['cells'][0]);
    }

    /**
     * Text cells keep their format (markdown unless html) and are cut at MAX_TEXT.
     */
    public function test_text_cells(): void {
        $long = str_repeat('あ', dashboard::MAX_TEXT + 5);
        $layout = dashboard::normalise_layout(['rows' => [['cols' => 2, 'cells' => [
            ['type' => 'text', 'format' => 'html', 'text' => '<b>x</b>'],
            ['type' => 'text', 'format' => 'other', 'text' => $long],
        ]]]]);
        $this->assertSame('html', $layout['rows'][0]['cells'][0]['format']);
        $this->assertSame('markdown', $layout['rows'][0]['cells'][1]['format']);
        $this->assertSame(dashboard::MAX_TEXT, \core_text::strlen($layout['rows'][0]['cells'][1]['text']));
    }

    /**
     * No more than MAX_ROWS rows are kept.
     */
    public function test_max_rows(): void {
        $rows = array_fill(0, dashboard::MAX_ROWS + 3, ['cols' => 1, 'cells' => []]);
        $this->assertCount(dashboard::MAX_ROWS, dashboard::normalise_layout(['rows' => $rows])['rows']);
    }
}
