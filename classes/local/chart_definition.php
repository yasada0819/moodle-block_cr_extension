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

use stdClass;

/**
 * Chart definitions stored per report in block_cr_extension_chart.
 *
 * One report can have several charts. The block, the view page and later
 * the dashboard all read the same definitions.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chart_definition {

    /** @var string Table name. */
    public const TABLE = 'block_cr_extension_chart';

    /**
     * Chart types and their builder classes.
     *
     * @return array type => class name
     */
    public static function types(): array {
        return [
            'bar' => chart\bar::class,
            'line' => chart\line::class,
            'combo' => chart\combo::class,
            'pivot' => chart\pivot::class,
            'pie' => chart\pie::class,
            'scatter' => chart\scatter::class,
            'radar' => chart\radar::class,
        ];
    }

    /**
     * Charts of one report, in display order.
     *
     * @param int $reportid
     * @param bool $includehidden Also hidden charts (for people who manage the report).
     * @return stdClass[]
     */
    public static function get_for_report(int $reportid, bool $includehidden = true): array {
        global $DB;
        $params = ['reportid' => $reportid];
        if (!$includehidden) {
            $params['visible'] = 1;
        }
        return array_values($DB->get_records(self::TABLE, $params, 'sortorder ASC, id ASC'));
    }

    /**
     * Number of charts per report.
     *
     * @param int[] $reportids
     * @param bool $includehidden
     * @return array reportid => count
     */
    public static function count_by_report(array $reportids, bool $includehidden = true): array {
        global $DB;
        if (!$reportids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($reportids);
        $where = $includehidden ? '' : ' AND visible = 1';
        return $DB->get_records_sql_menu(
            "SELECT reportid, COUNT(1) FROM {" . self::TABLE . "} WHERE reportid $insql{$where} GROUP BY reportid",
            $params
        );
    }

    /**
     * Ids of the reports that have at least one chart, hidden or not.
     *
     * @return int[]
     */
    public static function report_ids_with_charts(): array {
        global $DB;
        return array_map('intval', $DB->get_fieldset_sql('SELECT DISTINCT reportid FROM {' . self::TABLE . '}'));
    }

    /**
     * Show or hide a chart.
     *
     * @param int $id
     * @param bool $visible
     * @return void
     */
    public static function set_visible(int $id, bool $visible): void {
        global $DB, $USER;
        $DB->update_record(self::TABLE, (object) [
            'id' => $id, 'visible' => $visible ? 1 : 0, 'usermodified' => $USER->id, 'timemodified' => time(),
        ]);
        if ($chart = self::get($id)) {
            self::trigger(\block_cr_extension\event\chart_updated::class, $chart);
        }
    }

    /**
     * Log a change to a chart, in the context of its report's course.
     *
     * @param string $eventclass One of the block_cr_extension\event\chart_* classes.
     * @param stdClass $chart The chart record (for a deletion, as it was before).
     * @return void
     */
    protected static function trigger(string $eventclass, stdClass $chart): void {
        global $DB;
        $courseid = (int) $DB->get_field('block_configurable_reports', 'courseid', ['id' => $chart->reportid]);
        $other = [
            'reportid' => (int) $chart->reportid,
            'charttype' => (string) $chart->charttype,
            'name' => (string) $chart->name,
            'visible' => (int) $chart->visible,
        ];
        $legacy = self::config($chart)[legacy_migrator::SOURCE_KEY] ?? null;
        if ($legacy !== null && $eventclass === \block_cr_extension\event\chart_created::class) {
            $other['legacyelement'] = (string) $legacy;
        }
        $context = $courseid && $DB->record_exists('course', ['id' => $courseid])
            ? access::course_context($courseid) : \context_system::instance();
        $eventclass::create([
            'objectid' => (int) $chart->id,
            'context' => $context,
            'other' => $other,
        ])->trigger();
    }

    /**
     * Load one chart.
     *
     * @param int $id
     * @return stdClass|null
     */
    public static function get(int $id): ?stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $id]) ?: null;
    }

    /**
     * Decoded settings of a chart.
     *
     * @param stdClass $chart
     * @return array
     */
    public static function config(stdClass $chart): array {
        $config = json_decode($chart->config ?? '', true);
        return is_array($config) ? $config : [];
    }

    /**
     * Create or update a chart.
     *
     * @param int $reportid
     * @param string $charttype
     * @param string $name
     * @param array $config
     * @param int $id 0 to create.
     * @param bool $visible Hidden charts are seen only by people who manage the report.
     * @param bool $log Trigger chart_created / chart_updated. Off only when the caller logs the
     *        change as a whole (a report copied with its charts logs one report_copied).
     * @return int Chart id.
     */
    public static function save(int $reportid, string $charttype, string $name, array $config, int $id = 0,
            bool $visible = true, bool $log = true): int {
        global $DB, $USER;
        $now = time();
        $record = (object) [
            'reportid' => $reportid,
            'charttype' => $charttype,
            'name' => $name,
            'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
            'visible' => $visible ? 1 : 0,
            'usermodified' => $USER->id,
            'timemodified' => $now,
        ];
        if ($id) {
            $record->id = $id;
            $DB->update_record(self::TABLE, $record);
            if ($log) {
                self::trigger(\block_cr_extension\event\chart_updated::class, $record);
            }
            return $id;
        }
        $record->timecreated = $now;
        $record->sortorder = (int) $DB->get_field(self::TABLE, 'COALESCE(MAX(sortorder), 0) + 1', ['reportid' => $reportid]);
        $record->id = $DB->insert_record(self::TABLE, $record);
        if ($log) {
            self::trigger(\block_cr_extension\event\chart_created::class, $record);
        }
        return (int) $record->id;
    }

    /**
     * Delete a chart.
     *
     * @param int $id
     * @return void
     */
    public static function delete(int $id): void {
        global $DB;
        $chart = self::get($id);
        if (!$chart) {
            return;
        }
        $DB->delete_records(self::TABLE, ['id' => $id]);
        self::trigger(\block_cr_extension\event\chart_deleted::class, $chart);
    }

    /**
     * Render one stored chart, with image download buttons.
     *
     * Without a tile column this is one canvas. With one, the rows are split by that
     * column and the chart is built once per tile, laid out in a grid; the download
     * buttons then save the whole grid as one image. The caller must load
     * block_cr_extension/chartrenderer once per page. The HTML must not pass through
     * format_text(), which strips canvas.
     *
     * @param stdClass $chart
     * @param dataset $data
     * @param string $reportname Used in the image file name.
     * @return string HTML
     * @throws \moodle_exception
     */
    public static function render(stdClass $chart, dataset $data, string $reportname = ''): string {
        $config = self::config($chart);
        $name = format_string($chart->name);
        $tilealias = (string) ($config['tilecol'] ?? '');

        if ($tilealias === '') {
            $height = max(200, min(1200, (int) ($config['height'] ?? 400)));
            $body = \html_writer::div(self::canvas(self::build($chart, $data), $name), 'block-cr-extension-chart',
                ['style' => "position:relative; width:100%; height:{$height}px;"]);
        } else {
            $body = self::render_tiles($chart, $config, $data);
        }

        // Images are made in the browser from the drawn canvases; nothing is sent to the server.
        $filename = clean_filename(trim(($reportname !== '' ? $reportname . ' - ' : '') . $chart->name));
        $buttons = '';
        foreach (['png' => 'saveaspng', 'jpeg' => 'saveasjpeg'] as $format => $string) {
            $buttons .= \html_writer::tag('button', get_string($string, 'block_cr_extension'), [
                'type' => 'button',
                'class' => 'btn btn-outline-secondary btn-sm me-1 cr-chart-download',
                'data-format' => $format,
                'data-filename' => $filename,
            ]);
        }

        return \html_writer::start_div('block-cr-extension-chartwrap mb-3') .
            \html_writer::tag('h4', $name, ['class' => 'h5 mt-3 cr-chart-title']) .
            $body .
            \html_writer::div($buttons, 'mt-1 text-end') .
            \html_writer::end_div();
    }

    /**
     * A canvas carrying its Chart.js config.
     *
     * @param array $chartjs
     * @param string $label Accessible name.
     * @return string
     */
    protected static function canvas(array $chartjs, string $label): string {
        return \html_writer::tag('canvas', '', [
            'class' => 'cr-chartjs-pending',
            'role' => 'img',
            'aria-label' => $label,
            'data-chartjs-config' => json_encode($chartjs, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * The chart once per value of the tile column, in a grid.
     *
     * @param stdClass $chart
     * @param array $config
     * @param dataset $data
     * @return string
     * @throws \moodle_exception
     */
    protected static function render_tiles(stdClass $chart, array $config, dataset $data): string {
        $tilecol = $data->find_column((string) $config['tilecol']);
        if ($tilecol === null) {
            throw new \moodle_exception('columnnotfound', 'block_cr_extension', '', s($config['tilecol']));
        }
        $tiles = chart\tiler::split($data, $tilecol);
        $total = count($tiles);
        $tiles = array_slice($tiles, 0, chart\tiler::MAX_TILES, true);

        $configs = [];
        foreach ($tiles as $label => $tiledata) {
            $configs[$label] = self::build($chart, $tiledata);
        }
        if (!isset($config['tilesamescale']) || !empty($config['tilesamescale'])) {
            $configs = chart\tiler::share_scales($configs);
        }

        $height = max(120, min(800, (int) ($config['tileheight'] ?? 280)));
        $columns = $config['tilecolumns'] ?? 'auto';
        $template = in_array($columns, ['2', '3', '4'], true) ?
            "repeat({$columns}, minmax(0, 1fr))" : 'repeat(auto-fill, minmax(260px, 1fr))';

        $html = '';
        foreach ($configs as $label => $chartjs) {
            // PHP turns numeric string keys into integers, so cast back.
            $label = (string) $label;
            $title = $label === '' ? get_string('tileempty', 'block_cr_extension') : format_string($label);
            $html .= \html_writer::div(
                \html_writer::div($title, 'small fw-bold mb-1 cr-tile-title') .
                \html_writer::div(self::canvas($chartjs, format_string($chart->name) . ': ' . $title), '',
                    ['style' => "position:relative; width:100%; height:{$height}px;"]),
                'border rounded p-2 cr-tile');
        }
        $grid = \html_writer::div($html, 'cr-tile-grid', ['style' => "display:grid; gap:10px; grid-template-columns:{$template};"]);
        if ($total > chart\tiler::MAX_TILES) {
            $grid .= \html_writer::div(get_string('tilestruncated', 'block_cr_extension',
                ['shown' => chart\tiler::MAX_TILES, 'total' => $total]), 'small text-muted mt-1');
        }
        return $grid;
    }

    /**
     * Build the Chart.js config for a stored chart.
     *
     * @param stdClass $chart
     * @param dataset $data
     * @return array
     * @throws \moodle_exception
     */
    public static function build(stdClass $chart, dataset $data): array {
        $class = self::types()[$chart->charttype] ?? null;
        if (!$class) {
            throw new \moodle_exception('unknowncharttype', 'block_cr_extension', '', s($chart->charttype));
        }
        return $class::build_from_config($data, self::config($chart));
    }
}
