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
 * Dashboards: rows of cells, each showing one CRE chart or the first rows of a report.
 *
 * Taken over from block_cr_dashboard. Differences:
 *
 * - cells point at CRE charts (chartid) instead of Configurable Reports plot components;
 * - a viewer sees the cells whose report they may view; the others are left out
 *   (block_cr_dashboard refused the whole dashboard);
 * - the view page loads one report at a time, so cells of the same report share one
 *   SQL run; there is no persistent cache (no copy of personal data kept between requests);
 * - management follows Configurable Reports' manage capabilities, like charts.
 *
 * Layout JSON: {"rows": [{"cols": 2, "cells": [{"type": "chart", "chartid": 5},
 * {"type": "table", "reportid": 3, "rows": 10}, {"type": "text", "format": "markdown", "text": "..."},
 * {"type": "empty"}]}]}
 *
 * Text cells read no report: they are drawn with the page through format_text().
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard {

    /** @var string Table name. */
    public const TABLE = 'block_cr_extension_dash';

    /** @var int Most columns in a row. */
    public const MAX_COLS = 4;

    /** @var int Most rows in a dashboard. */
    public const MAX_ROWS = 30;

    /** @var int[] Row counts offered for table cells. */
    public const TABLE_ROWS = [5, 10, 20, 50];

    /** @var int Longest text in a text cell. */
    public const MAX_TEXT = 10000;

    /**
     * Dashboards of a course.
     *
     * @param int $courseid
     * @param bool $includehidden Also hidden ones (for managers).
     * @return stdClass[]
     */
    public static function get_for_course(int $courseid, bool $includehidden): array {
        global $DB;
        $params = ['courseid' => $courseid];
        if (!$includehidden) {
            $params['visible'] = 1;
        }
        return array_values($DB->get_records(self::TABLE, $params, 'name ASC, id ASC'));
    }

    /**
     * Load one dashboard.
     *
     * @param int $id
     * @return stdClass|null
     */
    public static function get(int $id): ?stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $id]) ?: null;
    }

    /**
     * Create or update a dashboard.
     *
     * @param int $courseid
     * @param string $name
     * @param bool $visible
     * @param array $layout Will be normalised.
     * @param int $id 0 to create.
     * @return int
     */
    public static function save(int $courseid, string $name, bool $visible, array $layout, int $id = 0): int {
        global $DB, $USER;
        $now = time();
        $record = (object) [
            'courseid' => $courseid,
            'name' => $name,
            'visible' => $visible ? 1 : 0,
            'layout' => json_encode(self::normalise_layout($layout), JSON_UNESCAPED_UNICODE),
            'usermodified' => $USER->id,
            'timemodified' => $now,
        ];
        if ($id) {
            $record->id = $id;
            $DB->update_record(self::TABLE, $record);
            self::trigger(\block_cr_extension\event\dashboard_updated::class, $record);
            return $id;
        }
        $record->timecreated = $now;
        $record->id = $DB->insert_record(self::TABLE, $record);
        self::trigger(\block_cr_extension\event\dashboard_created::class, $record);
        return (int) $record->id;
    }

    /**
     * Show or hide a dashboard.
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
        if ($dash = self::get($id)) {
            self::trigger(\block_cr_extension\event\dashboard_updated::class, $dash);
        }
    }

    /**
     * Delete a dashboard.
     *
     * @param int $id
     * @return void
     */
    public static function delete(int $id): void {
        global $DB;
        $dash = self::get($id);
        if (!$dash) {
            return;
        }
        $DB->delete_records(self::TABLE, ['id' => $id]);
        self::trigger(\block_cr_extension\event\dashboard_deleted::class, $dash);
    }

    /**
     * Log a change to a dashboard, in the context of its course.
     *
     * @param string $eventclass One of the block_cr_extension\event\dashboard_* classes.
     * @param stdClass $dash The dashboard record (for a deletion, as it was before).
     * @return void
     */
    protected static function trigger(string $eventclass, stdClass $dash): void {
        $eventclass::create([
            'objectid' => (int) $dash->id,
            'context' => access::course_context((int) $dash->courseid),
            'other' => ['name' => (string) $dash->name, 'visible' => (int) $dash->visible],
        ])->trigger();
    }

    /**
     * Decoded, normalised layout of a dashboard.
     *
     * @param stdClass $dashboard
     * @return array
     */
    public static function layout(stdClass $dashboard): array {
        $layout = json_decode($dashboard->layout ?? '', true);
        return self::normalise_layout(is_array($layout) ? $layout : []);
    }

    /**
     * Keep only well-formed rows and cells; the layout comes from the browser.
     *
     * @param array $layout
     * @return array
     */
    public static function normalise_layout(array $layout): array {
        $rows = [];
        foreach (array_slice(array_values((array) ($layout['rows'] ?? [])), 0, self::MAX_ROWS) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $cols = max(1, min(self::MAX_COLS, (int) ($row['cols'] ?? 1)));
            $cells = [];
            $given = array_values((array) ($row['cells'] ?? []));
            for ($i = 0; $i < $cols; $i++) {
                $cells[] = self::normalise_cell(is_array($given[$i] ?? null) ? $given[$i] : []);
            }
            $rows[] = ['cols' => $cols, 'cells' => $cells];
        }
        return ['rows' => $rows];
    }

    /**
     * One well-formed cell.
     *
     * @param array $cell
     * @return array
     */
    protected static function normalise_cell(array $cell): array {
        $type = $cell['type'] ?? 'empty';
        if ($type === 'chart' && (int) ($cell['chartid'] ?? 0) > 0) {
            return ['type' => 'chart', 'chartid' => (int) $cell['chartid']];
        }
        if ($type === 'text' && is_string($cell['text'] ?? null)) {
            return [
                'type' => 'text',
                'format' => ($cell['format'] ?? '') === 'html' ? 'html' : 'markdown',
                'text' => \core_text::substr($cell['text'], 0, self::MAX_TEXT),
            ];
        }
        if ($type === 'table' && (int) ($cell['reportid'] ?? 0) > 0) {
            $rows = (int) ($cell['rows'] ?? 10);
            return [
                'type' => 'table',
                'reportid' => (int) $cell['reportid'],
                'rows' => in_array($rows, self::TABLE_ROWS, true) ? $rows : 10,
            ];
        }
        return ['type' => 'empty'];
    }

    /**
     * Cells grouped by the report they read, so each report runs once.
     *
     * Chart cells are resolved to their report; cells whose chart no longer exists
     * are left out (the view page then removes them).
     *
     * @param array $layout Normalised layout.
     * @return array reportid => [cell key "row-col" => cell (charts also get 'chart' => record)]
     */
    public static function cells_by_report(array $layout): array {
        global $DB;
        $chartids = [];
        foreach ($layout['rows'] as $row) {
            foreach ($row['cells'] as $cell) {
                if ($cell['type'] === 'chart') {
                    $chartids[] = $cell['chartid'];
                }
            }
        }
        $charts = $chartids ? $DB->get_records_list(chart_definition::TABLE, 'id', array_unique($chartids)) : [];

        $groups = [];
        foreach ($layout['rows'] as $r => $row) {
            foreach ($row['cells'] as $c => $cell) {
                $key = "{$r}-{$c}";
                if ($cell['type'] === 'chart' && isset($charts[$cell['chartid']])) {
                    $chart = $charts[$cell['chartid']];
                    $groups[(int) $chart->reportid][$key] = $cell + ['chart' => $chart];
                } else if ($cell['type'] === 'table') {
                    $groups[$cell['reportid']][$key] = $cell;
                }
            }
        }
        return $groups;
    }

    /**
     * Whether the user may see the dashboard at all (its cells are checked one by one later).
     *
     * @param stdClass $dashboard
     * @return bool
     */
    public static function can_view(stdClass $dashboard): bool {
        $context = access::course_context((int) $dashboard->courseid);
        if (!empty($dashboard->visible)) {
            return true;
        }
        return access::can_manage_dashboards($context);
    }
}
