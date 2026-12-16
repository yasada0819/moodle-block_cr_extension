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

use block_cr_extension\local\aggregator;
use block_cr_extension\local\dataset;
use MoodleQuickForm;
use stdClass;

/**
 * Pivot chart: spreads long data (X, series, value) into one dataset per series value.
 *
 * Ported from plugin_pivotchart in block_configurablereports_extension. Drawn as
 * bars or lines. X labels and series keep the order in which they first appear.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pivot extends base {

    /**
     * X, series and value columns, aggregation.
     *
     * @param MoodleQuickForm $mform
     * @param array $columns
     * @param \moodleform $form
     * @param int $seriescount
     * @return void
     */
    protected static function define_data_fields(MoodleQuickForm $mform, array $columns,
            \moodleform $form, int $seriescount): void {
        $mform->addElement('header', 'dataheader', get_string('datasettings', 'block_cr_extension'));
        $mform->addElement('select', 'xcol', get_string('xcol', 'block_cr_extension'), $columns);
        $mform->addElement('select', 'seriescol', get_string('seriescolumn', 'block_cr_extension'), $columns);
        $mform->addHelpButton('seriescol', 'seriescolumn', 'block_cr_extension');
        $mform->addElement('select', 'valuecol', get_string('valuecol', 'block_cr_extension'), $columns);
        $aggs = [];
        foreach (aggregator::METHODS as $method) {
            $aggs[$method] = get_string('agg_' . $method, 'block_cr_extension');
        }
        $mform->addElement('select', 'agg', get_string('seriesagg', 'block_cr_extension'), $aggs);
        $mform->setDefault('agg', 'sum');
        $mform->addElement('advcheckbox', 'natozero', get_string('natozero', 'block_cr_extension'));
    }

    /**
     * Bar or line, and bar options.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected static function define_option_fields(MoodleQuickForm $mform): void {
        $mform->addElement('select', 'render', get_string('seriesrender', 'block_cr_extension'), [
            'bar' => get_string('chart_bar', 'block_cr_extension'),
            'line' => get_string('chart_line', 'block_cr_extension'),
        ]);
        $mform->addElement('select', 'bardirection', get_string('bardirection', 'block_cr_extension'), [
            'vertical' => get_string('bardirection_vertical', 'block_cr_extension'),
            'horizontal' => get_string('bardirection_horizontal', 'block_cr_extension'),
        ]);
        $mform->hideIf('bardirection', 'render', 'eq', 'line');
        $mform->addElement('select', 'bargrouping', get_string('bargrouping', 'block_cr_extension'), [
            'grouped' => get_string('bargrouping_grouped', 'block_cr_extension'),
            'stacked' => get_string('bargrouping_stacked', 'block_cr_extension'),
        ]);
        $mform->hideIf('bargrouping', 'render', 'eq', 'line');
        $mform->addElement('advcheckbox', 'smooth', get_string('smooth', 'block_cr_extension'));
        $mform->hideIf('smooth', 'render', 'eq', 'bar');
    }

    /**
     * Required columns.
     *
     * @param array $data
     * @return array
     */
    protected static function validate_fields(array $data): array {
        return self::require_fields($data, ['xcol', 'seriescol', 'valuecol']);
    }

    /**
     * Stored data settings.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function data_from_form(stdClass $data): array {
        $agg = (string) ($data->agg ?? 'sum');
        return [
            'xcol' => (string) ($data->xcol ?? ''),
            'seriescol' => (string) ($data->seriescol ?? ''),
            'valuecol' => (string) ($data->valuecol ?? ''),
            'agg' => in_array($agg, aggregator::METHODS, true) ? $agg : 'sum',
            'natozero' => !empty($data->natozero),
        ];
    }

    /**
     * Stored options.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function options_from_form(stdClass $data): array {
        return [
            'render' => ($data->render ?? '') === 'line' ? 'line' : 'bar',
            'bardirection' => ($data->bardirection ?? '') === 'horizontal' ? 'horizontal' : 'vertical',
            'bargrouping' => ($data->bargrouping ?? '') === 'stacked' ? 'stacked' : 'grouped',
            'smooth' => !empty($data->smooth),
        ];
    }

    /**
     * X, series and value columns.
     *
     * @param array $config
     * @return string[]
     */
    public static function referenced_columns(array $config): array {
        $cols = [];
        foreach (['xcol', 'seriescol', 'valuecol'] as $key) {
            $cols[] = (string) ($config[$key] ?? '');
        }
        return array_values(array_filter(array_unique($cols), 'strlen'));
    }

    /**
     * Build the Chart.js configuration.
     *
     * @param dataset $data
     * @param array $config
     * @return array
     */
    public static function build_from_config(dataset $data, array $config): array {
        $xcol = self::require_column($data, (string) ($config['xcol'] ?? ''));
        $seriescol = self::require_column($data, (string) ($config['seriescol'] ?? ''));
        $valuecol = self::require_column($data, (string) ($config['valuecol'] ?? ''));
        $agg = in_array($config['agg'] ?? '', aggregator::METHODS, true) ? $config['agg'] : 'sum';
        $natozero = !empty($config['natozero']);
        $line = ($config['render'] ?? 'bar') === 'line';

        // x => series => values, keeping first-seen order of both.
        $labels = [];
        $seriesnames = [];
        $cells = [];
        foreach ($data->rows as $row) {
            $x = (string) ($row[$xcol] ?? '');
            $s = (string) ($row[$seriescol] ?? '');
            $labels[$x] = true;
            $seriesnames[$s] = true;
            $value = $row[$valuecol] ?? null;
            if (!is_numeric($value)) {
                // Count works on any value.
                if (!$natozero && $agg !== 'count') {
                    continue;
                }
                $value = 0;
            }
            $cells[$x][$s][] = (float) $value;
        }
        $labels = array_map('strval', array_keys($labels));

        $datasets = [];
        foreach (array_map('strval', array_keys($seriesnames)) as $i => $s) {
            $values = [];
            foreach ($labels as $x) {
                $vals = $cells[$x][$s] ?? [];
                $values[] = $vals ? round(aggregator::aggregate($vals, $agg), 4) : ($line ? null : 0.0);
            }
            if ($line) {
                $datasets[] = line::line_dataset(['legend' => $s, 'values' => $values], $i, $config, 'y');
            } else {
                $datasets[] = [
                    'label' => $s,
                    'data' => $values,
                    'backgroundColor' => self::color($i, 0.8),
                    'borderColor' => self::color($i),
                    'borderWidth' => 1,
                ];
            }
        }

        $options = self::base_options($config);
        if ($line) {
            $options['scales'] = line::scales(false);
        } else {
            $axis = ['beginAtZero' => true];
            if (($config['bargrouping'] ?? '') === 'stacked') {
                $axis['stacked'] = true;
            }
            $options['indexAxis'] = ($config['bardirection'] ?? '') === 'horizontal' ? 'y' : 'x';
            $options['scales'] = ['x' => $axis, 'y' => $axis];
        }

        return [
            'type' => $line ? 'line' : 'bar',
            'data' => ['labels' => $labels, 'datasets' => $datasets],
            'options' => $options,
        ];
    }
}
