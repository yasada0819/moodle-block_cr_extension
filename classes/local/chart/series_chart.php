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
 * Charts made of one label column and up to five value series (radar, bar,
 * line, combo).
 *
 * Each series is a column with an aggregation and an optional legend text.
 * A chart type can add one extra pull-down per series (line: which axis;
 * combo: bar or line).
 *
 * Series use flat field names (series1_column ...) instead of repeated groups:
 * array fields inside addGroup are not restored correctly when the form is reopened.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class series_chart extends base {

    /** @var int Number of series rows offered in the form. */
    public const MAX_SERIES = 5;

    /**
     * Extra per-series pull-down, or null.
     *
     * @return array|null ['key' => setting name, 'string' => lang key, 'options' => value => label, 'default' => value]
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
     * Label column, series rows and N/A handling.
     *
     * @param MoodleQuickForm $mform
     * @param array $columns
     * @return void
     */
    protected static function define_data_fields(MoodleQuickForm $mform, array $columns): void {
        $mform->addElement('select', 'labelcol', get_string('labelcol', 'block_cr_extension'), $columns);
        $mform->addHelpButton('labelcol', 'labelcol', 'block_cr_extension');

        $aggs = [];
        foreach (aggregator::METHODS as $method) {
            $aggs[$method] = get_string('agg_' . $method, 'block_cr_extension');
        }
        $extra = static::series_extra();
        for ($i = 1; $i <= self::MAX_SERIES; $i++) {
            $mform->addElement('header', "series{$i}", get_string('seriesn', 'block_cr_extension', $i));
            $mform->setExpanded("series{$i}", $i === 1);
            $mform->addElement('select', "series{$i}_column", get_string('seriescol', 'block_cr_extension'), $columns);
            $mform->addElement('select', "series{$i}_agg", get_string('seriesagg', 'block_cr_extension'), $aggs);
            $mform->addElement('text', "series{$i}_label", get_string('serieslabel', 'block_cr_extension'));
            $mform->setType("series{$i}_label", PARAM_TEXT);
            if ($extra) {
                $field = "series{$i}_{$extra['key']}";
                $mform->addElement('select', $field, get_string($extra['string'], 'block_cr_extension'), $extra['options']);
                $mform->setDefault($field, $extra['default']);
            }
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
        return self::require_fields($data, ['labelcol', 'series1_column']);
    }

    /**
     * Stored series settings.
     *
     * @param stdClass $data
     * @return array
     */
    protected static function data_from_form(stdClass $data): array {
        $extra = static::series_extra();
        $series = [];
        for ($i = 1; $i <= self::MAX_SERIES; $i++) {
            $column = (string) ($data->{"series{$i}_column"} ?? '');
            if ($column === '') {
                continue;
            }
            $item = [
                'column' => $column,
                'agg' => (string) ($data->{"series{$i}_agg"} ?? 'none'),
                'label' => (string) ($data->{"series{$i}_label"} ?? ''),
            ];
            if ($extra) {
                $value = (string) ($data->{"series{$i}_{$extra['key']}"} ?? $extra['default']);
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
     * Form defaults, with the series spread over the flat fields.
     *
     * @param array $config
     * @return array
     */
    public static function config_to_form(array $config): array {
        $form = parent::config_to_form($config);
        $extra = static::series_extra();
        foreach (array_values($config['series'] ?? []) as $i => $s) {
            $n = $i + 1;
            $form["series{$n}_column"] = $s['column'] ?? '';
            $form["series{$n}_agg"] = $s['agg'] ?? 'none';
            $form["series{$n}_label"] = $s['label'] ?? '';
            if ($extra) {
                $form["series{$n}_{$extra['key']}"] = $s[$extra['key']] ?? $extra['default'];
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
