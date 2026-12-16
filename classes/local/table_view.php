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

/**
 * Rows of a report as an HTML table (view page and dashboard table cells).
 *
 * Cells go through format_text() like in Configurable Reports, so links built in SQL still work.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class table_view {

    /**
     * Render a slice of the rows.
     *
     * @param dataset $data
     * @param context $context
     * @param int $offset
     * @param int $limit
     * @return string
     */
    public static function render(dataset $data, context $context, int $offset, int $limit): string {
        $table = new \html_table();
        $table->head = array_map('s', $data->columns);
        $table->attributes['class'] = 'generaltable mt-3';
        foreach (array_slice($data->rows, $offset, $limit) as $row) {
            $cells = [];
            foreach ($data->columns as $column) {
                $cells[] = format_text((string) ($row[$column] ?? ''), FORMAT_HTML, ['para' => false, 'context' => $context]);
            }
            $table->data[] = $cells;
        }
        return \html_writer::div(\html_writer::table($table), 'table-responsive');
    }
}
