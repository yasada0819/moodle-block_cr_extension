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
 * Radar chart: one axis per label, one dataset per series.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class radar extends series_chart {

    /**
     * Scale bounds.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected static function define_option_fields(MoodleQuickForm $mform): void {
        $mform->addElement('text', 'scalemin', get_string('scalemin', 'block_cr_extension'));
        $mform->setType('scalemin', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'scalemax', get_string('scalemax', 'block_cr_extension'));
        $mform->setType('scalemax', PARAM_RAW_TRIMMED);
    }

    /**
     * Scale bounds must be numbers.
     *
     * @param array $data
     * @return array
     */
    protected static function validate_fields(array $data): array {
        return parent::validate_fields($data) + self::numeric_fields($data, ['scalemin', 'scalemax']);
    }

    /**
     * Stored scale bounds.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function options_from_form(stdClass $data): array {
        return [
            'scalemin' => (string) ($data->scalemin ?? ''),
            'scalemax' => (string) ($data->scalemax ?? ''),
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
            $datasets[] = [
                'label' => $s['legend'],
                'data' => $s['values'],
                'backgroundColor' => self::color($i, 0.2),
                'borderColor' => self::color($i),
                'borderWidth' => 2,
                'pointBackgroundColor' => self::color($i),
            ];
        }

        $scale = ['beginAtZero' => true];
        foreach (['scalemin' => 'min', 'scalemax' => 'max'] as $key => $chartkey) {
            if (isset($config[$key]) && is_numeric($config[$key])) {
                $scale[$chartkey] = (float) $config[$key];
            }
        }

        return [
            'type' => 'radar',
            'data' => ['labels' => $labels, 'datasets' => $datasets],
            'options' => self::base_options($config) + ['scales' => ['r' => $scale]],
        ];
    }
}
