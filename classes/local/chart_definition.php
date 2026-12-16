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
            'pie' => chart\pie::class,
            'scatter' => chart\scatter::class,
            'radar' => chart\radar::class,
        ];
    }

    /**
     * Charts of one report, in display order.
     *
     * @param int $reportid
     * @return stdClass[]
     */
    public static function get_for_report(int $reportid): array {
        global $DB;
        return array_values($DB->get_records(self::TABLE, ['reportid' => $reportid], 'sortorder ASC, id ASC'));
    }

    /**
     * Number of charts per report.
     *
     * @param int[] $reportids
     * @return array reportid => count
     */
    public static function count_by_report(array $reportids): array {
        global $DB;
        if (!$reportids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($reportids);
        return $DB->get_records_sql_menu(
            "SELECT reportid, COUNT(1) FROM {" . self::TABLE . "} WHERE reportid $insql GROUP BY reportid",
            $params
        );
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
     * @return int Chart id.
     */
    public static function save(int $reportid, string $charttype, string $name, array $config, int $id = 0): int {
        global $DB, $USER;
        $now = time();
        $record = (object) [
            'reportid' => $reportid,
            'charttype' => $charttype,
            'name' => $name,
            'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
            'usermodified' => $USER->id,
            'timemodified' => $now,
        ];
        if ($id) {
            $record->id = $id;
            $DB->update_record(self::TABLE, $record);
            return $id;
        }
        $record->timecreated = $now;
        $record->sortorder = (int) $DB->get_field(self::TABLE, 'COALESCE(MAX(sortorder), 0) + 1', ['reportid' => $reportid]);
        return $DB->insert_record(self::TABLE, $record);
    }

    /**
     * Delete a chart.
     *
     * @param int $id
     * @return void
     */
    public static function delete(int $id): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['id' => $id]);
    }

    /**
     * Render one stored chart as a canvas for chartrenderer.js, with image download buttons.
     *
     * The caller must load block_cr_extension/chartrenderer once per page. The
     * canvas must not pass through format_text(), which strips it.
     *
     * @param stdClass $chart
     * @param dataset $data
     * @param string $reportname Used in the image file name.
     * @return string HTML
     * @throws \moodle_exception
     */
    public static function render(stdClass $chart, dataset $data, string $reportname = ''): string {
        $chartjs = self::build($chart, $data);
        $height = max(200, min(1200, (int) (self::config($chart)['height'] ?? 400)));
        $name = format_string($chart->name);
        $canvas = \html_writer::tag('canvas', '', [
            'class' => 'cr-chartjs-pending',
            'role' => 'img',
            'aria-label' => $name,
            'data-chartjs-config' => json_encode($chartjs, JSON_UNESCAPED_UNICODE),
        ]);

        // The image is made in the browser from the drawn canvas; nothing is sent to the server.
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
            \html_writer::tag('h4', $name, ['class' => 'h5 mt-3']) .
            \html_writer::div($canvas, 'block-cr-extension-chart', ['style' => "position:relative; width:100%; height:{$height}px;"]) .
            \html_writer::div($buttons, 'mt-1 text-end') .
            \html_writer::end_div();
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
