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
 * Pie or doughnut chart from a label column and a value column.
 *
 * Ported from the Chart.js mode of plugin_pie in block_configurablereports_extension.
 * The old modes map to aggregations: one slice per row = "none", grouped = "sum",
 * same column for label and value = "count". Colours: lines of "#rrggbb" are used
 * in order, lines of "label=#rrggbb" fix the colour of that label.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pie extends base {

    /**
     * Label column, value column and aggregation.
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
        $mform->addElement('select', 'labelcol', get_string('labelcol', 'block_cr_extension'), $columns);
        $mform->addHelpButton('labelcol', 'labelcol', 'block_cr_extension');
        $mform->addElement('select', 'valuecol', get_string('valuecol', 'block_cr_extension'), $columns);
        $aggs = ['none' => get_string('agg_rows', 'block_cr_extension')];
        foreach (array_diff(aggregator::METHODS, ['none']) as $method) {
            $aggs[$method] = get_string('agg_' . $method, 'block_cr_extension');
        }
        $mform->addElement('select', 'agg', get_string('seriesagg', 'block_cr_extension'), $aggs);
        $mform->setDefault('agg', 'sum');
        $mform->addElement('advcheckbox', 'natozero', get_string('natozero', 'block_cr_extension'));
    }

    /**
     * Doughnut and colours.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected static function define_option_fields(MoodleQuickForm $mform): void {
        $mform->addElement('advcheckbox', 'doughnut', get_string('doughnut', 'block_cr_extension'));
        $mform->addElement('textarea', 'colors', get_string('colors', 'block_cr_extension'), ['rows' => 4, 'cols' => 40]);
        $mform->setType('colors', PARAM_TEXT);
        $mform->addHelpButton('colors', 'colors', 'block_cr_extension');
    }

    /**
     * Required columns and well-formed colours.
     *
     * @param array $data
     * @return array
     */
    protected static function validate_fields(array $data): array {
        $errors = self::require_fields($data, ['labelcol', 'valuecol']);
        [, , $bad] = self::parse_colors((string) ($data['colors'] ?? ''));
        if ($bad) {
            $errors['colors'] = get_string('colors_invalid', 'block_cr_extension', s(implode(', ', $bad)));
        }
        return $errors;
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
            'labelcol' => (string) ($data->labelcol ?? ''),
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
        return ['doughnut' => !empty($data->doughnut), 'colors' => trim((string) ($data->colors ?? ''))];
    }

    /**
     * Label and value columns.
     *
     * @param array $config
     * @return string[]
     */
    public static function referenced_columns(array $config): array {
        return array_values(array_filter(array_unique([
            (string) ($config['labelcol'] ?? ''), (string) ($config['valuecol'] ?? ''),
        ]), 'strlen'));
    }

    /**
     * Split the colour setting into a palette and per-label colours.
     *
     * @param string $text
     * @return array [string[] palette, array label => colour, string[] invalid lines]
     */
    public static function parse_colors(string $text): array {
        $palette = [];
        $mapped = [];
        $bad = [];
        foreach (preg_split('~\R~', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $label = null;
            $colour = $line;
            if (preg_match('~^(.*?)\s*[=:]\s*(#[0-9a-fA-F]{3,8})$~u', $line, $m)) {
                [$label, $colour] = [$m[1], $m[2]];
            }
            $rgba = self::hex_to_rgba($colour);
            if ($rgba === null) {
                $bad[] = $line;
            } else if ($label === null || $label === '') {
                $palette[] = $rgba;
            } else {
                $mapped[$label] = $rgba;
            }
        }
        return [$palette, $mapped, $bad];
    }

    /**
     * "#rgb" or "#rrggbb" to rgba with 0.8 alpha.
     *
     * @param string $hex
     * @return string|null
     */
    protected static function hex_to_rgba(string $hex): ?string {
        if (!preg_match('~^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$~', trim($hex), $m)) {
            return null;
        }
        $h = strlen($m[1]) === 3 ? preg_replace('~(.)~', '$1$1', $m[1]) : $m[1];
        return sprintf('rgba(%d, %d, %d, 0.8)', hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2)));
    }

    /**
     * Build the Chart.js configuration.
     *
     * @param dataset $data
     * @param array $config
     * @return array
     */
    public static function build_from_config(dataset $data, array $config): array {
        $labelcol = self::require_column($data, (string) ($config['labelcol'] ?? ''));
        $valuecol = self::require_column($data, (string) ($config['valuecol'] ?? ''));
        $agg = $config['agg'] ?? 'sum';
        $natozero = !empty($config['natozero']);

        $labels = [];
        $values = [];
        if ($agg === 'none') {
            // One slice per row.
            foreach ($data->rows as $row) {
                $value = $row[$valuecol] ?? null;
                if (!is_numeric($value) && !$natozero) {
                    continue;
                }
                $labels[] = strip_tags((string) ($row[$labelcol] ?? ''));
                $values[] = is_numeric($value) ? (float) $value : 0.0;
            }
        } else {
            // Count works on any value, so every row is kept for it.
            $groups = aggregator::group_by_label($data, $labelcol, $valuecol, $natozero || $agg === 'count');
            foreach ($groups as $label => $vals) {
                $labels[] = strip_tags((string) $label);
                $values[] = round(aggregator::aggregate($vals, $agg), 4);
            }
        }

        [$palette, $mapped] = self::parse_colors((string) ($config['colors'] ?? ''));
        $colours = [];
        $next = 0;
        foreach ($labels as $i => $label) {
            if (isset($mapped[$label])) {
                $colours[] = $mapped[$label];
            } else if ($next < count($palette)) {
                $colours[] = $palette[$next++];
            } else {
                $colours[] = self::color($i, 0.8);
            }
        }

        return [
            'type' => !empty($config['doughnut']) ? 'doughnut' : 'pie',
            'data' => [
                'labels' => $labels,
                'datasets' => [['data' => $values, 'backgroundColor' => $colours, 'borderWidth' => 1]],
            ],
            'options' => self::base_options($config),
        ];
    }
}
