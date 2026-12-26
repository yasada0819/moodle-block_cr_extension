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
$string['adddashboard'] = 'Add dashboard';
$string['addseries'] = 'Add {no} more series';
$string['agg_avg'] = 'Average';
$string['agg_count'] = 'Count';
$string['agg_max'] = 'Maximum';
$string['agg_median'] = 'Median';
$string['agg_min'] = 'Minimum';
$string['agg_none'] = 'None (first value)';
$string['agg_q1'] = 'First quartile';
$string['agg_q3'] = 'Third quartile';
$string['agg_rows'] = 'None (one slice per row)';
$string['agg_sum'] = 'Sum';
$string['allcharts'] = 'All';
$string['applyfilters'] = 'Apply';
$string['axis_left'] = 'Left axis';
$string['axis_right'] = 'Right axis';
$string['bardirection'] = 'Bar direction';
$string['bardirection_horizontal'] = 'Horizontal';
$string['bardirection_vertical'] = 'Vertical';
$string['bargrouping'] = 'Bar grouping';
$string['bargrouping_grouped'] = 'Side by side';
$string['bargrouping_stacked'] = 'Stacked';
$string['blocknotarget'] = 'The dashboard or chart chosen for this block no longer exists here. Choose another in the block settings.';
$string['blocktitle'] = 'Block title';
$string['builder_addrow'] = 'Add row';
$string['builder_cellchart'] = 'Chart';
$string['builder_cellempty'] = 'Empty';
$string['builder_celltable'] = 'Table';
$string['builder_celltext'] = 'Text';
$string['builder_choose'] = 'Choose...';
$string['builder_columns'] = 'Columns';
$string['builder_deleterow'] = 'Delete row';
$string['builder_formathtml'] = 'HTML';
$string['builder_formatmarkdown'] = 'Markdown';
$string['builder_movedown'] = 'Move down';
$string['builder_moveup'] = 'Move up';
$string['builder_row'] = 'Row {$a}';
$string['builder_tablerows'] = 'First {$a} rows';
$string['chart'] = 'Chart';
$string['chart_bar'] = 'Bar';
$string['chart_combo'] = 'Bar and line';
$string['chart_line'] = 'Line';
$string['chart_pie'] = 'Pie';
$string['chart_pivot'] = 'Pivot';
$string['chart_radar'] = 'Radar';
$string['chart_scatter'] = 'Scatter';
$string['chartdeleted'] = 'Chart deleted.';
$string['charthidden'] = '"{$a}" is hidden: only people who manage the report can see it.';
$string['chartname'] = 'Chart name';
$string['charts'] = 'Charts';
$string['chartsaved'] = 'Chart saved.';
$string['charttype'] = 'Chart type';
$string['chartvisible'] = 'Show to people who can view the report';
$string['clearfilters'] = 'Clear filters';
$string['colors'] = 'Colours';
$string['colors_help'] = 'One colour per line. "#rrggbb" lines are used in order; "label=#rrggbb" fixes the colour of that label. Leave empty for the default colours.';
$string['colors_invalid'] = 'These lines are not colours: {$a}';
$string['columnnotfound'] = 'Column "{$a}" was not found in the report result. Check the alias in the report SQL.';
$string['columnsunavailable'] = 'The report columns could not be read: {$a}';
$string['combo_dualaxis'] = 'Put lines on a right axis';
$string['confirmdelete'] = 'Delete the chart "{$a}"?';
$string['confirmdeletedashboard'] = 'Delete the dashboard "{$a}"? The reports and charts it shows are not deleted.';
$string['copiedn'] = '{$a} report(s) copied.';
$string['copiednone'] = 'No report was copied.';
$string['copyreports'] = 'Copy reports from another course';
$string['copyreports_desc'] = 'Reports are copied into {$a}, with their charts. Copies keep the visibility of the original and are owned by you.';
$string['copyselected'] = 'Copy selected reports';
$string['cr_extension:addinstance'] = 'Add a new Configurable Reports Extension block';
$string['cr_extension:myaddinstance'] = 'Add a new Configurable Reports Extension block to the Dashboard';
$string['dashboard'] = 'Dashboard';
$string['dashboarddeleted'] = 'Dashboard deleted.';
$string['dashboardhidden'] = 'This dashboard is hidden. Only people who manage reports can see it.';
$string['dashboardname'] = 'Dashboard name';
$string['dashboards'] = 'Dashboards';
$string['dashboardsaved'] = 'Dashboard saved.';
$string['dashboardvisible'] = 'Show to people who can view its reports';
$string['datasettings'] = 'Data';
$string['display'] = 'Display';
$string['displaymode'] = 'Show';
$string['displaymode_chart'] = 'One chart';
$string['displaymode_dashboard'] = 'A dashboard';
$string['displaymode_list'] = 'List of reports and dashboards';
$string['displaysettings'] = 'Display settings';
$string['doughnut'] = 'Doughnut (hole in the middle)';
$string['editchart'] = 'Edit chart';
$string['editdashboard'] = 'Edit dashboard';
$string['editpermissions'] = 'Change in Configurable Reports';
$string['eventchartcreated'] = 'Chart created';
$string['eventchartdeleted'] = 'Chart deleted';
$string['eventchartupdated'] = 'Chart updated';
$string['eventdashboardcreated'] = 'Dashboard created';
$string['eventdashboarddeleted'] = 'Dashboard deleted';
$string['eventdashboardupdated'] = 'Dashboard updated';
$string['eventreportcopied'] = 'Report copied from another course';
$string['filled'] = 'Fill the area under lines';
$string['filterbyperiod'] = 'Filter by period';
$string['filtered'] = 'Showing filtered data.';
$string['filters'] = 'Filters';
$string['groupcol'] = 'Group column';
$string['groupcol_help'] = 'Optional. Points with the same value in this column form one coloured group with its own legend entry.';
$string['height'] = 'Height (px)';
$string['hiddensuffix'] = '(hidden)';
$string['hidenocharts'] = 'Hide reports without charts ({$a})';
$string['histogram'] = 'Histogram (no gaps between bars)';
$string['labelcol'] = 'Label column';
$string['labelcol_help'] = 'The column whose values become the chart labels (radar axes). Rows with the same label are aggregated.';
$string['layout'] = 'Layout';
$string['legacyplot'] = 'Legacy chart';
$string['loading'] = 'Loading…';
$string['managecharts'] = 'Manage charts and dashboards';
$string['managereportsincr'] = 'Create or edit reports in Configurable Reports';
$string['migrate'] = 'Migrate legacy charts';
$string['migrate_cannot'] = 'Cannot migrate: {$a}';
$string['migrate_columnmissing'] = 'the report has no column "{$a}"';
$string['migrate_desc'] = 'Charts made inside Configurable Reports reports (with the old Extension or Configurable Reports itself) are copied as charts of this plugin. The originals stay in Configurable Reports.';
$string['migrate_nocolumn'] = 'no column was chosen';
$string['migrate_unsupportedplot'] = 'charts of type "{$a}" are not supported';
$string['migrated'] = 'Migrated';
$string['migratedisabled'] = 'Legacy chart migration is turned off in Site administration.';
$string['migratedn'] = '{$a} chart(s) migrated.';
$string['migratednone'] = 'No chart was migrated.';
$string['migrateselected'] = 'Migrate selected charts';
$string['migrateto'] = 'Becomes';
$string['missingcolumn'] = '{$a} (not in the current result)';
$string['natozero'] = 'Count non-numeric values as 0';
$string['nocharts'] = 'No charts';
$string['nocolumn'] = '(none)';
$string['nodashboards'] = 'No dashboards yet.';
$string['nodata'] = 'The report returned no rows.';
$string['nodatafiltered'] = 'No data matches these filters.';
$string['nolegacyplots'] = 'No report you can manage in this course has legacy charts.';
$string['noreports'] = 'There are no SQL reports you can manage in this course. Create one in Configurable Reports first.';
$string['noseries'] = 'Set at least one series column.';
$string['nosourcecourses'] = 'There are no other courses with reports you can manage.';
$string['notcopyablesql'] = 'Cannot be copied: the SQL is not read-only (it contains statements that change data, or more than one statement).';
$string['notcopyablesqlcapability'] = 'Cannot be copied: you may not write SQL reports in this course (block/configurable_reports:managesqlreports is needed).';
$string['note_pchartline'] = 'A pChart line chart becomes a pivot drawn as lines; where one X value has several values per series, the first is used.';
$string['note_scatterlabel'] = 'The point label column is not carried over.';
$string['note_tiledpie'] = 'Only the first series is used for pie tiles.';
$string['nothinglisted'] = 'There are no visible dashboards or reports with charts. Hidden ones are on the management page.';
$string['nothingtoshow'] = 'This report has no charts and its table is hidden. Check its display settings.';
$string['opendashboard'] = 'Open the dashboard';
$string['openreport'] = 'Open the report';
$string['permissions'] = 'Who can view';
$string['permissions_condition'] = 'Condition: {$a}';
$string['permissions_default'] = 'Not set: people with the viewreports capability';
$string['permissions_desc'] = '"Who can view" is set in Configurable Reports. People who manage a report can always view it.';
$string['permissions_missing'] = 'A permission type is not installed on this site, so only people who manage the report can view it.';
$string['permissions_nocondition'] = 'There is no condition to combine these, so only people who manage the report can view it.';
$string['pluginname'] = 'Configurable Reports Extension';
$string['pointsize'] = 'Point size';
$string['privacy:metadata:chart'] = 'Chart definitions attached to Configurable Reports SQL reports. Report results are not stored.';
$string['privacy:metadata:chart:name'] = 'The name of the chart.';
$string['privacy:metadata:chart:timemodified'] = 'When the chart was last changed.';
$string['privacy:metadata:chart:usermodified'] = 'The user who last changed the chart.';
$string['privacy:metadata:dash'] = 'Dashboards that lay out charts and report tables in a course. Report results are not stored.';
$string['privacy:metadata:dash:name'] = 'The name of the dashboard.';
$string['privacy:metadata:dash:timemodified'] = 'When the dashboard was last changed.';
$string['privacy:metadata:dash:usermodified'] = 'The user who last changed the dashboard.';
$string['querynotallowed'] = 'Only read-only SELECT queries can be charted.';
$string['rcol'] = 'Size column';
$string['rcol_help'] = 'Optional. A numeric column that sets the size of each point, which makes a bubble chart.';
$string['report'] = 'Report';
$string['reporthidden'] = 'This report is hidden in Configurable Reports. Only people who manage it can see it.';
$string['reportnotavailable'] = 'The report does not exist, is not an SQL report, or cannot be viewed here.';
$string['reports'] = 'Reports';
$string['reportsandcharts'] = 'Reports and charts';
$string['reportsn'] = '{$a} reports';
$string['reversedatasets'] = 'Reverse the order of series';
$string['rscale'] = 'Size scaling';
$string['rscale_auto'] = 'Scale to the point size';
$string['rscale_raw'] = 'Use the values as pixels';
$string['samecourse'] = '[Same course]';
$string['saveasjpeg'] = 'Save as JPEG';
$string['saveaspng'] = 'Save as PNG';
$string['scalemax'] = 'Scale maximum';
$string['scalemin'] = 'Scale minimum';
$string['seriesagg'] = 'Aggregation';
$string['seriesaxis'] = 'Axis';
$string['seriescol'] = 'Value column';
$string['seriescolumn'] = 'Series column';
$string['seriescolumn_help'] = 'Each value of this column becomes one series (one colour in the legend). Use it for long data with one row per X value and series.';
$string['serieslabel'] = 'Legend label';
$string['seriesn'] = 'Series {$a}';
$string['seriesrender'] = 'Draw as';
$string['settingssaved'] = 'Display settings saved.';
$string['showlegend'] = 'Show legend';
$string['showmigrate'] = 'Show legacy chart migration';
$string['showmigrate_desc'] = 'Shows "Migrate legacy charts" on the management page. Turn it off once every chart made inside Configurable Reports has been migrated.';
$string['showreports'] = 'Show reports';
$string['showtable'] = 'Show the table of rows';
$string['sitemanage'] = 'Configurable Reports Extension: site charts and dashboards';
$string['skippedcomponents'] = '{$a} report(s) were not copied: they use components that are not available on this site, and copying them without those components could change who can see them.';
$string['skippedsql'] = '{$a} report(s) were not copied: their SQL is not read-only.';
$string['skippedsqlcapability'] = '{$a} SQL report(s) were not copied: you may not write SQL reports in this course.';
$string['smooth'] = 'Smooth lines';
$string['sourcecourse'] = 'Copy from';
$string['sourcecourse_help'] = 'Courses with reports you can manage. Type part of a course, short or category name to narrow the list. The same course in other years (same name once the year is taken out, such as "A 2026" for "A 2027") comes first, then courses of the same category.';
$string['sourcecourse_search'] = 'Search by course or category name';
$string['taskcleanuporphans'] = 'Remove charts and dashboards of deleted reports and courses';
$string['tilecol'] = 'Split into tiles by';
$string['tilecol_help'] = 'Optional. Draws one small chart for each value of this column, side by side. Leave it as (none) for a single chart.';
$string['tilecolumns'] = 'Tiles per row';
$string['tilecolumns_auto'] = 'Automatic';
$string['tileempty'] = '(empty)';
$string['tileheight'] = 'Height of each tile (px)';
$string['tiles'] = 'Tiles';
$string['tilesamescale'] = 'Same scale';
$string['tilesamescale_desc'] = 'Use one value range on all tiles, so they can be compared';
$string['tilestruncated'] = 'Only the first {$a->shown} of {$a->total} tiles are shown.';
$string['truncated'] = 'Only the first {$a} rows are used.';
$string['type'] = 'Type';
$string['unavailableitem'] = '#{$a} (not available to you)';
$string['unknowncharttype'] = 'Unknown chart type: {$a}';
$string['valuecol'] = 'Value column';
$string['viewallcharts'] = 'View all charts';
$string['viewallrows'] = 'View all rows ({$a})';
$string['viewchart'] = 'View this chart';
$string['viewdashboard'] = 'View dashboard';
$string['viewincr'] = 'View in Configurable Reports';
$string['xcol'] = 'X column';
$string['ycol'] = 'Y column';
