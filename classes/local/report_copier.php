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
 * Copy Configurable Reports reports from another course into this one.
 *
 * Ported from copy_from_course.php of block_configurablereports_extension,
 * which needed a hook in managereport.php. Differences:
 *
 * - the source report must be manageable by the user (manageownreports only
 *   allows their own reports), and the destination course needs managereports;
 * - the copy keeps the source's visibility instead of forcing it visible;
 * - components are checked with Configurable Reports' import validation when
 *   it exists (5.3.3). A report whose components would lose an element is not
 *   copied: dropping a permission element could widen who sees the report;
 * - the CRE charts and display settings of the report are copied with it.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_copier {

    /** @var string Copied. */
    public const COPIED = 'copied';
    /** @var string Not found, or the user may not manage it. */
    public const SKIPPED_ACCESS = 'access';
    /** @var string Components the destination site cannot load. */
    public const SKIPPED_COMPONENTS = 'components';
    /** @var string SQL that is not read-only. */
    public const SKIPPED_SQL = 'sql';
    /** @var string An SQL report, and the user may not write SQL reports in the destination. */
    public const SKIPPED_SQLCAPABILITY = 'sqlcapability';

    /**
     * Load the Configurable Reports functions used here.
     *
     * @return void
     */
    protected static function require_cr(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
    }

    /**
     * Whether the user may copy reports into this course.
     *
     * @param int $courseid
     * @return bool
     */
    public static function can_copy_into(int $courseid): bool {
        return has_capability('block/configurable_reports:managereports', access::course_context($courseid));
    }

    /**
     * Courses (other than the destination) with reports the user may manage, for the pull-down.
     *
     * One query for the reports, one for the courses; the ordering and labels come from
     * course_picker (same course in other years first, then the same category).
     *
     * @param int $destcourseid
     * @param int $userid
     * @return array courseid => label, in display order
     */
    public static function source_courses(int $destcourseid, int $userid): array {
        global $DB;
        $counts = [];
        $reports = $DB->get_records_select('block_configurable_reports', 'courseid <> ?', [$destcourseid], '',
            'id, courseid, ownerid');
        foreach ($reports as $report) {
            if (access::can_manage_report($report, $userid)) {
                $counts[(int) $report->courseid] = ($counts[(int) $report->courseid] ?? 0) + 1;
            }
        }
        if (!$counts) {
            return [];
        }

        $records = $DB->get_records_list('course', 'id', array_keys($counts), '', 'id, fullname, shortname, category');
        $courses = [];
        foreach ($records as $c) {
            $context = access::course_context((int) $c->id);
            $courses[] = (object) [
                'id' => (int) $c->id,
                'fullname' => (int) $c->id === (int) SITEID ? get_string('site') :
                    format_string($c->fullname, true, ['context' => $context]),
                'shortname' => (int) $c->id === (int) SITEID ? '' : format_string($c->shortname, true, ['context' => $context]),
                'category' => (int) $c->category,
                'reports' => $counts[(int) $c->id],
            ];
        }
        $dest = $DB->get_record('course', ['id' => $destcourseid], 'id, fullname, shortname, category', MUST_EXIST);

        return course_picker::options($courses, $dest, \core_course_category::make_categories_list(),
            get_string('samecourse', 'block_cr_extension'), get_string('reportsn', 'block_cr_extension'));
    }

    /**
     * Reports of a course the user may manage (and so copy).
     *
     * @param int $courseid
     * @param int $userid
     * @return stdClass[] id => report
     */
    public static function source_reports(int $courseid, int $userid): array {
        global $DB;
        $reports = $DB->get_records('block_configurable_reports', ['courseid' => $courseid], 'name ASC');
        return array_filter($reports, static fn($r) => access::can_manage_report($r, $userid));
    }

    /**
     * Whether the current user may create a report of this type in the destination course.
     *
     * The same rule Configurable Reports applies when a report is created, edited or copied:
     * SQL reports need managesqlreports there (and, when the site sets one, a place on its list
     * of users allowed to write SQL). Other report types need nothing beyond can_copy_into().
     *
     * @param stdClass $report Row of block_configurable_reports.
     * @param int $destcourseid
     * @return bool
     */
    public static function can_create_type(stdClass $report, int $destcourseid): bool {
        if ($report->type !== 'sql') {
            return true;
        }
        self::require_cr();
        return block_configurable_reports_can_managesqlreports(access::course_context($destcourseid));
    }

    /**
     * Whether a report's SQL would change data (or is not a single SELECT / WITH).
     *
     * Such reports are not copied: Configurable Reports runs them from viewreport.php when its
     * SQL security setting is off, and this plugin should not spread them to other courses.
     *
     * @param stdClass $report Row of block_configurable_reports.
     * @return bool
     */
    public static function has_unsafe_sql(stdClass $report): bool {
        global $DB;
        self::require_cr();
        if ($report->type !== 'sql') {
            return false;
        }
        $components = cr_unserialize($report->components ?? '');
        $sql = (string) ($components['customsql']['config']->querysql ?? '');
        return trim($sql) !== '' && !data_provider::is_read_only($sql, $DB->get_dbfamily());
    }

    /**
     * Copy one report and its charts into a course.
     *
     * @param int $reportid
     * @param int $destcourseid
     * @param int $userid New owner. Must be the current user: Configurable Reports checks the SQL
     *        permission for the logged-in user.
     * @return string One of COPIED, SKIPPED_ACCESS, SKIPPED_COMPONENTS, SKIPPED_SQL, SKIPPED_SQLCAPABILITY.
     */
    public static function copy(int $reportid, int $destcourseid, int $userid): string {
        global $DB;
        self::require_cr();

        $src = $DB->get_record('block_configurable_reports', ['id' => $reportid]);
        if (!$src || (int) $src->courseid === $destcourseid || !access::can_manage_report($src, $userid)) {
            return self::SKIPPED_ACCESS;
        }
        if (!self::can_create_type($src, $destcourseid)) {
            return self::SKIPPED_SQLCAPABILITY;
        }
        if (self::has_unsafe_sql($src)) {
            return self::SKIPPED_SQL;
        }

        $components = cr_unserialize($src->components ?? '');
        if (function_exists('cr_clean_imported_components')) {
            $cleaned = cr_clean_imported_components($components);
            if (self::count_elements($cleaned) !== self::count_elements($components)) {
                return self::SKIPPED_COMPONENTS;
            }
            $components = $cleaned;
        }
        // The SQL component stores the course it was written for.
        if (isset($components['customsql']['config']) && is_object($components['customsql']['config'])) {
            $components['customsql']['config']->courseid = $destcourseid;
        }

        $srcname = (int) $src->courseid === (int) SITEID ? get_string('site') :
            ($DB->get_field('course', 'shortname', ['id' => $src->courseid]) ?: get_string('deleted'));

        $new = clone($src);
        unset($new->id);
        $new->courseid = $destcourseid;
        $new->ownerid = $userid;
        $new->name = \core_text::substr($src->name . ' (' . $srcname . ')', 0, 128);
        $new->components = cr_serialize($components);
        $new->lastexecutiontime = 0;

        $transaction = $DB->start_delegated_transaction();
        $newid = $DB->insert_record('block_configurable_reports', $new);
        foreach (chart_definition::get_for_report($reportid) as $chart) {
            chart_definition::save($newid, $chart->charttype, $chart->name, chart_definition::config($chart), 0,
                !empty($chart->visible), false);
        }
        report_settings::copy($reportid, $newid);
        $transaction->allow_commit();

        // Configurable Reports 5.3.3 announces every report it creates, copies or imports (it
        // writes the row itself, as here: it has no API for creating one). Do the same, so
        // anything listening to its events sees copies made here too.
        if (class_exists('\block_configurable_reports\event\report_created')) {
            $created = $DB->get_record('block_configurable_reports', ['id' => $newid], '*', MUST_EXIST);
            \block_configurable_reports\event\report_created::create_from_report($created,
                access::course_context($destcourseid), ['copied' => true])->trigger();
        }

        // One log entry for the report and its charts.
        \block_cr_extension\event\report_copied::create([
            'objectid' => (int) $newid,
            'context' => access::course_context($destcourseid),
            'other' => ['sourcereportid' => (int) $reportid, 'sourcecourseid' => (int) $src->courseid],
        ])->trigger();

        return self::COPIED;
    }

    /**
     * Number of component elements, to tell whether validation dropped any.
     *
     * @param array $components
     * @return int
     */
    protected static function count_elements(array $components): int {
        $n = 0;
        foreach ($components as $compdata) {
            if (is_array($compdata) && isset($compdata['elements'])) {
                $n += count((array) $compdata['elements']);
            }
        }
        return $n;
    }
}
