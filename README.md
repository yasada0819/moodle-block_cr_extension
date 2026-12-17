# block_cr_extension

**Configurable Reports Extension** (設定可能レポート 機能拡張): charts, dashboards and report copying for [Configurable Reports](https://github.com/jleyva/moodle-block_configurablereports) SQL reports, drawn **outside** Configurable Reports. No file of `block_configurable_reports` is modified.

Status: alpha. Chart types: bar, line, bar and line, pivot, pie / doughnut, scatter / bubble, radar. Any chart can be split into tiles (one small chart per value of a column).

## Pages

| Page | What it does |
|---|---|
| Block | Three modes (block settings): a list of the dashboards and the reports with charts of this course; one dashboard, embedded; or one chart. In one-chart mode the block only checks permissions while the page is drawn and shows an empty frame; `chartblock.js` then loads the chart from `chart_ajax.php` (checked again there; several chart blocks load one after another), so the report's SQL never holds up the page. Viewers who may not see the content get an empty (hidden) block. People who manage reports get a link to the management page in every mode (on the Dashboard /my, the site-level page). |
| `manage.php?courseid=` (site: `courseid=1`, also under Site administration > Reports) | Reports you may manage (as in Configurable Reports) and their charts: view, show / hide (eye icon), edit, delete each chart; add a chart, view all charts, display settings. Dashboards of the course, with the same icons (only for `managereports`: dashboards belong to the course, not to a report owner, so `manageownreports` alone is not enough). A hidden chart is seen only by people who manage its report; a hidden dashboard only by people with `managereports`. |
| `edit.php?reportid=` | Choose a chart type, then set it up with the report's columns as pull-downs. |
| `copy.php?courseid=` | Copy reports (and their charts) from another course into this course. The destination is always this course; you choose the source course, then the reports. Needs `managereports` here. |
| `migrate.php?courseid=` | Migrate legacy charts: plots stored inside this course's SQL reports (the old Extension's ten plot types and Configurable Reports' pChart bar / line / pie) are copied as CRE charts. The originals stay in Configurable Reports; migrated plots are recognised and not copied twice. |
| `dashboard.php?id=` | A dashboard: rows of cells, each one chart, the first rows of a report, or text (Markdown or HTML, cleaned by `format_text()`). Filled by `dashboard.js` one report at a time (cells of the same report share one SQL run); cells whose report the viewer may not see are left out. No persistent cache. |
| `dashboard_edit.php?courseid=` | Add / edit / delete a dashboard, with an inline layout editor (`dashboardbuilder.js`). Needs `managereports` here. |
| `report_settings.php?reportid=` | Display settings per report (for now: whether to show the table). |
| `view.php?id=[&chartid=]` | All charts, or one chart when `chartid` is given (each chart has its own URL); tabs switch between them. Each chart can be saved as PNG / JPEG in the browser. Rows are paged, and shown only if the display settings say so. No data download: Configurable Reports already offers it. Takes the place of viewreport.php; viewreport.php keeps working. |

Chart definitions are stored per report in `block_cr_extension_chart`, so the block, the view page and later the dashboard share them. Display settings are in `block_cr_extension_report`, dashboards in `block_cr_extension_dash` (taken over from block_cr_dashboard).

## How it works

```
block settings ──▶ data_provider ──▶ chart builder ──▶ Chart.js (core/chartjs)
                   1. resolve scope (same rules as viewreport.php)
                   2. report_base::check_permissions()
                   3. report_sql::prepare_sql()   (5.2: string / 5.3.3: [sql, params])
                   4. read-only guard, execute_query(), raw rows
```

- `classes/local/data_provider.php` — the single entry point for reading report results. Charts, downloads, the dashboard and AI consultation are meant to share it, so the permission check lives in one place.
- `classes/local/aggregator.php` — `aggregate()` / `percentile()` shared by every chart type (previously copied into each plot plugin of `block_configurablereports_extension`).
- `classes/local/chart/base.php` — what every chart type shares: form wiring, legend and height, stored settings ↔ form.
- `classes/local/chart/series_chart.php` — label column + any number of series with aggregation (bar, line, combo, radar), added with an "Add series" button. A type can add one pull-down per series (line: axis; combo: bar or line).
- `classes/local/chart/{bar,line,combo,pivot,pie,scatter,radar}.php` — the type-specific fields and the Chart.js config.
- `classes/local/chart/tiler.php` — tiles for every chart type: splits the rows by a column and, with "same scale", gives all tiles one value range (suggestedMin / suggestedMax, stacked totals counted). A tiled chart is saved as one image of the whole grid.
- `classes/local/sql_columns.php` — column names from the SELECT clause, used when a report returns no rows so the pull-downs are never empty.
- `classes/local/access.php` — chart management follows Configurable Reports' `managereports` / `manageownreports` (per report, with the owner check); dashboard management needs `managereports`; no capability of its own.

## Relationship to the other plugins

| Plugin | Role |
|---|---|
| `block_configurable_reports` | Report definitions and SQL execution (upstream) |
| `block_configurablereports_extension` | Template and permissions components, which must run inside Configurable Reports |
| `block_cr_extension` (this) | Charts, outside Configurable Reports |
| `block_cr_dashboard` | Layout of several reports |

## Requirements

- Moodle 4.5 or later
- `block_configurable_reports` (5.2 or 5.3.3 API)

## Known limits

- `%%FILTER_*%%` placeholders get no value: the block has no filter UI yet.
- `%%COURSEID%%` is the course of the page showing the block (the site on the Dashboard).

## Logging

Changes made through this plugin are logged as events: `chart_created` / `chart_updated` / `chart_deleted` (in the context of the report's course; showing or hiding is an update), `dashboard_created` / `dashboard_updated` / `dashboard_deleted` (in the dashboard's course), and `report_copied` (in the destination course; one event per report, the charts copied with it are not logged one by one). A chart migrated from a legacy plot records the plot's element id.

## Tests

PHPUnit tests are in `tests/`. Some run against the installed Configurable Reports, so run them with the version you deploy (they pass with both the 5.2-based fork and 5.3.3):

```
vendor/bin/phpunit --testsuite block_cr_extension_testsuite
```

## Building the JavaScript

`amd/build/*.min.js` and their `.map` files are the output of Moodle's grunt. After changing `amd/src/`, rebuild from a Moodle checkout with the plugin under `blocks/cr_extension` (`public/blocks/cr_extension` from Moodle 5.1):

```
cd public/blocks/cr_extension
npx grunt amd
```

and commit `amd/src` and `amd/build` together.

## License

GNU GPL v3 or later.
