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
use moodle_exception;

/**
 * Radar chart: one axis per label, one dataset per series.
 *
 * Ported from plugin_radar in block_configurablereports_extension. The output
 * is the same Chart.js configuration; only the input changed from column
 * indexes of the formatted report table to column aliases of raw rows.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class radar {

    /** @var array[] Background / border colour pairs, reused in order. */
    protected const PALETTE = [
        ['rgba(54, 162, 235, 0.2)', 'rgba(54, 162, 235, 1)'],
        ['rgba(255, 99, 132, 0.2)', 'rgba(255, 99, 132, 1)'],
        ['rgba(75, 192, 192, 0.2)', 'rgba(75, 192, 192, 1)'],
        ['rgba(255, 205, 86, 0.2)', 'rgba(255, 205, 86, 1)'],
        ['rgba(153, 102, 255, 0.2)', 'rgba(153, 102, 255, 1)'],
        ['rgba(255, 159, 64, 0.2)', 'rgba(255, 159, 64, 1)'],
        ['rgba(201, 203, 207, 0.2)', 'rgba(201, 203, 207, 1)'],
    ];

    /** @var int Number of series rows offered in the form. */
    public const MAX_SERIES = 5;

    /**
     * Build from the stored settings (see form_to_config()).
     *
     * @param dataset $data
     * @param array $config
     * @return array Chart.js config.
     */
    public static function build_from_config(dataset $data, array $config): array {
        return self::build($data, (string) ($config['labelcol'] ?? ''), $config['series'] ?? [], $config);
    }

    /**
     * Add this chart type's fields to the edit form.
     *
     * Series use flat field names (series1_column ...) instead of repeated groups:
     * array fields inside addGroup are not restored correctly when the form is reopened.
     *
     * @param \MoodleQuickForm $mform
     * @param array $columns column name => label, already including '' => choose.
     * @return void
     */
    public static function define_form(\MoodleQuickForm $mform, array $columns): void {
        $mform->addElement('select', 'labelcol', get_string('labelcol', 'block_cr_extension'), $columns);
        $mform->addHelpButton('labelcol', 'labelcol', 'block_cr_extension');
        $mform->addRule('labelcol', null, 'required', null, 'client');

        $aggs = [];
        foreach (aggregator::METHODS as $method) {
            $aggs[$method] = get_string('agg_' . $method, 'block_cr_extension');
        }
        for ($i = 1; $i <= self::MAX_SERIES; $i++) {
            $mform->addElement('header', "series{$i}", get_string('seriesn', 'block_cr_extension', $i));
            $mform->setExpanded("series{$i}", $i === 1);
            $mform->addElement('select', "series{$i}_column", get_string('seriescol', 'block_cr_extension'), $columns);
            $mform->addElement('select', "series{$i}_agg", get_string('seriesagg', 'block_cr_extension'), $aggs);
            $mform->addElement('text', "series{$i}_label", get_string('serieslabel', 'block_cr_extension'));
            $mform->setType("series{$i}_label", PARAM_TEXT);
        }
        $mform->addRule('series1_column', null, 'required', null, 'client');

        $mform->addElement('header', 'displayheader', get_string('display', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'natozero', get_string('natozero', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'showlegend', get_string('showlegend', 'block_cr_extension'));
        $mform->setDefault('showlegend', 1);
        $mform->addElement('text', 'scalemin', get_string('scalemin', 'block_cr_extension'));
        $mform->setType('scalemin', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'scalemax', get_string('scalemax', 'block_cr_extension'));
        $mform->setType('scalemax', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'height', get_string('height', 'block_cr_extension'));
        $mform->setType('height', PARAM_INT);
        $mform->setDefault('height', 400);
    }

    /**
     * Validate this chart type's fields.
     *
     * @param array $data
     * @return array field => error
     */
    public static function validate_form(array $data): array {
        $errors = [];
        foreach (['scalemin', 'scalemax'] as $field) {
            if (($data[$field] ?? '') !== '' && !is_numeric($data[$field])) {
                $errors[$field] = get_string('err_numeric', 'form');
            }
        }
        if (($data['labelcol'] ?? '') === '') {
            $errors['labelcol'] = get_string('required');
        }
        if (($data['series1_column'] ?? '') === '') {
            $errors['series1_column'] = get_string('required');
        }
        return $errors;
    }

    /**
     * Stored settings from submitted form data.
     *
     * @param \stdClass $data
     * @return array
     */
    public static function form_to_config(\stdClass $data): array {
        $series = [];
        for ($i = 1; $i <= self::MAX_SERIES; $i++) {
            $column = (string) ($data->{"series{$i}_column"} ?? '');
            if ($column === '') {
                continue;
            }
            $series[] = [
                'column' => $column,
                'agg' => (string) ($data->{"series{$i}_agg"} ?? 'none'),
                'label' => (string) ($data->{"series{$i}_label"} ?? ''),
            ];
        }
        return [
            'labelcol' => (string) ($data->labelcol ?? ''),
            'series' => $series,
            'natozero' => !empty($data->natozero),
            'showlegend' => !empty($data->showlegend),
            'scalemin' => (string) ($data->scalemin ?? ''),
            'scalemax' => (string) ($data->scalemax ?? ''),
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
        $form = [
            'labelcol' => $config['labelcol'] ?? '',
            'natozero' => !empty($config['natozero']) ? 1 : 0,
            'showlegend' => !isset($config['showlegend']) || !empty($config['showlegend']) ? 1 : 0,
            'scalemin' => $config['scalemin'] ?? '',
            'scalemax' => $config['scalemax'] ?? '',
            'height' => $config['height'] ?? 400,
        ];
        foreach (array_values($config['series'] ?? []) as $i => $s) {
            $n = $i + 1;
            $form["series{$n}_column"] = $s['column'] ?? '';
            $form["series{$n}_agg"] = $s['agg'] ?? 'none';
            $form["series{$n}_label"] = $s['label'] ?? '';
        }
        return $form;
    }

    /**
     * Columns the stored settings refer to (to keep them selectable if the SQL changed).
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
     * Build the Chart.js configuration.
     *
     * @param dataset $data
     * @param string $labelalias Column whose values become the axes.
     * @param array $series List of ['column' => alias, 'agg' => method, 'label' => legend text or ''].
     * @param array $options natozero (bool), scalemin / scalemax ('' or number), showlegend (bool).
     * @return array Chart.js config.
     * @throws moodle_exception columnnotfound / noseries
     */
    public static function build(dataset $data, string $labelalias, array $series, array $options = []): array {
        $labelcol = $data->find_column($labelalias);
        if ($labelcol === null) {
            throw new moodle_exception('columnnotfound', 'block_cr_extension', '', s($labelalias));
        }
        $series = array_values(array_filter($series, static fn($s) => trim($s['column'] ?? '') !== ''));
        if (!$series) {
            throw new moodle_exception('noseries', 'block_cr_extension');
        }

        $natozero = !empty($options['natozero']);
        $labels = null;
        $datasets = [];
        $used = [];

        foreach ($series as $i => $s) {
            $valuecol = $data->find_column($s['column']);
            if ($valuecol === null) {
                throw new moodle_exception('columnnotfound', 'block_cr_extension', '', s($s['column']));
            }
            $agg = in_array($s['agg'] ?? '', aggregator::METHODS, true) ? $s['agg'] : 'none';

            $groups = aggregator::group_by_label($data, $labelcol, $valuecol, $natozero);
            if ($labels === null) {
                $labels = array_map('strval', array_keys($groups));
            }
            $values = [];
            foreach ($labels as $label) {
                $values[] = round(aggregator::aggregate($groups[$label] ?? [], $agg), 4);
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

            [$bg, $border] = self::PALETTE[$i % count(self::PALETTE)];
            $datasets[] = [
                'label' => $unique,
                'data' => $values,
                'backgroundColor' => $bg,
                'borderColor' => $border,
                'borderWidth' => 2,
                'pointBackgroundColor' => $border,
            ];
        }

        $scale = ['beginAtZero' => true];
        foreach (['scalemin' => 'min', 'scalemax' => 'max'] as $key => $chartkey) {
            if (isset($options[$key]) && is_numeric($options[$key])) {
                $scale[$chartkey] = (float) $options[$key];
            }
        }

        return [
            'type' => 'radar',
            'data' => [
                'labels' => $labels ?? [],
                'datasets' => $datasets,
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => [
                    'legend' => ['display' => $options['showlegend'] ?? true, 'position' => 'top'],
                ],
                'scales' => ['r' => $scale],
            ],
        ];
    }
}
