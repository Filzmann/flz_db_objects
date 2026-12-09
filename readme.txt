=== FLZ DB Objects ===
Contributors: filzmann
Tags: database, models, crud, developer-tools, infrastructure
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 2.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Transaction-safe CRUD models with bound SQL and CSV import staging for WordPress plugins. Infrastructure component for FLZ plugins.

== Description ==

FLZ DB Objects encapsulates database access behind a small, stable contract:

* Base class `FlzDbObject` with CRUD, `prepareDataForSaving()`, strictly bound SQL values
* Transaction helper `FlzDbTransaction` for multi-step writes
* Central error class `FlzDbObjectsException` with data-minimal logging
* CSV import staging (`FlzCsvImportStage`) with SHA-256 verification
* Person base class `FlzPerson` (name, first name, salutation, email)

No external services are contacted. All input is validated and bound via `$wpdb->prepare()`; table names are static. File access uses the WordPress Filesystem API.

== Installation ==

1. Install and activate the plugin.
2. In your own plugins, declare `Requires Plugins: flz-db-objects` and load the classes.

== Changelog ==

= 2.1.2 =
* * PCP hardening for the wordpress.org scan: identifiers additionally marked via `esc_sql()`, DirectDatabaseQuery hints in the central DB layer suppressed with documented `phpcs:ignore`.

= 2.1.1 =
* `FlzDbObjectsException::log_error()` uses `wp_trigger_error()` (WP 6.4+) instead of direct PHP error logging.

= 2.1.0 =
* Stable contract base for FLZ plugins (CRUD, transactions, CSV staging, error logging, Filesystem API)
