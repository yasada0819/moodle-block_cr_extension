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
use block_cr_extension\local\data_provider;

/**
 * Block listing the reports of this course that have charts.
 *
 * Works like the Configurable Reports block: no settings, a list of links to
 * the view page, and a link to the management page for report managers.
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
     * Pages the block can be added to.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['all' => true];
    }

    /**
     * One list per page is enough.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * No site-level settings yet.
     *
     * @return bool
     */
    public function has_config() {
        return false;
    }

    /**
     * Build the block content.
     *
     * @return stdClass
     */
    public function get_content() {
        global $USER;

        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        $courseid = (int) $this->page->course->id;

        // Reports this user may view here, keeping only those with charts.
        $reports = data_provider::get_available_reports($courseid, (int) $USER->id);
        $counts = chart_definition::count_by_report(array_keys($reports));
        $items = [];
        foreach ($reports as $reportid => $name) {
            if (!empty($counts[$reportid])) {
                $url = new moodle_url('/blocks/cr_extension/view.php', ['id' => $reportid, 'courseid' => $courseid]);
                $items[] = html_writer::link($url, $name);
            }
        }
        if ($items) {
            $this->content->text = html_writer::alist($items, ['class' => 'list-unstyled mb-0']);
        }

        if (access::can_manage_any(access::course_context($courseid))) {
            $url = new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $courseid]);
            $this->content->footer = html_writer::link($url, get_string('managecharts', 'block_cr_extension'));
            if (!$items) {
                $this->content->text = html_writer::span(get_string('nochartsyet', 'block_cr_extension'), 'text-muted');
            }
        }
        return $this->content;
    }
}
