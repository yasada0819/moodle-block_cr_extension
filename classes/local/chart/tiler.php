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

namespace block_cr_extension\local\chart;

use block_cr_extension\local\dataset;

/**
 * Tiles: one small chart per value of a column, for any chart type.
 *
 * Replaces tiledchart, tiledscatter and tiledpivot of block_configurablereports_extension:
 * the base chart is built once per tile from that tile's rows. With "same scale" on,
 * the value axes of all tiles get one common range so the tiles can be compared.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tiler {

    /** @var int Most tiles drawn; the rest are left out with a notice. */
    public const MAX_TILES = 36;

    /**
     * Split rows by the value of a column, in first-seen order.
     *
     * @param dataset $data
     * @param string $column Actual column name.
     * @return dataset[] tile label => rows of that tile. Numeric labels become integer keys
     *         (PHP array keys), so cast them back to string when showing them.
     */
    public static function split(dataset $data, string $column): array {
        $groups = [];
        foreach ($data->rows as $row) {
            $groups[(string) ($row[$column] ?? '')][] = $row;
        }
        $tiles = [];
        foreach ($groups as $label => $rows) {
            $tiles[(string) $label] = new dataset($data->columns, $rows, false);
        }
        return $tiles;
    }

    /**
     * Give every tile the same range on each value axis.
     *
     * Uses suggestedMin / suggestedMax, so Chart.js still picks tidy ticks, and all
     * tiles start from the same range and so end up with the same ticks. Bounds the
     * user set explicitly (radar scale minimum / maximum) are left as they are.
     *
     * @param array[] $configs Chart.js configs of the tiles.
     * @return array[]
     */
    public static function share_scales(array $configs): array {
        $ranges = [];
        foreach ($configs as $config) {
            foreach (self::axis_values($config) as $axis => $values) {
                foreach ($values as $v) {
                    $ranges[$axis]['min'] = min($ranges[$axis]['min'] ?? $v, $v);
                    $ranges[$axis]['max'] = max($ranges[$axis]['max'] ?? $v, $v);
                }
            }
        }
        foreach ($configs as &$config) {
            foreach ($ranges as $axis => $range) {
                if (!isset($config['options']['scales'][$axis]) && $axis !== 'r') {
                    continue;
                }
                $scale = $config['options']['scales'][$axis] ?? [];
                if (!isset($scale['min'])) {
                    $scale['suggestedMin'] = !empty($scale['beginAtZero']) ? min(0, $range['min']) : $range['min'];
                }
                if (!isset($scale['max'])) {
                    $scale['suggestedMax'] = $range['max'];
                }
                $config['options']['scales'][$axis] = $scale;
            }
        }
        unset($config);
        return $configs;
    }

    /**
     * Values that each value axis of one chart has to show.
     *
     * Stacked axes count the stacked totals (positive and negative parts apart),
     * per stack group, since that is what the bars reach.
     *
     * @param array $config Chart.js config.
     * @return array axis id => float[]
     */
    protected static function axis_values(array $config): array {
        $type = $config['type'] ?? '';
        if ($type === 'pie' || $type === 'doughnut') {
            return [];
        }
        $out = [];
        $datasets = $config['data']['datasets'] ?? [];

        if ($type === 'scatter' || $type === 'bubble') {
            foreach ($datasets as $ds) {
                foreach ($ds['data'] as $p) {
                    $out['x'][] = (float) $p['x'];
                    $out['y'][] = (float) $p['y'];
                }
            }
            return $out;
        }
        if ($type === 'radar') {
            foreach ($datasets as $ds) {
                foreach ($ds['data'] as $v) {
                    if ($v !== null) {
                        $out['r'][] = (float) $v;
                    }
                }
            }
            return $out;
        }

        // Bar / line / combo / pivot: values sit on the axis across from the index axis.
        $scales = $config['options']['scales'] ?? [];
        $valueaxis = ($config['options']['indexAxis'] ?? 'x') === 'y' ? 'x' : 'y';
        $stacks = [];
        foreach ($datasets as $ds) {
            $axis = $ds['yAxisID'] ?? $valueaxis;
            if (!empty($scales[$axis]['stacked'])) {
                $key = $axis . '|' . ($ds['stack'] ?? '');
                foreach ($ds['data'] as $i => $v) {
                    if ($v === null) {
                        continue;
                    }
                    $sign = $v < 0 ? 'neg' : 'pos';
                    $stacks[$key][$sign][$i] = ($stacks[$key][$sign][$i] ?? 0) + (float) $v;
                }
            } else {
                foreach ($ds['data'] as $v) {
                    if ($v !== null) {
                        $out[$axis][] = (float) $v;
                    }
                }
            }
        }
        foreach ($stacks as $key => $signs) {
            $axis = explode('|', $key)[0];
            foreach ($signs as $totals) {
                foreach ($totals as $total) {
                    $out[$axis][] = $total;
                }
            }
        }
        return $out;
    }
}
