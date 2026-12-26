# Configurable Reports Extension (block_cr_extension)

[日本語](README.ja.md)

Charts, dashboards and report copying for [Configurable Reports](https://github.com/jleyva/moodle-block_configurablereports) SQL reports. Everything is drawn **outside** Configurable Reports: no file of `block_configurable_reports` is modified.

Status: alpha.

## Features

- **Charts** for any SQL report: bar, line, bar and line, pivot, pie / doughnut, scatter / bubble, radar. Columns are chosen from pull-downs; series can be aggregated (count, sum, average, min, quartiles, median, max). Any chart can be split into tiles (one small chart per value of a column), with a shared scale.
- **View page** for a report's charts, with one URL per chart, an optional data table (off unless switched on in the report's display settings), and PNG / JPEG download made in the browser.
- **Dashboards**: rows of cells, each one chart, the first rows of a report, or text (Markdown or HTML).
- **Block** with three modes: a list of the course's dashboards and charts, one dashboard, or one chart.
- **Copy reports** (with their charts) from another course.
- **Migrate legacy charts**: plots stored inside Configurable Reports (the old Extension's plot types and Configurable Reports' pChart bar / line / pie) become charts of this plugin. The originals are kept.

Report data is always read through Configurable Reports' own permission check, for every chart, cell and block.

## History

Charts for Configurable Reports have been developed here since May 2026, first as [Configurable Reports Extension (legacy)](https://github.com/yasada0819/moodle-block_configurablereports_extension): Chart.js plots, a template builder and permission elements that run inside Configurable Reports, with small changes to Configurable Reports itself ([fork, `extension_based` branch](https://github.com/yasada0819/moodle-block_configurablereports/tree/extension_based)).

In December 2026, following the approach of [block_cr_charts](https://pukunui.com.my/turning-sql-reports-into-charts-configurable-reports-chart-for-moodle/) (Pukunui), the charts were rebuilt in this plugin to read reports from outside Configurable Reports, so that no change to Configurable Reports is needed. Charts made with the legacy Extension can be moved here with "Migrate legacy charts".

## Requirements

- Moodle 4.5 or later
- `block_configurable_reports` (5.2, 5.3.3 or 5.3.4)

## Installation

1. Put this repository in `blocks/cr_extension` of your Moodle (`public/blocks/cr_extension` from Moodle 5.1). The folder name must be `cr_extension`.
   ```
   git clone https://github.com/yasada0819/moodle-block_cr_extension.git blocks/cr_extension
   ```
2. Visit Site administration > Notifications to install.
3. Purge caches after each upgrade, so that browsers load the new JavaScript.

## Getting started

1. In a course with Configurable Reports SQL reports, add the block "Configurable Reports Extension".
2. Follow "Manage charts and dashboards" at the bottom of the block. The management page lists the SQL reports you may manage, with their charts and who can view them (set in Configurable Reports).
3. "Add chart" on a report: choose a chart type, then its columns.
4. Optionally, "Add dashboard" to lay out several charts, report tables and text.
5. In the block settings, choose what the block shows: the list, one dashboard or one chart.

Site-level reports are managed from Site administration > Reports, or from the block on the Dashboard (/my).

## Permissions

There is no capability of its own; Configurable Reports' capabilities are used.

| Action | Needs |
|---|---|
| See a chart or a dashboard cell | Configurable Reports' permission check of the report, for each viewer |
| Add, edit, show / hide, delete charts of a report | `managereports`, or `manageownreports` for your own reports |
| Manage dashboards | `managereports` (dashboards belong to the course, not to a report owner) |
| Copy reports into a course | `managereports` in the destination, and manage rights on the source report |

This plugin only runs a report whose SQL is a single `SELECT` / `WITH` statement, even on a site where Configurable Reports itself may run statements such as `INSERT` or `CREATE` (its "SQL security" setting, `block_configurable_reports | sqlsecurity`, is off and `$CFG->block_configurable_reports_enable_sql_execution` is on in `config.php`). Such reports get no chart, and they cannot be copied to another course. This check looks at the SQL text, so it cannot see changes made by calling database functions: it is a second line of defence. The first is Configurable Reports' own SQL checks and who may write report SQL.

Hidden charts are seen only by people who may manage their report; hidden dashboards only by people with `managereports`. The block's list leaves out hidden dashboards, reports hidden in Configurable Reports and reports whose charts are all hidden, for managers too; they are on the management page. In a dashboard, cells the viewer may not see are left empty, so the other cells keep their columns.

## Settings

- Site administration > Plugins > Blocks > Configurable Reports Extension: "Show legacy chart migration" can be switched off once every legacy chart is migrated.

## Known limits

- Filters (`%%FILTER_*%%`) work on the view page only, and need Configurable Reports 5.3.3 or later. Blocks and dashboards show unfiltered data. The values are kept in the page URL.
- `%%COURSEID%%` is the course of the page that shows the chart. On the Dashboard (/my) and site-level pages, that is the site, so course reports copied there return no rows.
- No caching: each view runs the report's SQL. Dashboards and one-chart blocks load after the page, one report at a time, so heavy SQL does not hold up the page.

## Logging

Changes are logged as events: `chart_created` / `chart_updated` / `chart_deleted` (in the context of the report's course; showing or hiding is an update), `dashboard_created` / `dashboard_updated` / `dashboard_deleted` (in the dashboard's course), and `report_copied` (in the destination course; one event per report). A chart migrated from a legacy plot records the plot's element id.

## Privacy

The only personal data stored is the user who last changed a chart or a dashboard (`usermodified`). On a deletion request it is set to 0; the charts and dashboards themselves are kept. Report results are never stored.

## For developers

### How it works

```
page / block ──▶ data_provider ──▶ chart builder ──▶ Chart.js (core/chartjs)
                 1. resolve scope (same rules as viewreport.php)
                 2. report_base::check_permissions()
                 3. report_sql::prepare_sql()   (5.2: string / 5.3.3: [sql, params])
                 4. read-only guard, execute_query(), raw rows
```

- `classes/local/data_provider.php` — the single entry point for reading report results, so the permission check lives in one place.
- `classes/local/chart/` — one class per chart type on a shared base (`base.php`, `series_chart.php`); `tiler.php` splits any chart into tiles.
- `classes/local/aggregator.php` — aggregation shared by every chart type.
- `classes/local/sql_columns.php` — column names from the SELECT clause, used when a report returns no rows so the pull-downs are never empty.
- `classes/local/access.php` — who may manage what.
- Tables: `block_cr_extension_chart` (chart definitions per report), `block_cr_extension_report` (display settings per report), `block_cr_extension_dash` (dashboards).

### Tests

PHPUnit tests are in `tests/`. Some run against the installed Configurable Reports, so run them with the version you deploy (they pass with 5.2, 5.3.3 and 5.3.4):

```
vendor/bin/phpunit --testsuite block_cr_extension_testsuite
```

### Building the JavaScript

`amd/build/*.min.js` and their `.map` files are the output of Moodle's grunt. After changing `amd/src/`, rebuild from a Moodle checkout with the plugin in place:

```
cd public/blocks/cr_extension
npx grunt amd
```

and commit `amd/src` and `amd/build` together.

## License

GNU GPL v3 or later.
