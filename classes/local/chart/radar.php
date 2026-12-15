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
