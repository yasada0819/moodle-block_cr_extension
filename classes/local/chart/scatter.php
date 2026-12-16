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
 * Scatter chart (bubble chart when a size column is set).
 *
 * Ported from plugin_scatter in block_configurablereports_extension. An optional
 * group column splits the points into datasets with their own colour. Rows whose
 * X or Y is not a number are left out (the old plugin drew them at 0).
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scatter extends base {

    /**
     * X, Y, optional group and size columns.
     *
     * @param MoodleQuickForm $mform
     * @param array $columns
     * @param \moodleform $form
     * @param int $seriescount
     * @return void
     */
    protected static function define_data_fields(MoodleQuickForm $mform, array $columns,
            \moodleform $form, int $seriescount): void {
        $optional = ['' => get_string('nocolumn', 'block_cr_extension')] + array_diff_key($columns, ['' => true]);
        $mform->addElement('header', 'dataheader', get_string('datasettings', 'block_cr_extension'));
        $mform->addElement('select', 'xcol', get_string('xcol', 'block_cr_extension'), $columns);
        $mform->addElement('select', 'ycol', get_string('ycol', 'block_cr_extension'), $columns);
        $mform->addElement('select', 'groupcol', get_string('groupcol', 'block_cr_extension'), $optional);
        $mform->addHelpButton('groupcol', 'groupcol', 'block_cr_extension');
        $mform->addElement('select', 'rcol', get_string('rcol', 'block_cr_extension'), $optional);
        $mform->addHelpButton('rcol', 'rcol', 'block_cr_extension');
        $mform->addElement('select', 'rscale', get_string('rscale', 'block_cr_extension'), [
            'auto' => get_string('rscale_auto', 'block_cr_extension'),
            'raw' => get_string('rscale_raw', 'block_cr_extension'),
        ]);
        $mform->hideIf('rscale', 'rcol', 'eq', '');
    }

    /**
     * Point size.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected static function define_option_fields(MoodleQuickForm $mform): void {
        $mform->addElement('text', 'pointsize', get_string('pointsize', 'block_cr_extension'));
        $mform->setType('pointsize', PARAM_INT);
        $mform->setDefault('pointsize', 5);
    }

    /**
     * X and Y are required.
     *
     * @param array $data
     * @return array
     */
    protected static function validate_fields(array $data): array {
        return self::require_fields($data, ['xcol', 'ycol']);
    }

    /**
     * Stored data settings.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function data_from_form(stdClass $data): array {
        return [
            'xcol' => (string) ($data->xcol ?? ''),
            'ycol' => (string) ($data->ycol ?? ''),
            'groupcol' => (string) ($data->groupcol ?? ''),
            'rcol' => (string) ($data->rcol ?? ''),
            'rscale' => ($data->rscale ?? '') === 'raw' ? 'raw' : 'auto',
        ];
    }

    /**
     * Stored options.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function options_from_form(stdClass $data): array {
        return ['pointsize' => max(1, (int) ($data->pointsize ?? 5))];
    }

    /**
     * All columns used.
     *
     * @param array $config
     * @return string[]
     */
    public static function referenced_columns(array $config): array {
        $cols = [];
        foreach (['xcol', 'ycol', 'groupcol', 'rcol'] as $key) {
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
        $ycol = self::require_column($data, (string) ($config['ycol'] ?? ''));
        $groupcol = ($config['groupcol'] ?? '') !== '' ? self::require_column($data, $config['groupcol']) : null;
        $rcol = ($config['rcol'] ?? '') !== '' ? self::require_column($data, $config['rcol']) : null;
        $size = max(1, (int) ($config['pointsize'] ?? 5));
        $auto = ($config['rscale'] ?? 'auto') !== 'raw';

        $rmax = 0.0;
        if ($rcol !== null) {
            foreach ($data->rows as $row) {
                if (is_numeric($row[$rcol] ?? null)) {
                    $rmax = max($rmax, (float) $row[$rcol]);
                }
            }
        }

        $groups = [];
        foreach ($data->rows as $row) {
            $x = $row[$xcol] ?? null;
            $y = $row[$ycol] ?? null;
            if (!is_numeric($x) || !is_numeric($y)) {
                continue;
            }
            $point = ['x' => (float) $x, 'y' => (float) $y];
            if ($rcol !== null) {
                $r = $row[$rcol] ?? null;
                if (!is_numeric($r)) {
                    $point['r'] = $size;
                } else {
                    // Auto: the largest value gets twice the point size.
                    $point['r'] = $auto && $rmax > 0 ? round((float) $r / $rmax * $size * 2, 2) : (float) $r;
                }
            }
            $group = $groupcol !== null ? (string) ($row[$groupcol] ?? '') : '';
            $groups[$group][] = $point;
        }

        $datasets = [];
        $i = 0;
        foreach ($groups as $label => $points) {
            $dataset = [
                'label' => (string) $label,
                'data' => $points,
                'backgroundColor' => self::color($i, 0.7),
                'borderColor' => self::color($i),
                'borderWidth' => 1,
            ];
            if ($rcol === null) {
                $dataset['pointRadius'] = $size;
            }
            $datasets[] = $dataset;
            $i++;
        }

        $options = self::base_options($config);
        if ($groupcol === null) {
            $options['plugins']['legend']['display'] = false;
        }
        $options['scales'] = [
            'x' => ['beginAtZero' => true, 'title' => ['display' => true, 'text' => $xcol]],
            'y' => ['beginAtZero' => true, 'title' => ['display' => true, 'text' => $ycol]],
        ];

        return [
            'type' => $rcol !== null ? 'bubble' : 'scatter',
            'data' => ['datasets' => $datasets],
            'options' => $options,
        ];
    }
}
