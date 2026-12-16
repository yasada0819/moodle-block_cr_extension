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

use block_cr_extension\local\access;
use block_cr_extension\local\chart_definition;
use block_cr_extension\local\dashboard;
use block_cr_extension\local\dashboard_view;
use block_cr_extension\local\data_provider;

/**
 * Configurable Reports chart extension block.
 *
 * Three display modes (block settings):
 * - list (default): the reports of this course that have charts, and its dashboards;
 * - dashboard: one dashboard of this course, filled report by report like the dashboard page;
 * - chart: one chart, drawn in the block.
 *
 * Viewers who may not see the content get an empty block, which Moodle hides.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_cr_extension extends block_base {

    /**
     * Initialise the block.
     *
     * @return void
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_cr_extension');
    }

    /**
     * Use the configured title.
     *
     * @return void
     */
    public function specialization() {
        if (!empty($this->config->title)) {
            $this->title = format_string($this->config->title, true, ['context' => $this->context]);
        }
    }

    /**
     * Pages the block can be added to.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['all' => true];
    }

    /**
     * Several blocks per page (e.g. one per chart).
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
    }

    /**
     * settings.php adds a Site administration link to the site-level management page.
     *
     * @return bool
     */
    public function has_config() {
        return true;
    }

    /**
     * Build the block content.
     *
     * @return stdClass
     */
    public function get_content() {
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        $courseid = (int) $this->page->course->id;
        switch ($this->config->displaymode ?? 'list') {
            case 'dashboard':
                $this->content_dashboard($courseid, (int) ($this->config->dashboardid ?? 0));
                break;
            case 'chart':
                $this->content_chart($courseid, (int) ($this->config->chartid ?? 0));
                break;
            default:
                $this->content_list($courseid);
        }

        // Whatever the mode, people who manage reports here get the way to the management page
        // (on the Dashboard /my, that is the site-level page).
        if (access::can_manage_any(access::course_context($courseid))) {
            $links = $this->content->footer !== '' ? [$this->content->footer] : [];
            $links[] = html_writer::link(new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $courseid]),
                get_string('managecharts', 'block_cr_extension'));
            $this->content->footer = implode(' | ', $links);
        }
        return $this->content;
    }

    /**
     * Message for people editing the page; nothing for others.
     *
     * @param string $message
     * @return void
     */
    protected function editor_message(string $message): void {
        global $OUTPUT;
        if ($this->page->user_is_editing()) {
            $this->content->text = $OUTPUT->notification($message, 'info', false);
        }
    }

    /**
     * List of reports with charts, and dashboards.
     *
     * @param int $courseid
     * @return void
     */
    protected function content_list(int $courseid): void {
        global $USER;
        $context = access::course_context($courseid);
        $canmanage = access::can_manage_any($context);
        $text = '';

        $dashboards = [];
        foreach (dashboard::get_for_course($courseid, access::can_manage_dashboards($context)) as $dash) {
            $url = new moodle_url('/blocks/cr_extension/dashboard.php', ['id' => $dash->id]);
            $dashboards[] = html_writer::link($url, format_string($dash->name, true, ['context' => $context]),
                $dash->visible ? [] : ['class' => 'dimmed_text']);
        }
        if ($dashboards) {
            $text .= html_writer::tag('h6', get_string('dashboards', 'block_cr_extension'), ['class' => 'mb-1']) .
                html_writer::alist($dashboards, ['class' => 'list-unstyled mb-2']);
        }

        // Reports this user may view here, keeping only those with charts. Only reports that have
        // charts at all go through Configurable Reports' permission check, which is the costly part.
        $reports = data_provider::get_available_reports($courseid, (int) $USER->id,
            chart_definition::report_ids_with_charts());
        $reportids = array_keys($reports);
        // Hidden charts count only for reports this user manages, as on view.php.
        $manageable = access::manageable_report_ids($reportids, (int) $USER->id);
        $visiblecounts = chart_definition::count_by_report($reportids, false);
        $allcounts = $manageable ? chart_definition::count_by_report($manageable, true) : [];
        $items = [];
        foreach ($reports as $reportid => $name) {
            if (!empty($visiblecounts[$reportid]) || !empty($allcounts[$reportid])) {
                $url = new moodle_url('/blocks/cr_extension/view.php', ['id' => $reportid, 'courseid' => $courseid]);
                $items[] = html_writer::link($url, $name);
            }
        }
        if ($items) {
            $text .= ($dashboards ? html_writer::tag('h6', get_string('reports', 'block_cr_extension'), ['class' => 'mb-1']) : '') .
                html_writer::alist($items, ['class' => 'list-unstyled mb-0']);
        }
        $this->content->text = $text;
        if ($canmanage && $text === '') {
            $this->content->text = html_writer::span(get_string('nochartsyet', 'block_cr_extension'), 'text-muted');
        }
    }

    /**
     * One dashboard of this course, embedded.
     *
     * @param int $courseid
     * @param int $dashboardid
     * @return void
     */
    protected function content_dashboard(int $courseid, int $dashboardid): void {
        $dash = dashboard::get($dashboardid);
        // Only a dashboard of the page's course, so a block cannot show another course's dashboard.
        if (!$dash || (int) $dash->courseid !== $courseid) {
            $this->editor_message(get_string('blocknotarget', 'block_cr_extension'));
            return;
        }
        if (!dashboard::can_view($dash)) {
            return;
        }
        $this->content->text = dashboard_view::skeleton($dash);
        $links = [html_writer::link(new moodle_url('/blocks/cr_extension/dashboard.php', ['id' => $dash->id]),
            get_string('opendashboard', 'block_cr_extension'))];
        if (access::can_manage_dashboards(access::course_context($courseid))) {
            $links[] = html_writer::link(new moodle_url('/blocks/cr_extension/dashboard_edit.php',
                ['courseid' => $courseid, 'id' => $dash->id]), get_string('editdashboard', 'block_cr_extension'));
        }
        $this->content->footer = implode(' | ', $links);
    }

    /**
     * One chart, drawn in the block.
     *
     * @param int $courseid
     * @param int $chartid
     * @return void
     */
    protected function content_chart(int $courseid, int $chartid): void {
        global $DB, $USER;
        $chart = chart_definition::get($chartid);
        if (!$chart) {
            $this->editor_message(get_string('blocknotarget', 'block_cr_extension'));
            return;
        }
        // A hidden chart is seen only by people who manage its report.
        if (!$chart->visible) {
            $report = $DB->get_record('block_configurable_reports', ['id' => $chart->reportid]);
            if (!$report || !access::can_manage_report($report, (int) $USER->id)) {
                return;
            }
        }
        try {
            // The permission check of the chart's report, for this viewer and this course.
            $data = data_provider::get_dataset((int) $chart->reportid, $courseid, (int) $USER->id);
            if ($data->is_empty()) {
                $this->content->text = html_writer::div(get_string('nodata', 'block_cr_extension'), 'text-muted small');
            } else {
                $this->content->text = chart_definition::render($chart, $data);
                $this->page->requires->js_call_amd('block_cr_extension/chartrenderer', 'initAll');
            }
        } catch (moodle_exception $e) {
            if ($e->errorcode !== 'reportnotavailable') {
                $this->editor_message($e->getMessage());
            }
            return;
        }
        $this->content->footer = html_writer::link(new moodle_url('/blocks/cr_extension/view.php',
            ['id' => $chart->reportid, 'courseid' => $courseid, 'chartid' => $chart->id]),
            get_string('openreport', 'block_cr_extension'));
    }
}
