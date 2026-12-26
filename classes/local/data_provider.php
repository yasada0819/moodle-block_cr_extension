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
use context_course;
use context_system;
use moodle_exception;

/**
 * Single entry point for reading Configurable Reports SQL results.
 *
 * Every consumer (charts, downloads, the dashboard, AI consultation) goes
 * through this class, so the permission check lives in one place:
 *
 *   1. resolve the report and the context it is viewed in (same rules as viewreport.php)
 *   2. ask Configurable Reports whether the user may view it
 *   3. let Configurable Reports prepare the SQL (placeholders, filters)
 *   4. run it and return raw rows, not the HTML-formatted report table
 *
 * No Configurable Reports file is modified; only its public methods are called.
 * Works with both the 5.2 API (prepare_sql() returns a string) and the 5.3.3 API
 * (prepare_sql() returns [$sql, $params]).
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class data_provider {

    /** @var int Hard cap on rows read into memory, whatever the report limit says. */
    public const MAX_ROWS = 5000;

    /**
     * Load the Configurable Reports classes this provider calls.
     *
     * @return void
     */
    protected static function require_cr(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        require_once($CFG->dirroot . '/blocks/configurable_reports/report.class.php');
        require_once($CFG->dirroot . '/blocks/configurable_reports/reports/sql/report.class.php');
    }

    /**
     * The context a report is viewed in from a given course, following viewreport.php.
     *
     * A global report takes the course it is viewed from; any other report is
     * only viewable from its own course (or anywhere, if it belongs to the site).
     *
     * @param \stdClass $report Row of block_configurable_reports.
     * @param int $courseid Course of the page showing the block.
     * @return array|null [\stdClass $report with courseid resolved, context] or null if out of scope.
     */
    protected static function resolve_scope(\stdClass $report, int $courseid): ?array {
        if (!empty($report->global)) {
            $report->courseid = $courseid;
        } else if ((int) $report->courseid !== $courseid && (int) $report->courseid !== (int) SITEID) {
            return null;
        }

        if ((int) $report->courseid === (int) SITEID) {
            return [$report, context_system::instance()];
        }
        $context = context_course::instance($report->courseid, IGNORE_MISSING);
        return $context ? [$report, $context] : null;
    }

    /**
     * Whether the user may view the report, as Configurable Reports decides it.
     *
     * Fails closed: a permission plugin that cannot be loaded (for example
     * coursecustomfield on a site without the Extension) denies access.
     *
     * @param \report_sql $reportclass
     * @param int $userid
     * @param context $context
     * @return bool
     */
    protected static function can_view(\report_sql $reportclass, int $userid, context $context): bool {
        try {
            return (bool) $reportclass->check_permissions($userid, $context);
        } catch (moodle_exception $e) {
            debugging('block_cr_extension: permission check failed for report ' .
                $reportclass->config->id . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * SQL reports the user may view from this course, for the block settings form.
     *
     * @param int $courseid
     * @param int $userid
     * @param int[]|null $onlyids Check only these reports (null: every report in scope).
     *        Lets callers skip the permission check of reports that have nothing to show.
     * @param bool $includehidden Include reports hidden in Configurable Reports. Its permission check
     *        lets only the people who manage a hidden report view it.
     * @return array reportid => name
     */
    public static function get_available_reports(int $courseid, int $userid, ?array $onlyids = null,
            bool $includehidden = true): array {
        global $DB;
        if ($onlyids !== null && !$onlyids) {
            return [];
        }
        self::require_cr();

        $where = "type = :type AND (courseid = :courseid OR global = 1 OR courseid = :siteid)";
        $params = ['type' => 'sql', 'courseid' => $courseid, 'siteid' => SITEID];
        if ($onlyids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_map('intval', $onlyids), SQL_PARAMS_NAMED, 'rid');
            $where .= " AND id $insql";
            $params += $inparams;
        }
        if (!$includehidden) {
            $where .= " AND visible = 1";
        }
        $records = $DB->get_records_select('block_configurable_reports', $where, $params, 'name ASC');

        $result = [];
        foreach ($records as $record) {
            $scope = self::resolve_scope(clone($record), $courseid);
            if (!$scope) {
                continue;
            }
            [$report, $context] = $scope;
            if (self::can_view(new \report_sql($report), $userid, $context)) {
                $result[$record->id] = format_string($record->name, true, ['context' => $context]);
            }
        }
        return $result;
    }

    /**
     * Whether the user may view the report from this course, without running its SQL.
     *
     * The same scope and permission check as get_dataset(), for pages that only need to
     * know whether to show something and load the data later.
     *
     * @param int $reportid
     * @param int $courseid Course of the page.
     * @param int $userid
     * @return bool
     */
    public static function can_view_report(int $reportid, int $courseid, int $userid): bool {
        global $DB;
        self::require_cr();

        $record = $DB->get_record('block_configurable_reports', ['id' => $reportid]);
        if (!$record || $record->type !== 'sql') {
            return false;
        }
        $scope = self::resolve_scope($record, $courseid);
        if (!$scope) {
            return false;
        }
        [$report, $context] = $scope;
        return self::can_view(new \report_sql($report), $userid, $context);
    }

    /**
     * Whether the installed Configurable Reports applies filters in prepare_sql() (5.3.3 and later).
     *
     * @return bool
     */
    public static function has_sql_filters(): bool {
        global $CFG;
        $file = $CFG->dirroot . '/blocks/configurable_reports/filter.class.php';
        if (!file_exists($file)) {
            return false;
        }
        require_once($file);
        return method_exists('filter_base', 'execute_for_sql_report');
    }

    /**
     * The report with its filters, for showing the filter form.
     *
     * The values are not handled here: Configurable Reports 5.3.3 and later reads the filter_* parameters of the
     * request itself in prepare_sql(). Version 5.2 does not, so there is no form to show with it.
     *
     * @param int $reportid
     * @param int $courseid Course of the page.
     * @param int $userid
     * @return \report_sql|null Null when the user may not view the report, it has no filters, or they would have no effect.
     */
    public static function get_filtered_report(int $reportid, int $courseid, int $userid): ?\report_sql {
        global $DB;
        self::require_cr();
        if (!self::has_sql_filters()) {
            return null;
        }
        $record = $DB->get_record('block_configurable_reports', ['id' => $reportid, 'type' => 'sql']);
        $scope = $record ? self::resolve_scope($record, $courseid) : null;
        if (!$scope) {
            return null;
        }
        [$report, $context] = $scope;
        $reportclass = new \report_sql($report);
        if (!self::can_view($reportclass, $userid, $context)) {
            return null;
        }
        $components = cr_unserialize($report->components);
        return empty($components['filters']['elements']) ? null : $reportclass;
    }

    /**
     * Run a report for a user and return its raw rows.
     *
     * @param int $reportid
     * @param int $courseid Course of the page showing the result.
     * @param int $userid
     * @param int $limit Maximum rows to read (capped at MAX_ROWS).
     * @return dataset
     * @throws moodle_exception reportnotavailable when the report is missing, out of scope,
     *         not an SQL report or not viewable by the user; querynotallowed for non-SELECT SQL.
     */
    public static function get_dataset(int $reportid, int $courseid, int $userid, int $limit = self::MAX_ROWS): dataset {
        global $DB;
        self::require_cr();

        $record = $DB->get_record('block_configurable_reports', ['id' => $reportid]);
        if (!$record || $record->type !== 'sql') {
            throw new moodle_exception('reportnotavailable', 'block_cr_extension');
        }
        $scope = self::resolve_scope($record, $courseid);
        if (!$scope) {
            throw new moodle_exception('reportnotavailable', 'block_cr_extension');
        }
        [$report, $context] = $scope;

        $reportclass = new \report_sql($report);
        if (!self::can_view($reportclass, $userid, $context)) {
            throw new moodle_exception('reportnotavailable', 'block_cr_extension');
        }

        $components = cr_unserialize($report->components);
        $querysql = $components['customsql']['config']->querysql ?? '';
        if (trim($querysql) === '') {
            return new dataset([], [], false);
        }

        $prepared = $reportclass->prepare_sql($querysql);
        [$sql, $params] = is_array($prepared) ? $prepared : [$prepared, []];

        // Charts only ever read. Configurable Reports can run INSERT/CREATE when its SQL security
        // setting is off; refuse any statement that is not plainly a single read (see is_read_only()
        // for what a keyword check can and cannot catch).
        if (!self::is_read_only($sql, $DB->get_dbfamily())) {
            throw new moodle_exception('querynotallowed', 'block_cr_extension');
        }

        $rs = $reportclass->execute_query($sql, $params);
        return self::read_rows($rs, min($limit, self::MAX_ROWS));
    }

    /**
     * Column names of a report, for the chart settings form.
     *
     * Reads one row; when the query returns no rows, the names are taken from the
     * SELECT clause instead, so the column pull-downs are never empty just because
     * the data happens to be empty (the bug the Extension plot forms had).
     *
     * @param int $reportid
     * @param int $courseid
     * @param int $userid
     * @return string[]
     */
    public static function get_columns(int $reportid, int $courseid, int $userid): array {
        global $DB;
        $data = self::get_dataset($reportid, $courseid, $userid, 1);
        if ($data->columns) {
            return $data->columns;
        }
        $components = cr_unserialize($DB->get_field('block_configurable_reports', 'components', ['id' => $reportid]));
        return sql_columns::parse($components['customsql']['config']->querysql ?? '');
    }

    /**
     * @var string Keywords that change data or schema, or write files, inside a statement that starts
     * with SELECT or WITH (or right after one: SQL Server needs no semicolon between statements).
     * Statements that can only stand on their own (COPY, LOCK, VACUUM, ...) are stopped by the
     * semicolon check, so their names stay usable as column aliases.
     */
    protected const WRITE_KEYWORDS = '~\b(INSERT|UPDATE|DELETE|MERGE|REPLACE\s+INTO|INTO|DROP|ALTER|CREATE|TRUNCATE' .
        '|GRANT|REVOKE|EXEC|EXECUTE)\b~i';

    /**
     * Whether the SQL is a single read-only statement starting with SELECT or WITH.
     *
     * Strings, quoted names and comments are blanked out first, so a keyword or a semicolon
     * inside them neither blocks a harmless report nor hides a statement. MySQL / MariaDB and
     * PostgreSQL read them differently (see code_only()), so the SQL must be read-only under
     * every reading. Refused outright: anything left unclosed, comments that MySQL or MariaDB
     * execute, optimizer hints, and comments that end in different places on different databases.
     *
     * This is a second line of defence, not a sandbox: a keyword check cannot see writes made
     * by calling functions (PostgreSQL setval(), lo_import(), dblink_exec(), ...). The first line
     * is Configurable Reports' own checks and who may write report SQL; for a hard guarantee,
     * the database user would have to be read-only.
     *
     * @param string $sql
     * @param string|null $dbfamily $DB->get_dbfamily() of the database that will run it. "--x" (no
     *        space) is a comment everywhere but in MySQL, so that reading is skipped for the others.
     *        Null: be read-only on all of them.
     * @return bool
     */
    public static function is_read_only(string $sql, ?string $dbfamily = null): bool {
        // Only try the readings that make a difference for this SQL.
        $backslashes = strpos($sql, '\\') === false ? ['none'] : ['none', 'all', 'estring'];
        if ($dbfamily === 'postgres') {
            // Moodle insists on standard_conforming_strings, so a backslash is an ordinary character outside E'...'.
            // The ESCAPE '\' that sql_like() adds for a text filter would look unclosed when read as MySQL does.
            $backslashes = array_values(array_diff($backslashes, ['all']));
        }
        $hashes = strpos($sql, '#') === false ? [false] : [false, true];
        $dollars = strpos($sql, '$') === false ? [false] : [false, true];
        $mysqldashes = in_array($dbfamily, [null, 'mysql'], true) && preg_match('~--[^\s]~', $sql) ? [false, true] : [false];
        foreach ($backslashes as $backslash) {
            foreach ($hashes as $hash) {
                foreach ($dollars as $dollar) {
                    foreach ($mysqldashes as $mysqldash) {
                        $code = self::code_only($sql, $backslash, $hash, $dollar, $mysqldash);
                        if ($code === null) {
                            return false;
                        }
                        if ($mysqldash && strpos(ltrim($code), '--') === 0) {
                            // Starts with "--x": a syntax error in MySQL, so this reading never runs.
                            continue;
                        }
                        if (!self::code_is_read_only($code)) {
                            return false;
                        }
                    }
                }
            }
        }
        return true;
    }

    /**
     * Checks on SQL whose strings and comments are already blanked out.
     *
     * @param string $code
     * @return bool
     */
    protected static function code_is_read_only(string $code): bool {
        $code = trim($code);
        if (!preg_match('~^(SELECT|WITH)\b~i', $code)) {
            return false;
        }
        if (preg_match(self::WRITE_KEYWORDS, $code)) {
            return false;
        }
        // A semicolon is only allowed at the very end.
        return strpos(rtrim($code, "; \t\n\r"), ';') === false;
    }

    /**
     * The SQL with every string, quoted name and comment replaced by a space, in one pass.
     *
     * @param string $sql
     * @param string $backslash Where a backslash escapes the next character: 'none' (standard SQL),
     *        'all' (MySQL: in strings, not in `names`) or 'estring' (PostgreSQL: only in E'...').
     * @param bool $hash # starts a comment to the end of the line (MySQL).
     * @param bool $dollar $tag$ ... $tag$ is a string (PostgreSQL).
     * @param bool $mysqldash -- starts a comment only when a space follows (MySQL: 1--1 is 2).
     * @return string|null Null when a string or comment is not closed, or a comment is refused.
     */
    protected static function code_only(string $sql, string $backslash, bool $hash, bool $dollar, bool $mysqldash): ?string {
        $out = '';
        $len = strlen($sql);
        $i = 0;
        while ($i < $len) {
            $c = $sql[$i];
            $two = substr($sql, $i, 2);
            if ($c === "'" || $c === '"' || $c === '`') {
                $escapes = ($backslash === 'all' && $c !== '`') || ($backslash === 'estring' && $c === "'" &&
                    preg_match('~(?<![A-Za-z0-9_$\x80-\xff])E$~i', substr($sql, max(0, $i - 2), min(2, $i))));
                $j = $i + 1;
                while (true) {
                    if ($j >= $len) {
                        return null;
                    }
                    if ($escapes && $sql[$j] === '\\') {
                        $j += 2;
                        continue;
                    }
                    if ($sql[$j] === $c) {
                        if ($j + 1 < $len && $sql[$j + 1] === $c) {
                            $j += 2;
                            continue;
                        }
                        break;
                    }
                    $j++;
                }
                $out .= ' ';
                $i = $j + 1;
            } else if ($two === '--' && $mysqldash && $i + 2 < $len && !ctype_space($sql[$i + 2])) {
                $out .= $two;
                $i += 2;
            } else if ($two === '--' || ($hash && $c === '#')) {
                $j = strpos($sql, "\n", $i);
                $end = $j === false ? $len : $j;
                // PostgreSQL also ends the comment at a lone carriage return; MySQL does not.
                if (strpos(rtrim(substr($sql, $i, $end - $i), "\r"), "\r") !== false) {
                    return null;
                }
                $out .= ' ';
                $i = $j === false ? $len : $j + 1;
            } else if ($two === '/*') {
                // MySQL and MariaDB run the body of /*! ... */, MariaDB that of /*M! ... */, and
                // /*+ ... */ holds optimizer hints (but a /*+++ banner +++*/ is only a comment).
                if (preg_match('~\G/\*(M?!|\+(?!\+))~i', $sql, $m, 0, $i)) {
                    return null;
                }
                $j = strpos($sql, '*/', $i + 2);
                if ($j === false) {
                    return null;
                }
                // PostgreSQL nests comments, MySQL does not: they would end in different places.
                if (strpos(substr($sql, $i + 2, $j - $i - 1), '/*') !== false) {
                    return null;
                }
                $out .= ' ';
                $i = $j + 2;
            } else if ($dollar && $c === '$' && preg_match('~\G\$([A-Za-z_][A-Za-z0-9_]*)?\$~', $sql, $m, 0, $i)) {
                $j = strpos($sql, $m[0], $i + strlen($m[0]));
                if ($j === false) {
                    return null;
                }
                $out .= ' ';
                $i = $j + strlen($m[0]);
            } else {
                $out .= $c;
                $i++;
            }
        }
        return $out;
    }

    /**
     * Read a recordset into a dataset, keeping raw values.
     *
     * @param mixed $rs Recordset, array of records, or false.
     * @param int $limit
     * @return dataset
     */
    protected static function read_rows($rs, int $limit = self::MAX_ROWS): dataset {
        $columns = [];
        $rows = [];
        $truncated = false;

        if (!$rs) {
            return new dataset([], [], false);
        }
        foreach ($rs as $record) {
            if (count($rows) >= $limit) {
                $truncated = true;
                break;
            }
            $record = (array) $record;
            if (!$columns) {
                $columns = array_keys($record);
            }
            $row = [];
            foreach ($record as $key => $value) {
                $row[$key] = is_string($value) ? str_replace('[[QUESTIONMARK]]', '?', $value) : $value;
            }
            $rows[] = $row;
        }
        if ($rs instanceof \moodle_recordset) {
            $rs->close();
        }
        return new dataset($columns, $rows, $truncated);
    }
}
