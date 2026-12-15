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

use block_cr_extension\local\chart\radar;
use block_cr_extension\local\data_provider;

/**
 * Chart block for Configurable Reports SQL reports.
 *
 * Reads a report through data_provider and draws it with Chart.js, without
 * any change to block_configurable_reports.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_cr_extension extends block_base {

    /** @var int Number of series rows offered in the settings form. */
    public const MAX_SERIES = 5;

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
     * Several charts can sit on one page.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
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
     * Series configured in this instance.
     *
     * @return array List of ['column', 'agg', 'label'].
     */
    protected function get_series(): array {
        $series = [];
        for ($i = 1; $i <= self::MAX_SERIES; $i++) {
            $series[] = [
                'column' => (string) ($this->config->{"series{$i}_column"} ?? ''),
                'agg' => (string) ($this->config->{"series{$i}_agg"} ?? 'none'),
                'label' => (string) ($this->config->{"series{$i}_label"} ?? ''),
            ];
        }
        return $series;
    }

    /**
     * Message shown only to people who can edit the block; others see nothing.
     *
     * @param string $message
     * @return stdClass
     */
    protected function editor_message(string $message): stdClass {
        global $OUTPUT;
        $this->content->text = $this->page->user_is_editing() ? $OUTPUT->notification($message, 'info', false) : '';
        return $this->content;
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

        if (empty($this->config->reportid)) {
            return $this->editor_message(get_string('notconfigured', 'block_cr_extension'));
        }

        try {
            $data = data_provider::get_dataset((int) $this->config->reportid, (int) $this->page->course->id, (int) $USER->id);
            if ($data->is_empty()) {
                $this->content->text = html_writer::div(get_string('nodata', 'block_cr_extension'), 'text-muted');
                return $this->content;
            }
            $chart = radar::build($data, (string) ($this->config->labelcol ?? ''), $this->get_series(), [
                'natozero' => !empty($this->config->natozero),
                'scalemin' => $this->config->scalemin ?? '',
                'scalemax' => $this->config->scalemax ?? '',
                'showlegend' => !isset($this->config->showlegend) || !empty($this->config->showlegend),
            ]);
        } catch (moodle_exception $e) {
            if ($e->errorcode === 'reportnotavailable' && !$this->page->user_is_editing()) {
                // The viewer may not see this report: show nothing, and the empty block is hidden.
                return $this->content;
            }
            return $this->editor_message($e->getMessage());
        }

        $height = max(200, min(1200, (int) ($this->config->height ?? 400)));
        $canvas = html_writer::tag('canvas', '', [
            'class' => 'cr-chartjs-pending',
            'role' => 'img',
            'aria-label' => $this->title,
            'data-chartjs-config' => json_encode($chart, JSON_UNESCAPED_UNICODE),
        ]);
        $this->content->text = html_writer::div($canvas, 'block-cr-extension-chart',
            ['style' => "position:relative; width:100%; height:{$height}px;"]);

        if ($data->truncated) {
            $this->content->footer = get_string('truncated', 'block_cr_extension', data_provider::MAX_ROWS);
        }

        $this->page->requires->js_call_amd('block_cr_extension/chartrenderer', 'initAll');
        return $this->content;
    }
}
