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
 * Bar chart: vertical or horizontal, grouped or stacked, optionally drawn as a histogram.
 *
 * Ported from the Chart.js mode of plugin_bar in block_configurablereports_extension
 * (the pChart mode is not carried over).
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bar extends series_chart {

    /**
     * Direction, grouping, histogram and dataset order.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected static function define_option_fields(MoodleQuickForm $mform): void {
        $mform->addElement('select', 'bardirection', get_string('bardirection', 'block_cr_extension'), [
            'vertical' => get_string('bardirection_vertical', 'block_cr_extension'),
            'horizontal' => get_string('bardirection_horizontal', 'block_cr_extension'),
        ]);
        $mform->addElement('select', 'bargrouping', get_string('bargrouping', 'block_cr_extension'), [
            'grouped' => get_string('bargrouping_grouped', 'block_cr_extension'),
            'stacked' => get_string('bargrouping_stacked', 'block_cr_extension'),
        ]);
        $mform->addElement('advcheckbox', 'histogram', get_string('histogram', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'reversedatasets', get_string('reversedatasets', 'block_cr_extension'));
    }

    /**
     * Stored options.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function options_from_form(stdClass $data): array {
        return [
            'bardirection' => ($data->bardirection ?? '') === 'horizontal' ? 'horizontal' : 'vertical',
            'bargrouping' => ($data->bargrouping ?? '') === 'stacked' ? 'stacked' : 'grouped',
            'histogram' => !empty($data->histogram),
            'reversedatasets' => !empty($data->reversedatasets),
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

        $datasets = [];
        foreach ($series as $i => $s) {
            $dataset = [
                'label' => $s['legend'],
                'data' => $s['values'],
                'backgroundColor' => self::color($i, 0.8),
                'borderColor' => self::color($i),
                'borderWidth' => 1,
            ];
            if (!empty($config['histogram'])) {
                $dataset['barPercentage'] = 1.0;
                $dataset['categoryPercentage'] = 1.0;
            }
            $datasets[] = $dataset;
        }
        if (!empty($config['reversedatasets'])) {
            $datasets = array_reverse($datasets);
        }

        $axis = ['beginAtZero' => true];
        if (($config['bargrouping'] ?? '') === 'stacked') {
            $axis['stacked'] = true;
        }

        return [
            'type' => 'bar',
            'data' => ['labels' => $labels, 'datasets' => $datasets],
            'options' => self::base_options($config) + [
                'indexAxis' => ($config['bardirection'] ?? '') === 'horizontal' ? 'y' : 'x',
                'scales' => ['x' => $axis, 'y' => $axis],
            ],
        ];
    }
}
