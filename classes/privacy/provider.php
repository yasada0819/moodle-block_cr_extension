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

namespace block_cr_extension\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider.
 *
 * The only personal data is usermodified on chart definitions and dashboards.
 * Both are shared course content, so deleting a user's data anonymises the
 * field instead of deleting them. A chart's context is the course of its
 * report, a dashboard's the course it belongs to (the system context for the site).
 *
 * Report results are not stored: they stay under Configurable Reports and
 * the tables its SQL reads.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    /** @var string Charts joined to the context of their report's course. */
    private const CHARTS_SQL = "FROM {block_cr_extension_chart} ch
                                JOIN {block_configurable_reports} r ON r.id = ch.reportid
                                JOIN {context} ctx ON (r.courseid = :siteid AND ctx.contextlevel = :syslevel)
                                                   OR (r.courseid <> :siteid2 AND ctx.contextlevel = :courselevel
                                                       AND ctx.instanceid = r.courseid)";

    /** @var string Dashboards joined to the context of their course. */
    private const DASH_SQL = "FROM {block_cr_extension_dash} d
                                JOIN {context} ctx ON (d.courseid = :dsiteid AND ctx.contextlevel = :dsyslevel)
                                                   OR (d.courseid <> :dsiteid2 AND ctx.contextlevel = :dcourselevel
                                                       AND ctx.instanceid = d.courseid)";

    /**
     * Parameters for DASH_SQL.
     *
     * @return array
     */
    private static function dash_params(): array {
        return ['dsiteid' => SITEID, 'dsiteid2' => SITEID, 'dsyslevel' => CONTEXT_SYSTEM, 'dcourselevel' => CONTEXT_COURSE];
    }

    /**
     * Parameters for CHARTS_SQL.
     *
     * @return array
     */
    private static function charts_params(): array {
        return ['siteid' => SITEID, 'siteid2' => SITEID, 'syslevel' => CONTEXT_SYSTEM, 'courselevel' => CONTEXT_COURSE];
    }

    /**
     * Describe the stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('block_cr_extension_chart', [
            'usermodified' => 'privacy:metadata:chart:usermodified',
            'name' => 'privacy:metadata:chart:name',
            'timemodified' => 'privacy:metadata:chart:timemodified',
        ], 'privacy:metadata:chart');
        $collection->add_database_table('block_cr_extension_dash', [
            'usermodified' => 'privacy:metadata:dash:usermodified',
            'name' => 'privacy:metadata:dash:name',
            'timemodified' => 'privacy:metadata:dash:timemodified',
        ], 'privacy:metadata:dash');
        return $collection;
    }

    /**
     * Contexts where the user last changed a chart.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql("SELECT DISTINCT ctx.id " . self::CHARTS_SQL . " WHERE ch.usermodified = :userid",
            self::charts_params() + ['userid' => $userid]);
        $contextlist->add_from_sql("SELECT DISTINCT ctx.id " . self::DASH_SQL . " WHERE d.usermodified = :userid",
            self::dash_params() + ['userid' => $userid]);
        return $contextlist;
    }

    /**
     * Users who last changed a chart in a context.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $userlist->add_from_sql('usermodified',
            "SELECT ch.usermodified " . self::CHARTS_SQL . " WHERE ctx.id = :contextid",
            self::charts_params() + ['contextid' => $userlist->get_context()->id]);
        $userlist->add_from_sql('usermodified',
            "SELECT d.usermodified " . self::DASH_SQL . " WHERE ctx.id = :contextid",
            self::dash_params() + ['contextid' => $userlist->get_context()->id]);
    }

    /**
     * Ids of the dashboards in a context last changed by the given users.
     *
     * @param \context $context
     * @param int[] $userids
     * @return int[]
     */
    private static function dash_ids(\context $context, array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        return $DB->get_fieldset_sql("SELECT d.id " . self::DASH_SQL .
            " WHERE ctx.id = :contextid AND d.usermodified $insql",
            self::dash_params() + ['contextid' => $context->id] + $inparams);
    }

    /**
     * Ids of the charts in a context last changed by the given users.
     *
     * @param \context $context
     * @param int[] $userids
     * @return int[]
     */
    private static function chart_ids(\context $context, array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        return $DB->get_fieldset_sql("SELECT ch.id " . self::CHARTS_SQL .
            " WHERE ctx.id = :contextid AND ch.usermodified $insql",
            self::charts_params() + ['contextid' => $context->id] + $inparams);
    }

    /**
     * Export the charts the user last changed.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $ids = self::chart_ids($context, [$userid]);
            $dashids = self::dash_ids($context, [$userid]);
            if (!$ids && !$dashids) {
                continue;
            }
            $charts = [];
            foreach ($ids ? $DB->get_records_list('block_cr_extension_chart', 'id', $ids) : [] as $chart) {
                $charts[] = [
                    'name' => $chart->name,
                    'charttype' => $chart->charttype,
                    'timemodified' => transform::datetime($chart->timemodified),
                ];
            }
            $dashboards = [];
            foreach ($dashids ? $DB->get_records_list('block_cr_extension_dash', 'id', $dashids) : [] as $dash) {
                $dashboards[] = [
                    'name' => $dash->name,
                    'timemodified' => transform::datetime($dash->timemodified),
                ];
            }
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'block_cr_extension')], (object) ['charts' => $charts, 'dashboards' => $dashboards]);
        }
    }

    /**
     * Anonymise all charts in a context.
     *
     * @param \context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        $userlist = new userlist($context, 'block_cr_extension');
        self::get_users_in_context($userlist);
        self::anonymise(self::chart_ids($context, $userlist->get_userids()));
        self::anonymise_dashboards(self::dash_ids($context, $userlist->get_userids()));
    }

    /**
     * Anonymise the charts the user last changed.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::anonymise(self::chart_ids($context, [$userid]));
            self::anonymise_dashboards(self::dash_ids($context, [$userid]));
        }
    }

    /**
     * Anonymise the charts the given users last changed in one context.
     *
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        self::anonymise(self::chart_ids($userlist->get_context(), $userlist->get_userids()));
        self::anonymise_dashboards(self::dash_ids($userlist->get_context(), $userlist->get_userids()));
    }

    /**
     * Set usermodified to 0 on dashboards.
     *
     * @param int[] $ids
     * @return void
     */
    private static function anonymise_dashboards(array $ids): void {
        global $DB;
        if (!$ids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($ids);
        $DB->set_field_select('block_cr_extension_dash', 'usermodified', 0, "id $insql", $params);
    }

    /**
     * Set usermodified to 0 on charts.
     *
     * @param int[] $ids
     * @return void
     */
    private static function anonymise(array $ids): void {
        global $DB;
        if (!$ids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($ids);
        $DB->set_field_select('block_cr_extension_chart', 'usermodified', 0, "id $insql", $params);
    }
}
