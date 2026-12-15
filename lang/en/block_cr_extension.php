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

/**
 * English strings.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addchart'] = 'Add chart';
$string['agg_avg'] = 'Average';
$string['agg_count'] = 'Count';
$string['agg_max'] = 'Maximum';
$string['agg_median'] = 'Median';
$string['agg_min'] = 'Minimum';
$string['agg_none'] = 'None (first value)';
$string['agg_q1'] = 'First quartile';
$string['agg_q3'] = 'Third quartile';
$string['agg_sum'] = 'Sum';
$string['chart_radar'] = 'Radar';
$string['chartdeleted'] = 'Chart deleted.';
$string['chartname'] = 'Chart name';
$string['charts'] = 'Charts';
$string['chartsaved'] = 'Chart saved.';
$string['charttype'] = 'Chart type';
$string['columnnotfound'] = 'Column "{$a}" was not found in the report result. Check the alias in the report SQL.';
$string['columnsunavailable'] = 'The report columns could not be read: {$a}';
$string['confirmdelete'] = 'Delete the chart "{$a}"?';
$string['copiedn'] = '{$a} report(s) copied.';
$string['copiednone'] = 'No report was copied.';
$string['copyreports'] = 'Copy reports from another course';
$string['copyreports_desc'] = 'Reports are copied into {$a}, with their charts. Copies keep the visibility of the original and are owned by you.';
$string['copyselected'] = 'Copy selected reports';
$string['cr_extension:addinstance'] = 'Add a new Configurable Reports chart extension block';
$string['cr_extension:myaddinstance'] = 'Add a new Configurable Reports chart extension block to the Dashboard';
$string['display'] = 'Display';
$string['editchart'] = 'Edit chart';
$string['height'] = 'Height (px)';
$string['labelcol'] = 'Label column';
$string['labelcol_help'] = 'The column whose values become the chart labels (radar axes). Rows with the same label are aggregated.';
$string['managecharts'] = 'Manage charts';
$string['managereportsincr'] = 'Create or edit reports in Configurable Reports';
$string['missingcolumn'] = '{$a} (not in the current result)';
$string['natozero'] = 'Count non-numeric values as 0';
$string['nocharts'] = 'No charts';
$string['nochartsyet'] = 'No report has charts yet.';
$string['nodata'] = 'The report returned no rows.';
$string['noreports'] = 'There are no SQL reports you can manage in this course. Create one in Configurable Reports first.';
$string['noseries'] = 'Set at least one series column.';
$string['nosourcecourses'] = 'There are no other courses with reports you can manage.';
$string['pluginname'] = 'Configurable Reports chart extension';
$string['privacy:metadata:chart'] = 'Chart definitions attached to Configurable Reports SQL reports. Report results are not stored.';
$string['privacy:metadata:chart:name'] = 'The name of the chart.';
$string['privacy:metadata:chart:timemodified'] = 'When the chart was last changed.';
$string['privacy:metadata:chart:usermodified'] = 'The user who last changed the chart.';
$string['querynotallowed'] = 'Only read-only SELECT queries can be charted.';
$string['report'] = 'Report';
$string['reportnotavailable'] = 'The report does not exist, is not an SQL report, or cannot be viewed here.';
$string['scalemax'] = 'Scale maximum';
$string['scalemin'] = 'Scale minimum';
$string['seriesagg'] = 'Aggregation';
$string['seriescol'] = 'Value column';
$string['serieslabel'] = 'Legend label';
$string['seriesn'] = 'Series {$a}';
$string['showlegend'] = 'Show legend';
$string['skippedcomponents'] = '{$a} report(s) were not copied: they use components that are not available on this site, and copying them without those components could change who can see them.';
$string['sourcecourse'] = 'Copy from';
$string['truncated'] = 'Only the first {$a} rows are used.';
$string['type'] = 'Type';
$string['unknowncharttype'] = 'Unknown chart type: {$a}';
$string['viewincr'] = 'View in Configurable Reports';
