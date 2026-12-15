# block_cr_extension

Charts for [Configurable Reports](https://github.com/jleyva/moodle-block_configurablereports) SQL reports, drawn **outside** Configurable Reports. No file of `block_configurable_reports` is modified.

Status: alpha. Radar chart only.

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
- `classes/local/chart/radar.php` — builds the Chart.js config from column aliases.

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
- No data table or download yet.

## License

GNU GPL v3 or later.
