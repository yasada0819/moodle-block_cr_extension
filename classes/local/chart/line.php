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
use MoodleQuickForm;
use stdClass;

/**
 * Line chart. Each series can go on the left or the right axis.
 *
 * Ported from the Chart.js mode of plugin_line in block_configurablereports_extension.
 * A label without values leaves a gap that the line spans, as before. The old
 * "dual axis" switch is now implied: the right axis appears when a series uses it.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class line extends series_chart {

    /**
     * Axis per series.
     *
     * @return array
     */
    protected static function series_extra(): ?array {
        return [
            'key' => 'axis',
            'string' => 'seriesaxis',
            'options' => [
                'y' => get_string('axis_left', 'block_cr_extension'),
                'y2' => get_string('axis_right', 'block_cr_extension'),
            ],
            'default' => 'y',
        ];
    }

    /**
     * No value: a gap.
     *
     * @param array $series
     * @return float|null
     */
    protected static function empty_value(array $series): ?float {
        return null;
    }

    /**
     * Smooth and filled lines.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected static function define_option_fields(MoodleQuickForm $mform): void {
        $mform->addElement('advcheckbox', 'smooth', get_string('smooth', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'filled', get_string('filled', 'block_cr_extension'));
    }

    /**
     * Stored options.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function options_from_form(stdClass $data): array {
        return ['smooth' => !empty($data->smooth), 'filled' => !empty($data->filled)];
    }

    /**
     * One line dataset.
     *
     * @param array $s Aggregated series.
     * @param int $colour
     * @param array $config
     * @param string $axis
     * @return array
     */
    public static function line_dataset(array $s, int $colour, array $config, string $axis): array {
        $filled = !empty($config['filled']);
        return [
            'type' => 'line',
            'label' => $s['legend'],
            'data' => $s['values'],
            'borderColor' => self::color($colour),
            'backgroundColor' => $filled ? self::color($colour, 0.4) : 'transparent',
            'borderWidth' => 2,
            'tension' => !empty($config['smooth']) ? 0.4 : 0.0,
            'fill' => $filled,
            'spanGaps' => true,
            'yAxisID' => $axis,
        ];
    }

    /**
     * Scales, with the right axis only when used.
     *
     * @param bool $right
     * @param bool $stacked Stack the left axis.
     * @return array
     */
    public static function scales(bool $right, bool $stacked = false): array {
        $scales = ['y' => ['beginAtZero' => true, 'position' => 'left']];
        if ($stacked) {
            $scales['x'] = ['stacked' => true];
            $scales['y']['stacked'] = true;
        }
        if ($right) {
            $scales['y2'] = ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false]];
        }
        return $scales;
    }

    /**
     * Build the Chart.js configuration.
     *
     * @param dataset $data
     * @param array $config
     * @return array
     */
    public static function build_from_config(dataset $data, array $config): array {
        [$labels, $series] = self::aggregate_series($data, $config);

        $datasets = [];
        $right = false;
        foreach ($series as $i => $s) {
            $axis = ($s['axis'] ?? 'y') === 'y2' ? 'y2' : 'y';
            $right = $right || $axis === 'y2';
            $datasets[] = self::line_dataset($s, $i, $config, $axis);
        }

        return [
            'type' => 'line',
            'data' => ['labels' => $labels, 'datasets' => $datasets],
            'options' => self::base_options($config) + ['scales' => self::scales($right)],
        ];
    }
}
