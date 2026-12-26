# Contributing

Thanks for helping improve Kanboard Schedule Exchange. Issues and pull requests are welcome in English or Portuguese.

## Before you start

- Open an issue for anything larger than a small fix, so the approach can be agreed first.
- Keep the design boundary: Kanboard is the source of truth, the export is read-only, and the plugin does not reschedule activities.

## Running the tests

PHP 8.1 or later is enough for the unit-style tests:

```bash
for t in tests/test_*.php; do case "$t" in *kanboard_*|*database_integration*|*matrix*) continue;; esac; php "$t" || exit 1; done
python3 tests/verify_plugin_rename.py
python3 tests/verify_v040_ui_wiring.py
python3 tests/verify_i18n_v050.py
```

The integration tests need a Kanboard checkout with its dependencies installed (`composer install --no-dev`):

```bash
php tests/test_kanboard_date_columns.php /path/to/kanboard
php tests/test_kanboard_completion.php /path/to/kanboard
php tests/test_database_integration.php /path/to/kanboard   # uses the database configured in Kanboard
```

`tests/test_database_integration.php` must pass on SQLite, PostgreSQL, MySQL and MariaDB; the CI runs all four. Anything that writes SQL must work on every one of them (for example, never bind `? IS NULL`).

## Pull requests

- One topic per pull request, with a test that fails without the change.
- New user-facing text uses an English source string and a pt_BR translation in `Locale/pt_BR/translations.php`.
- Add a line to the "Não publicado" section of `CHANGELOG.md`.
- Do not include real project data, credentials or backups.

## Releases

The version lives in `Plugin.php` (`getPluginVersion()`) and must match the release tag. The *Release package* workflow builds the ZIP and `SHA256SUMS` and attaches them to the published release.
