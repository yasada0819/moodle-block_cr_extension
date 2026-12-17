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
 * Tests for converting legacy plots (Extension and Configurable Reports' pChart) into charts.
 *
 * Only plan() is tested here: it works on the stored element and the report's columns,
 * without the database.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\legacy_migrator
 */
#[CoversClass(\block_cr_extension\local\legacy_migrator::class)]
final class legacy_migrator_test extends \basic_testcase {

    /** @var string[] Columns of the report the plots belong to. */
    private const COLUMNS = ['grade', 'Score', 'cohort', 'n'];

    /**
     * Plan one element.
     *
     * @param string $plugin
     * @param array $formdata
     * @return array
     */
    private function plan(string $plugin, array $formdata): array {
        return (new legacy_migrator(self::COLUMNS))->plan(['id' => 'e1', 'pluginname' => $plugin, 'formdata' => $formdata],
            'Report');
    }

    /**
     * Extension bar with series rows stored as "index,name"; names keep the report's spelling.
     */
    public function test_bar_with_series(): void {
        $plan = $this->plan('bar', [
            'label_field' => '0,grade',
            'series_field' => ['1,score', ''],
            'series_agg' => ['avg', 'sum'],
            'series_label' => ['平均', ''],
            'bargrouping' => 'stacked',
            'height' => 300,
        ]);
        $this->assertNull($plan['error']);
        $this->assertSame('bar', $plan['charttype']);
        $this->assertSame('grade', $plan['config']['labelcol']);
        $this->assertSame([['column' => 'Score', 'agg' => 'avg', 'label' => '平均']], $plan['config']['series']);
        $this->assertSame('stacked', $plan['config']['bargrouping']);
        $this->assertSame(300, $plan['config']['height']);
    }

    /**
     * pChart line stores 1-based column numbers and becomes a pivot drawn as lines.
     */
    public function test_pchart_line(): void {
        $plan = $this->plan('line', ['xaxis' => '1', 'serieid' => '3', 'yaxis' => '2']);
        $this->assertNull($plan['error']);
        $this->assertSame('pivot', $plan['charttype']);
        $this->assertSame(['grade', 'cohort', 'Score'],
            [$plan['config']['xcol'], $plan['config']['seriescol'], $plan['config']['valuecol']]);
        $this->assertSame('line', $plan['config']['render']);
        $this->assertContains('note_pchartline', $plan['notes']);
    }

    /**
     * pChart pie stores 0-based column numbers; the same column twice means "count".
     */
    public function test_pchart_pie(): void {
        $plan = $this->plan('pie', ['areaname' => '2', 'areavalue' => '3']);
        $this->assertSame(['pie', 'cohort', 'n', 'none'],
            [$plan['charttype'], $plan['config']['labelcol'], $plan['config']['valuecol'], $plan['config']['agg']]);
        $plan = $this->plan('pie', ['areaname' => '2', 'areavalue' => '2']);
        $this->assertSame('count', $plan['config']['agg']);
    }

    /**
     * A missing column or an unknown plot gives a reason instead of a half-made chart.
     */
    public function test_errors(): void {
        $plan = $this->plan('bar', ['label_field' => '0,nosuchcolumn', 'series_field' => ['1,Score']]);
        $this->assertSame(['columnmissing', 'nosuchcolumn'], $plan['error']);
        $this->assertNull($plan['charttype']);

        $plan = $this->plan('line', ['xaxis' => '9', 'serieid' => '1', 'yaxis' => '2']);
        $this->assertSame(['columnmissing', '#9'], $plan['error']);

        $plan = $this->plan('gantt', []);
        $this->assertSame(['unsupportedplot', 'gantt'], $plan['error']);
    }
}
