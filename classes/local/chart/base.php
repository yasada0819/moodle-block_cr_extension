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
use moodle_exception;
use MoodleQuickForm;
use stdClass;

/**
 * Base of every chart type.
 *
 * A chart type only has to say which fields it needs (data and options) and
 * how to turn rows into a Chart.js configuration. The form wiring, the
 * common display fields (legend, height), the tile fields (see tiler) and the
 * round trip between form data and the stored JSON settings live here.
 *
 * Stored settings use the form field names as keys, so a scalar setting
 * goes back into the form as it is.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {

    /** @var int[][] RGB colours, reused in order. */
    protected const PALETTE = [
        [54, 162, 235],
        [255, 99, 132],
        [75, 192, 192],
        [255, 205, 86],
        [153, 102, 255],
        [255, 159, 64],
        [201, 203, 207],
    ];

    /**
     * Build the Chart.js configuration from rows and stored settings.
     *
     * @param dataset $data
     * @param array $config
     * @return array
     * @throws moodle_exception columnnotfound and the like
     */
    abstract public static function build_from_config(dataset $data, array $config): array;

    /**
     * Fields that pick the data (columns, aggregation).
     *
     * @param MoodleQuickForm $mform
     * @param array $columns column name => label (already HTML-escaped: printed as is), with '' => choose.
     * @param \moodleform $form The form, for repeat_elements().
     * @param int $seriescount Series already stored.
     * @return void
     */
    abstract protected static function define_data_fields(MoodleQuickForm $mform, array $columns,
            \moodleform $form, int $seriescount): void;

    /**
     * Settings for the data fields, from submitted form data.
     *
     * @param stdClass $data
     * @return array
     */
    abstract protected static function data_from_form(stdClass $data): array;

    /**
     * Columns the stored settings refer to.
     *
     * @param array $config
     * @return string[]
     */
    abstract public static function referenced_columns(array $config): array;

    /**
     * Options specific to the chart type, shown under "Display".
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected static function define_option_fields(MoodleQuickForm $mform): void {
    }

    /**
     * Settings for the option fields, from submitted form data.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function options_from_form(stdClass $data): array {
        return [];
    }

    /**
     * Errors in the data and option fields.
     *
     * @param array $data
     * @return array field => error
     */
    protected static function validate_fields(array $data): array {
        return [];
    }

    /**
     * Add all fields of this chart type to the edit form.
     *
     * @param MoodleQuickForm $mform
     * @param array $columns
     * @param \moodleform $form
     * @param int $seriescount Series already stored.
     * @return void
     */
    final public static function define_form(MoodleQuickForm $mform, array $columns, \moodleform $form,
            int $seriescount = 0): void {
        static::define_data_fields($mform, $columns, $form, $seriescount);

        $mform->addElement('header', 'displayheader', get_string('display', 'block_cr_extension'));
        static::define_option_fields($mform);
        $mform->addElement('advcheckbox', 'showlegend', get_string('showlegend', 'block_cr_extension'));
        $mform->setDefault('showlegend', 1);
        $mform->addElement('text', 'height', get_string('height', 'block_cr_extension'));
        $mform->setType('height', PARAM_INT);
        $mform->setDefault('height', 400);

        self::define_tile_fields($mform, $columns);
    }

    /**
     * Tile fields, the same for every chart type.
     *
     * @param MoodleQuickForm $mform
     * @param array $columns
     * @return void
     */
    protected static function define_tile_fields(MoodleQuickForm $mform, array $columns): void {
        $mform->addElement('header', 'tileheader', get_string('tiles', 'block_cr_extension'));
        $optional = ['' => get_string('nocolumn', 'block_cr_extension')] + array_diff_key($columns, ['' => true]);
        $mform->addElement('select', 'tilecol', get_string('tilecol', 'block_cr_extension'), $optional);
        $mform->addHelpButton('tilecol', 'tilecol', 'block_cr_extension');
        $mform->addElement('select', 'tilecolumns', get_string('tilecolumns', 'block_cr_extension'), [
            'auto' => get_string('tilecolumns_auto', 'block_cr_extension'),
            '2' => 2, '3' => 3, '4' => 4,
        ]);
        $mform->addElement('text', 'tileheight', get_string('tileheight', 'block_cr_extension'));
        $mform->setType('tileheight', PARAM_INT);
        $mform->setDefault('tileheight', 280);
        $mform->addElement('advcheckbox', 'tilesamescale', get_string('tilesamescale', 'block_cr_extension'),
            get_string('tilesamescale_desc', 'block_cr_extension'));
        $mform->setDefault('tilesamescale', 1);
        foreach (['tilecolumns', 'tileheight', 'tilesamescale'] as $field) {
            $mform->hideIf($field, 'tilecol', 'eq', '');
        }
    }

    /**
     * Stored tile settings.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function tiles_from_form(stdClass $data): array {
        $columns = (string) ($data->tilecolumns ?? 'auto');
        return [
            'tilecol' => (string) ($data->tilecol ?? ''),
            'tilecolumns' => in_array($columns, ['2', '3', '4'], true) ? $columns : 'auto',
            'tileheight' => max(120, min(800, (int) ($data->tileheight ?? 280))),
            'tilesamescale' => !empty($data->tilesamescale),
        ];
    }

    /**
     * Every column the settings refer to, the tile column included.
     *
     * @param array $config
     * @return string[]
     */
    final public static function all_referenced_columns(array $config): array {
        $cols = static::referenced_columns($config);
        if (($config['tilecol'] ?? '') !== '') {
            $cols[] = (string) $config['tilecol'];
        }
        return array_values(array_unique($cols));
    }

    /**
     * Validate the submitted fields.
     *
     * @param array $data
     * @return array field => error
     */
    final public static function validate_form(array $data): array {
        return static::validate_fields($data);
    }

    /**
     * Stored settings from submitted form data.
     *
     * @param stdClass $data
     * @return array
     */
    final public static function form_to_config(stdClass $data): array {
        return static::data_from_form($data) + static::options_from_form($data) + self::tiles_from_form($data) + [
            'showlegend' => !empty($data->showlegend),
            'height' => (int) ($data->height ?? 400),
        ];
    }

    /**
     * Form defaults from stored settings.
     *
     * @param array $config
     * @return array
     */
    public static function config_to_form(array $config): array {
        $form = [];
        foreach ($config as $key => $value) {
            if (is_bool($value)) {
                $form[$key] = $value ? 1 : 0;
            } else if (is_scalar($value)) {
                $form[$key] = $value;
            }
        }
        $form['showlegend'] = !isset($config['showlegend']) || !empty($config['showlegend']) ? 1 : 0;
        $form['height'] = $config['height'] ?? 400;
        $form['tilesamescale'] = !isset($config['tilesamescale']) || !empty($config['tilesamescale']) ? 1 : 0;
        return $form;
    }

    /**
     * Actual column name for an alias, or an error naming it.
     *
     * @param dataset $data
     * @param string $alias
     * @return string
     * @throws moodle_exception
     */
    protected static function require_column(dataset $data, string $alias): string {
        $column = $data->find_column($alias);
        if ($column === null) {
            throw new moodle_exception('columnnotfound', 'block_cr_extension', '', s($alias));
        }
        return $column;
    }

    /**
     * Colour i of the palette.
     *
     * @param int $i
     * @param float $alpha
     * @return string
     */
    public static function color(int $i, float $alpha = 1.0): string {
        [$r, $g, $b] = static::PALETTE[$i % count(static::PALETTE)];
        return "rgba({$r}, {$g}, {$b}, {$alpha})";
    }

    /**
     * Chart.js options every chart shares.
     *
     * @param array $config
     * @return array
     */
    protected static function base_options(array $config): array {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => ['display' => !isset($config['showlegend']) || !empty($config['showlegend']), 'position' => 'top'],
            ],
        ];
    }

    /**
     * Error for a required pull-down.
     *
     * @param array $data
     * @param string[] $fields
     * @return array
     */
    protected static function require_fields(array $data, array $fields): array {
        $errors = [];
        foreach ($fields as $field) {
            if (($data[$field] ?? '') === '') {
                $errors[$field] = get_string('required');
            }
        }
        return $errors;
    }

    /**
     * Error for fields that must be empty or numeric.
     *
     * @param array $data
     * @param string[] $fields
     * @return array
     */
    protected static function numeric_fields(array $data, array $fields): array {
        $errors = [];
        foreach ($fields as $field) {
            if (($data[$field] ?? '') !== '' && !is_numeric($data[$field])) {
                $errors[$field] = get_string('err_numeric', 'form');
            }
        }
        return $errors;
    }
}
