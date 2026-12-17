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
 * Tests for the aggregation shared by the chart types.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\aggregator
 */
#[CoversClass(\block_cr_extension\local\aggregator::class)]
final class aggregator_test extends \basic_testcase {

    /**
     * Each method on the same values.
     */
    public function test_aggregate(): void {
        $values = [4, 1, 3, 2, 10];
        $this->assertEqualsWithDelta(4.0, aggregator::aggregate($values, 'none'), 1e-9, 'none = first value');
        $this->assertEqualsWithDelta(5.0, aggregator::aggregate($values, 'count'), 1e-9);
        $this->assertEqualsWithDelta(20.0, aggregator::aggregate($values, 'sum'), 1e-9);
        $this->assertEqualsWithDelta(4.0, aggregator::aggregate($values, 'avg'), 1e-9);
        $this->assertEqualsWithDelta(1.0, aggregator::aggregate($values, 'min'), 1e-9);
        $this->assertEqualsWithDelta(10.0, aggregator::aggregate($values, 'max'), 1e-9);
        $this->assertEqualsWithDelta(2.0, aggregator::aggregate($values, 'q1'), 1e-9);
        $this->assertEqualsWithDelta(3.0, aggregator::aggregate($values, 'median'), 1e-9);
        $this->assertEqualsWithDelta(4.0, aggregator::aggregate($values, 'q3'), 1e-9);
        $this->assertEqualsWithDelta(20.0, aggregator::aggregate($values, 'unknown'), 1e-9, 'unknown = sum');
    }

    /**
     * No values give 0 whatever the method.
     */
    public function test_aggregate_empty(): void {
        foreach (aggregator::METHODS as $method) {
            $this->assertSame(0.0, aggregator::aggregate([], $method), $method);
        }
    }

    /**
     * Percentiles interpolate linearly between ranks.
     */
    public function test_percentile(): void {
        $this->assertEqualsWithDelta(2.5, aggregator::percentile([1, 2, 3, 4], 50), 1e-9);
        $this->assertEqualsWithDelta(1.75, aggregator::percentile([4, 3, 2, 1], 25), 1e-9);
        $this->assertEqualsWithDelta(7.0, aggregator::percentile([7], 90), 1e-9);
        $this->assertEqualsWithDelta(4.0, aggregator::percentile([1, 2, 3, 4], 100), 1e-9);
    }

    /**
     * Grouping keeps first-seen label order and handles non-numeric values.
     */
    public function test_group_by_label(): void {
        $data = new dataset(['g', 'v'], [
            ['g' => 'B', 'v' => '2'],
            ['g' => 'A', 'v' => 'x'],
            ['g' => 'B', 'v' => 3],
            ['g' => 'A', 'v' => 1],
        ], false);
        $this->assertSame(['B' => [2.0, 3.0], 'A' => [1.0]], aggregator::group_by_label($data, 'g', 'v', false));
        $this->assertSame(['B' => [2.0, 3.0], 'A' => [0.0, 1.0]], aggregator::group_by_label($data, 'g', 'v', true));
    }
}
