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

/**
 * Aggregation shared by every chart type.
 *
 * Moved out of the per-plot plugin classes of block_configurablereports_extension,
 * where the same aggregate() / percentile() code was copied into each chart.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class aggregator {

    /** @var string[] Supported methods; 'none' takes the first value. */
    public const METHODS = ['none', 'count', 'sum', 'avg', 'min', 'q1', 'median', 'q3', 'max'];

    /**
     * Aggregate a list of numbers.
     *
     * @param float[] $values
     * @param string $method One of METHODS.
     * @return float
     */
    public static function aggregate(array $values, string $method): float {
        $n = count($values);
        if ($n === 0) {
            return 0.0;
        }
        switch ($method) {
            case 'none':
                return (float) reset($values);
            case 'count':
                return (float) $n;
            case 'avg':
                return array_sum($values) / $n;
            case 'min':
                return (float) min($values);
            case 'max':
                return (float) max($values);
            case 'q1':
                return self::percentile($values, 25);
            case 'median':
                return self::percentile($values, 50);
            case 'q3':
                return self::percentile($values, 75);
            case 'sum':
            default:
                return (float) array_sum($values);
        }
    }

    /**
     * Percentile with linear interpolation.
     *
     * @param float[] $values
     * @param float $pct 0-100
     * @return float
     */
    public static function percentile(array $values, float $pct): float {
        sort($values);
        $n = count($values);
        if ($n === 0) {
            return 0.0;
        }
        $idx = ($pct / 100) * ($n - 1);
        $lo = (int) floor($idx);
        $hi = (int) ceil($idx);
        if ($lo === $hi) {
            return (float) $values[$lo];
        }
        return $values[$lo] + ($idx - $lo) * ($values[$hi] - $values[$lo]);
    }

    /**
     * Group a column's values by label, in first-seen label order.
     *
     * @param dataset $data
     * @param string $labelcol Actual column name.
     * @param string $valuecol Actual column name.
     * @param bool $natozero Count non-numeric values as 0 instead of skipping them.
     * @return array label => float[]
     */
    public static function group_by_label(dataset $data, string $labelcol, string $valuecol, bool $natozero): array {
        $groups = [];
        foreach ($data->rows as $row) {
            $label = (string) ($row[$labelcol] ?? '');
            if (!array_key_exists($label, $groups)) {
                $groups[$label] = [];
            }
            $value = $row[$valuecol] ?? null;
            if (!is_numeric($value)) {
                if (!$natozero) {
                    continue;
                }
                $value = 0;
            }
            $groups[$label][] = (float) $value;
        }
        return $groups;
    }
}
