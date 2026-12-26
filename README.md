# Kanboard Schedule Exchange

Kanboard plugin for **native subtask planning**, **task/subtask planning dependencies** and **Microsoft Project XML (MSPDI) export**, so a Kanboard project can be opened in ProjectLibre, Open Planner Studio and other MSPDI-capable planners.

[Português (Brasil)](README-PTBR.md) · [Changelog](CHANGELOG.md) · [Security policy](SECURITY.md) · [Contributing](CONTRIBUTING.md)

## What it does

- **Subtask planning:** planned start and end (date and time), working-day minutes and working days for native subtasks, without replacing Kanboard's own time tracking.
- **Planning dependencies:** predecessor links between **card → card**, **card → subtask**, **subtask → card** and **subtask → subtask**, with **FS, SS, FF and SF** relations and positive, negative or zero lag in days. Ownership, duplicates and circular chains are rejected when a dependency is saved.
- **Actual completion:** the real completion date and time of a subtask is recorded when it is completed in Kanboard (and kept with a history if it is reopened or corrected).
- **MSPDI export:** *Export project schedule (.xml)* in the project menu downloads the authorized project, including cards, parent/child links, native subtasks, dependencies and actual completion.

Kanboard stays the source of truth. The plugin **never recalculates dates, moves activities or levels resources**, and the export is read-only. Scheduling and critical-path calculation are done by the planning application that opens the file.

## Requirements

| | Supported |
|---|---|
| Kanboard | 1.2.50 or later (automated tests: 1.2.50, 1.2.57 and 1.2.60) |
| PHP | 8.1 to 8.5 |
| Database | SQLite, PostgreSQL, MySQL and MariaDB (full-flow tests on every one) |

Versions **0.1.2 and earlier are not compatible with Kanboard 1.2.58 or later** (fatal error on load). Use 0.1.3 or later.

## Installation

**From the Kanboard Plugin Directory:** *Settings → Plugins → Plugin Directory*, then install *Kanboard Schedule Exchange* (requires `PLUGIN_INSTALLER = true` in the Kanboard configuration).

**Manually:**

1. Back up the plugin directory and the Kanboard database.
2. Download `ScheduleExchange-<version>.zip` from the [releases page](https://github.com/cesarmarcelo-ork/kanboard-plugin-schedule-exchange/releases) and check it against `SHA256SUMS` from the same release.
3. Extract it so the folder is exactly `plugins/ScheduleExchange` (capital S and E), then make sure the web server user can read it.
4. Open Kanboard. The database tables are created on the first request; no manual SQL is needed.
5. Confirm the version in *Settings → Plugins* and export a test project.

This plugin replaces the former *Schedule Export*. Do not run both at the same time.

## Upgrading

Back up the plugin folder, replace `plugins/ScheduleExchange` with the new release and reload Kanboard. Releases keep the database schema backward compatible; rolling back means restoring the previous plugin folder (see the changelog for any release that changes the schema).

## Uninstalling

1. Remove `plugins/ScheduleExchange`.
2. Optionally drop the plugin data (this deletes all plans, dependencies and completion history; take a backup first):

```sql
DROP TABLE schedule_exchange_dependencies;
DROP TABLE schedule_export_completion_history;
DROP TABLE schedule_export_subtask_completions;
DROP TABLE schedule_export_subtask_plans;
DELETE FROM plugin_schema_versions WHERE plugin = 'scheduleexchange';
```

## Permissions

| Action | Minimum project role |
|---|---|
| View plans, completion and dependencies; export the schedule | Project Viewer |
| Create, edit or remove subtask plans and planning dependencies; correct a completion date | Project Member |
| Edit the dates of a card from the planning panel | Project Member (and allowed to update that card) |

Every write checks the CSRF token and that the card, subtask and project belong together. The plugin does not contact external services and stores no credentials.

## Using it

1. Create cards and native subtasks; set the card dates and, where needed, the planned period of each subtask.
2. Open a card and use **Planning dependencies**: choose a predecessor from the project, the successor (the open card or one of its subtasks), the relation and the lag.
3. Choose **Export project schedule (.xml)** in the project menu and open the file in a planner.

When a card owns children or subtasks it is exported as an MSPDI summary task. Dependencies on that card are attached to an auxiliary **card period** row (the card's own original dates), so a summary card needs a planned start date to be a dependency endpoint. If it has none, the export is refused with a message that says what to fix. The simplified `?subtasks=legacy` export cannot represent subtask dependencies and must not be used for such projects.

## Compatibility with other planners

The XML uses a 24x7 calendar and keeps the original Kanboard timestamps. ProjectLibre was verified by hand for all four relation types, lags and the four endpoint combinations (see [docs/ACCEPTANCE-SCHEDULE-EXCHANGE.md](docs/ACCEPTANCE-SCHEDULE-EXCHANGE.md)). Planners differ in how they display durations, calendars and recalculated dates; that is the planner's behaviour, not a change made by Kanboard. Other planners and Microsoft Project are expected to read the file but have not been verified here.

## Troubleshooting

| Symptom | Cause and fix |
|---|---|
| Fatal error after upgrading Kanboard to 1.2.58+ | Plugin 0.1.2 or earlier. Install 0.1.3 or later. |
| Export page says the dates are inconsistent | A card or subtask ends before it starts. The page lists each one by ID and title; fix them in Kanboard. |
| Export page says a card needs a planned start date | A card that has children is used in a dependency but has no start date. Set its start date or remove the dependency. |
| Plugin does not appear | The folder must be named exactly `ScheduleExchange` and be readable by the web server. |

## Other plugins

The plugin extends Kanboard's `subtaskModel`, `subtaskStatusModel` and `subtaskTaskConversionModel` services. Another plugin that replaces the same services needs a compatibility test.

## Development and tests

```bash
php tests/test_dependency_endpoints.php
php tests/test_dependency_export_mspdi.php
php tests/test_export_problems.php
python3 tests/verify_plugin_rename.py
# full flow on a real database, from a Kanboard checkout:
php tests/test_database_integration.php /path/to/kanboard
```

GitHub Actions runs the whole suite on PHP 8.1–8.5, on Kanboard 1.2.50, 1.2.57 and 1.2.60, and the full flow on SQLite, PostgreSQL 16, MySQL 8.4 and MariaDB 11.

License: MIT. Maintained by OrkFlowTech.
