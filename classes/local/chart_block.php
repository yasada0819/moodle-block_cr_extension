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

use html_writer;
use moodle_exception;
use stdClass;

/**
 * A single chart shown in a block, loaded after the page.
 *
 * The block only checks that the viewer may see the chart and prints an empty frame;
 * chartblock.js then asks chart_ajax.php for the chart, so the report's SQL never
 * holds up the page. chart_ajax.php checks everything again.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chart_block {

    /** @var int Room for the chart title and the download buttons around the canvas. */
    protected const FRAME_EXTRA = 80;

    /**
     * Whether the viewer may see this chart from this course, without running the report.
     *
     * A hidden chart is seen only by people who manage its report.
     *
     * @param stdClass $chart
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function can_view(stdClass $chart, int $courseid, int $userid): bool {
        if (!$chart->visible && !self::can_manage($chart, $userid)) {
            return false;
        }
        return data_provider::can_view_report((int) $chart->reportid, $courseid, $userid);
    }

    /**
     * Whether the user manages the chart's report.
     *
     * @param stdClass $chart
     * @param int $userid
     * @return bool
     */
    public static function can_manage(stdClass $chart, int $userid): bool {
        global $DB;
        $report = $DB->get_record('block_configurable_reports', ['id' => $chart->reportid]);
        return $report && access::can_manage_report($report, $userid);
    }

    /**
     * The empty frame the block prints, as tall as the chart will be so the page does not jump.
     *
     * @param stdClass $chart
     * @param int $courseid
     * @return string
     */
    public static function placeholder(stdClass $chart, int $courseid): string {
        $config = chart_definition::config($chart);
        if ((string) ($config['tilecol'] ?? '') === '') {
            $height = max(200, min(1200, (int) ($config['height'] ?? 400)));
        } else {
            $height = max(120, min(800, (int) ($config['tileheight'] ?? 280)));
        }
        $height += self::FRAME_EXTRA;
        return html_writer::div(
            html_writer::div(get_string('loading', 'block_cr_extension'), 'text-muted small cr-chart-block-loading'),
            'cr-chart-block',
            [
                'data-chartid' => (int) $chart->id,
                'data-courseid' => $courseid,
                'style' => "min-height:{$height}px;",
            ]
        );
    }

    /**
     * What chart_ajax.php sends back: the chart's HTML, or that the block should disappear.
     *
     * @param int $chartid
     * @param int $courseid
     * @param int $userid
     * @return array ['html' => string] or ['hide' => true]
     */
    public static function load(int $chartid, int $courseid, int $userid): array {
        $chart = chart_definition::get($chartid);
        if (!$chart || !self::can_view($chart, $courseid, $userid)) {
            return ['hide' => true];
        }
        try {
            $data = data_provider::get_dataset((int) $chart->reportid, $courseid, $userid);
            if ($data->is_empty()) {
                return ['html' => html_writer::div(get_string('nodata', 'block_cr_extension'), 'text-muted small')];
            }
            return ['html' => chart_definition::render($chart, $data)];
        } catch (moodle_exception $e) {
            // The SQL failed, or the chart uses a column the report no longer returns.
            // Only the people who manage the report learn why; others just do not see it.
            if ($e->errorcode !== 'reportnotavailable' && self::can_manage($chart, $userid)) {
                // Not $OUTPUT->notification(): the renderer of AJAX requests prints nothing for it.
                return ['html' => html_writer::div(s($e->getMessage()), 'alert alert-warning mb-0')];
            }
            return ['hide' => true];
        }
    }
}
