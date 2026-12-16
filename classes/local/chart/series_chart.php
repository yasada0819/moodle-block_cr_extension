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
 * Charts made of one label column and any number of value series (radar,
 * bar, line, combo).
 *
 * Each series is a column with an aggregation and an optional legend text.
 * A chart type can add one extra pull-down per series (line: which axis;
 * combo: bar or line).
 *
 * Series rows use repeat_elements(), Moodle's own "add more" mechanism, so the
 * form starts with the stored series plus one empty row and grows with the
 * "Add series" button. (The pitfall with array fields was addGroup, which this
 * does not use.) A series whose column is left empty is dropped on save.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class series_chart extends base {

    /** @var int Series rows shown for a new chart. */
    public const MIN_ROWS = 3;

    /** @var int Rows added by the "Add series" button. */
    public const ADD_ROWS = 2;

    /**
     * Extra per-series pull-down, or null.
     *
     * @return array|null ['key' => setting name, 'string' => lang key, 'options' => value => label, 'default' => value].
     *         The default must be the first option: the form has no other way to set it (see define_data_fields()).
     */
    protected static function series_extra(): ?array {
        return null;
    }

    /**
     * Value used when a label has no value for a series (0, or null for a gap).
     *
     * @param array $series One stored series.
     * @return float|null
     */
    protected static function empty_value(array $series): ?float {
        return 0.0;
    }

    /**
     * Label column, repeated series rows and N/A handling.
     *
     * @param MoodleQuickForm $mform
     * @param array $columns
     * @param \moodleform $form
     * @param int $seriescount
     * @return void
     */
    protected static function define_data_fields(MoodleQuickForm $mform, array $columns,
            \moodleform $form, int $seriescount): void {
        $mform->addElement('select', 'labelcol', get_string('labelcol', 'block_cr_extension'), $columns);
        $mform->addHelpButton('labelcol', 'labelcol', 'block_cr_extension');

        $aggs = [];
        foreach (aggregator::METHODS as $method) {
            $aggs[$method] = get_string('agg_' . $method, 'block_cr_extension');
        }
        $elements = [
            $mform->createElement('header', 'series_header', get_string('seriesn', 'block_cr_extension', '{no}')),
            $mform->createElement('select', 'series_column', get_string('seriescol', 'block_cr_extension'), $columns),
            $mform->createElement('select', 'series_agg', get_string('seriesagg', 'block_cr_extension'), $aggs),
            $mform->createElement('text', 'series_label', get_string('serieslabel', 'block_cr_extension')),
        ];
        // No 'default' for the pull-downs: repeat_elements() registers it under the literal key
        // "series_agg[0]", which QuickForm finds before the nested array that set_data() stores,
        // so every reopened chart would show the default instead of its saved value. The first
        // option of each pull-down is already the default ('none', and the extra's first option).
        $options = [
            'series_label' => ['type' => PARAM_TEXT],
        ];
        $extra = static::series_extra();
        if ($extra) {
            $elements[] = $mform->createElement('select', 'series_' . $extra['key'],
                get_string($extra['string'], 'block_cr_extension'), $extra['options']);
        }

        $repeats = $form->repeat_elements($elements, max(self::MIN_ROWS, $seriescount + 1), $options,
            'series_repeats', 'series_add', self::ADD_ROWS, get_string('addseries', 'block_cr_extension'), true);
        for ($i = 0; $i < $repeats; $i++) {
            $mform->setExpanded("series_header[{$i}]");
        }

        $mform->addElement('header', 'datasettings', get_string('datasettings', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'natozero', get_string('natozero', 'block_cr_extension'));
    }

    /**
     * Label column and the first series are required.
     *
     * @param array $data
     * @return array
     */
    protected static function validate_fields(array $data): array {
        $errors = self::require_fields($data, ['labelcol']);
        $columns = array_filter((array) ($data['series_column'] ?? []), static fn($c) => (string) $c !== '');
        if (!$columns) {
            $errors['series_column[0]'] = get_string('required');
        }
        return $errors;
    }

    /**
     * Stored series settings, skipping rows without a column.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function data_from_form(stdClass $data): array {
        $extra = static::series_extra();
        $series = [];
        foreach ((array) ($data->series_column ?? []) as $i => $column) {
            $column = (string) $column;
            if ($column === '') {
                continue;
            }
            $agg = (string) ($data->series_agg[$i] ?? 'none');
            $item = [
                'column' => $column,
                'agg' => in_array($agg, aggregator::METHODS, true) ? $agg : 'none',
                'label' => (string) ($data->series_label[$i] ?? ''),
            ];
            if ($extra) {
                $value = (string) ($data->{'series_' . $extra['key']}[$i] ?? $extra['default']);
                $item[$extra['key']] = isset($extra['options'][$value]) ? $value : $extra['default'];
            }
            $series[] = $item;
        }
        return [
            'labelcol' => (string) ($data->labelcol ?? ''),
            'series' => $series,
            'natozero' => !empty($data->natozero),
        ];
    }

    /**
     * Form defaults, with the series spread over the repeated fields.
     *
     * @param array $config
     * @return array
     */
    public static function config_to_form(array $config): array {
        $form = parent::config_to_form($config);
        unset($form['series']);
        $extra = static::series_extra();
        foreach (array_values($config['series'] ?? []) as $i => $s) {
            $form['series_column'][$i] = $s['column'] ?? '';
            $form['series_agg'][$i] = $s['agg'] ?? 'none';
            $form['series_label'][$i] = $s['label'] ?? '';
            if ($extra) {
                $form['series_' . $extra['key']][$i] = $s[$extra['key']] ?? $extra['default'];
            }
        }
        return $form;
    }

    /**
     * Label column and series columns.
     *
     * @param array $config
     * @return string[]
     */
    public static function referenced_columns(array $config): array {
        $cols = [(string) ($config['labelcol'] ?? '')];
        foreach ($config['series'] ?? [] as $s) {
            $cols[] = (string) ($s['column'] ?? '');
        }
        return array_values(array_filter(array_unique($cols), 'strlen'));
    }

    /**
     * Labels in first-seen order and one aggregated value list per series.
     *
     * @param dataset $data
     * @param array $config
     * @return array [string[] $labels, array[] $series] where each series is the stored
     *         settings plus 'legend' (unique legend text) and 'values'.
     * @throws \moodle_exception
     */
    protected static function aggregate_series(dataset $data, array $config): array {
        $labelcol = self::require_column($data, (string) ($config['labelcol'] ?? ''));
        $series = array_values(array_filter($config['series'] ?? [], static fn($s) => trim($s['column'] ?? '') !== ''));
        if (!$series) {
            throw new \moodle_exception('noseries', 'block_cr_extension');
        }

        $natozero = !empty($config['natozero']);
        $labels = null;
        $used = [];
        $result = [];
        foreach ($series as $s) {
            $valuecol = self::require_column($data, $s['column']);
            $agg = in_array($s['agg'] ?? '', aggregator::METHODS, true) ? $s['agg'] : 'none';

            $groups = aggregator::group_by_label($data, $labelcol, $valuecol, $natozero);
            if ($labels === null) {
                $labels = array_map('strval', array_keys($groups));
            }
            $values = [];
            foreach ($labels as $label) {
                $vals = $groups[$label] ?? [];
                $values[] = $vals ? round(aggregator::aggregate($vals, $agg), 4) : static::empty_value($s);
            }

            $legend = trim($s['label'] ?? '');
            if ($legend === '') {
                $legend = $agg !== 'none' ? "{$valuecol} ({$agg})" : $valuecol;
            }
            $unique = $legend;
            for ($n = 2; isset($used[$unique]); $n++) {
                $unique = "{$legend} {$n}";
            }
            $used[$unique] = true;

            $result[] = $s + ['legend' => $unique, 'values' => $values];
        }
        return [$labels ?? [], $result];
    }
}
