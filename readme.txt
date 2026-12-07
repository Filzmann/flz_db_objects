=== FLZ WPDB Objects ===
Contributors: filzmann
Tags: database, models, crud, developer-tools, infrastructure
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Database access as simple, transaction-safe CRUD models with bound SQL and CSV import staging. Infrastructure component for FLZ plugins — not intended for end users alone.

== Description ==

FLZ WPDB Objects encapsulates database access behind a small, stable contract:

* Base class `FlzWpdbObject` with CRUD, `prepareDataForSaving()`, strictly bound SQL values
* Transaction helper `FlzWpdbTransaction` for multi-step writes
* Central error class `FlzWpdbObjectsException` with data-minimal logging
* CSV import staging (`FlzCsvImportStage`) with SHA-256 verification
* Person base class `FlzPerson` (name, first name, salutation, email)

No external services are contacted. All input is validated and bound via `$wpdb->prepare()`; table names are static. File access uses the WordPress Filesystem API.

== Installation ==

1. Install and activate the plugin.
2. In your own plugins, declare `Requires Plugins: flz_wpdb_objects` and load the classes.

== Changelog ==

= 2.1.0 =
* Stable contract base for FLZ plugins (CRUD, transactions, CSV staging, error logging, Filesystem API)
