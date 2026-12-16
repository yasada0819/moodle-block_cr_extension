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
 * Bars and lines on one chart. Each series is drawn as a bar or a line.
 *
 * Ported from plugin_combo in block_configurablereports_extension. The old form
 * had two column lists (bar columns, line columns) without aggregation; series
 * now work as in the other charts, with an aggregation each.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class combo extends series_chart {

    /**
     * Bar or line per series.
     *
     * @return array
     */
    protected static function series_extra(): ?array {
        return [
            'key' => 'render',
            'string' => 'seriesrender',
            'options' => [
                'bar' => get_string('chart_bar', 'block_cr_extension'),
                'line' => get_string('chart_line', 'block_cr_extension'),
            ],
            'default' => 'bar',
        ];
    }

    /**
     * No value: 0 for a bar, a gap for a line.
     *
     * @param array $series
     * @return float|null
     */
    protected static function empty_value(array $series): ?float {
        return ($series['render'] ?? 'bar') === 'line' ? null : 0.0;
    }

    /**
     * Bar grouping, line style and the right axis for lines.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected static function define_option_fields(MoodleQuickForm $mform): void {
        $mform->addElement('select', 'bargrouping', get_string('bargrouping', 'block_cr_extension'), [
            'grouped' => get_string('bargrouping_grouped', 'block_cr_extension'),
            'stacked' => get_string('bargrouping_stacked', 'block_cr_extension'),
        ]);
        $mform->addElement('advcheckbox', 'smooth', get_string('smooth', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'filled', get_string('filled', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'dualaxis', get_string('combo_dualaxis', 'block_cr_extension'));
    }

    /**
     * Stored options.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function options_from_form(stdClass $data): array {
        return [
            'bargrouping' => ($data->bargrouping ?? '') === 'stacked' ? 'stacked' : 'grouped',
            'smooth' => !empty($data->smooth),
            'filled' => !empty($data->filled),
            'dualaxis' => !empty($data->dualaxis),
        ];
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
        $stacked = ($config['bargrouping'] ?? '') === 'stacked';
        $dualaxis = !empty($config['dualaxis']);

        $datasets = [];
        $right = false;
        foreach ($series as $i => $s) {
            if (($s['render'] ?? 'bar') === 'line') {
                $axis = $dualaxis ? 'y2' : 'y';
                $right = $right || $dualaxis;
                // Lines are drawn over the bars, each in a stack of its own so stacking never sums them.
                $datasets[] = line::line_dataset($s, $i, $config, $axis) + ['order' => 0, 'pointRadius' => 4, 'stack' => 'line' . $i];
            } else {
                $dataset = [
                    'type' => 'bar',
                    'label' => $s['legend'],
                    'data' => $s['values'],
                    'backgroundColor' => self::color($i, 0.8),
                    'borderColor' => self::color($i),
                    'borderWidth' => 1,
                    'yAxisID' => 'y',
                    'order' => 1,
                ];
                if ($stacked) {
                    $dataset['stack'] = 'bar';
                }
                $datasets[] = $dataset;
            }
        }

        return [
            'type' => 'bar',
            'data' => ['labels' => $labels, 'datasets' => $datasets],
            'options' => self::base_options($config) + ['scales' => line::scales($right, $stacked)],
        ];
    }
}
