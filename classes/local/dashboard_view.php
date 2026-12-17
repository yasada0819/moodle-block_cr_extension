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

namespace block_cr_extension\local;

use context;
use moodle_exception;
use moodle_url;
use stdClass;

/**
 * Drawing a dashboard: the empty grid on the page, and the cells of one report for the AJAX call.
 *
 * The page only lays out placeholders. dashboard.js then asks dashboard_ajax.php for one
 * report at a time, in the order the reports first appear, and fills that report's cells.
 * Cells the viewer may not see come back as "hide" and are left as empty slots (the other
 * cells keep their columns); a row with nothing visible left is removed.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard_view {

    /**
     * The grid of placeholders, and the JS that fills it.
     *
     * @param stdClass $dashboard
     * @return string HTML
     */
    public static function skeleton(stdClass $dashboard): string {
        global $PAGE;
        $layout = dashboard::layout($dashboard);
        $groups = dashboard::cells_by_report($layout);
        $reportof = [];
        foreach ($groups as $reportid => $cells) {
            foreach (array_keys($cells) as $key) {
                $reportof[$key] = $reportid;
            }
        }

        $loading = \html_writer::div(
            \html_writer::span('', 'spinner-border spinner-border-sm me-2', ['role' => 'status']) .
            get_string('loading', 'block_cr_extension'),
            'text-muted small p-3 text-center');

        $html = '';
        foreach ($layout['rows'] as $r => $row) {
            $cells = '';
            foreach ($row['cells'] as $c => $cell) {
                $key = "{$r}-{$c}";
                if ($cell['type'] === 'empty') {
                    $cells .= \html_writer::div('', 'cr-dash-cell cr-dash-empty');
                } else if ($cell['type'] === 'text') {
                    // No report to read: drawn now, cleaned by format_text() like any user text.
                    $format = $cell['format'] === 'html' ? FORMAT_HTML : FORMAT_MARKDOWN;
                    $cells .= \html_writer::div(
                        format_text($cell['text'], $format, ['context' => access::course_context((int) $dashboard->courseid)]),
                        'cr-dash-cell cr-dash-text p-2', ['style' => 'min-width:0;']);
                } else if (isset($reportof[$key])) {
                    $cells .= \html_writer::div($loading, 'cr-dash-cell border rounded p-2',
                        ['data-key' => $key, 'data-reportid' => $reportof[$key], 'style' => 'min-width:0;']);
                }
                // A chart that no longer exists: no cell at all.
            }
            $html .= \html_writer::div($cells, 'cr-dash-row mb-2',
                ['style' => "display:grid; gap:10px; grid-template-columns:repeat({$row['cols']}, minmax(0, 1fr));"]);
        }

        $PAGE->requires->js_call_amd('block_cr_extension/dashboard', 'init');
        return \html_writer::div($html, 'cr-dashboard', [
            'data-dashboardid' => $dashboard->id,
            'data-courseid' => $dashboard->courseid,
        ]);
    }

    /**
     * HTML of the cells of one report, for the user.
     *
     * @param stdClass $dashboard
     * @param int $reportid
     * @param int $userid
     * @return array ['cells' => key => html, 'hide' => key[]]
     */
    public static function report_cells(stdClass $dashboard, int $reportid, int $userid): array {
        global $DB;
        $courseid = (int) $dashboard->courseid;
        $context = access::course_context($courseid);
        $cells = dashboard::cells_by_report(dashboard::layout($dashboard))[$reportid] ?? [];
        if (!$cells) {
            return ['cells' => [], 'hide' => []];
        }

        $report = $DB->get_record('block_configurable_reports', ['id' => $reportid]);
        $canmanage = $report && access::can_manage_report($report, $userid);

        // Hidden charts are seen only by people who manage the report.
        $hide = [];
        foreach ($cells as $key => $cell) {
            if ($cell['type'] === 'chart' && empty($cell['chart']->visible) && !$canmanage) {
                $hide[] = $key;
                unset($cells[$key]);
            }
        }
        if (!$cells) {
            return ['cells' => [], 'hide' => $hide];
        }
        try {
            $data = data_provider::get_dataset($reportid, $courseid, $userid);
        } catch (moodle_exception $e) {
            if ($canmanage && $e->errorcode !== 'reportnotavailable') {
                $message = \html_writer::div(s($e->getMessage()), 'alert alert-warning mb-0');
                return ['cells' => array_fill_keys(array_keys($cells), $message), 'hide' => $hide];
            }
            // Not viewable for this user (or broken and they cannot fix it): leave the cells out.
            return ['cells' => [], 'hide' => array_merge($hide, array_keys($cells))];
        }

        $reportname = format_string($report->name, true, ['context' => $context]);
        $out = [];
        foreach ($cells as $key => $cell) {
            $out[$key] = self::cell_html($cell, $data, $context, $reportid, $courseid, $reportname, $canmanage);
        }
        return ['cells' => $out, 'hide' => $hide];
    }

    /**
     * One cell.
     *
     * @param array $cell
     * @param dataset $data
     * @param context $context
     * @param int $reportid
     * @param int $courseid
     * @param string $reportname
     * @param bool $canmanage Show errors.
     * @return string
     */
    protected static function cell_html(array $cell, dataset $data, context $context, int $reportid, int $courseid,
            string $reportname, bool $canmanage): string {
        $viewurl = new moodle_url('/blocks/cr_extension/view.php', ['id' => $reportid, 'courseid' => $courseid]);

        if ($data->is_empty()) {
            $title = $cell['type'] === 'chart' ? format_string($cell['chart']->name) : $reportname;
            return \html_writer::tag('h4', $title, ['class' => 'h6']) .
                \html_writer::div(get_string('nodata', 'block_cr_extension'), 'text-muted small');
        }

        if ($cell['type'] === 'chart') {
            $note = empty($cell['chart']->visible) ?
                \html_writer::div(get_string('charthidden', 'block_cr_extension', format_string($cell['chart']->name)),
                    'small text-muted') : '';
            try {
                return $note . chart_definition::render($cell['chart'], $data, $reportname);
            } catch (moodle_exception $e) {
                return $canmanage ?
                    \html_writer::div(format_string($cell['chart']->name) . ': ' . s($e->getMessage()), 'alert alert-warning mb-0') :
                    '';
            }
        }

        return \html_writer::tag('h4', $reportname, ['class' => 'h6']) .
            table_view::render($data, $context, 0, $cell['rows']) .
            \html_writer::div(\html_writer::link($viewurl, get_string('viewallrows', 'block_cr_extension', count($data->rows))),
                'small text-end');
    }
}
