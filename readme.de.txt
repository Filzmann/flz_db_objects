=== FLZ DB Objects ===
Contributors: filzmann
Tags: database, models, crud, developer-tools, infrastructure
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 2.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Transaktionssichere CRUD-Modelle mit gebundenem SQL und CSV-Import-Staging für WordPress-Plugins. Infrastruktur-Komponente für FLZ-Plugins.

== Beschreibung ==

FLZ DB Objects kapselt den Datenbankzugriff hinter einem kleinen, stabilen Vertrag:

* Basisklasse `FlzDbObject` mit CRUD, `prepareDataForSaving()`, streng gebundenen SQL-Werten
* Transaktions-Helfer `FlzDbTransaction` für mehrstufige Schreibvorgänge
* Zentrale Fehlerklasse `FlzDbObjectsException` mit datensparsamem Logging
* CSV-Import-Staging (`FlzCsvImportStage`) mit SHA-256-Verifizierung
* Personen-Basisklasse `FlzPerson` (Name, Vorname, Anrede, E-Mail)

Es werden keine externen Dienste kontaktiert. Alle Eingaben werden validiert und über `$wpdb->prepare()` gebunden; Tabellennamen sind statisch. Dateizugriffe laufen über die WordPress-Filesystem-API.

== Installation ==

1. Plugin installieren und aktivieren.
2. In eigenen Plugins `Requires Plugins: flz-db-objects` deklarieren und die Klassen laden.

== Changelog ==

= 2.1.2 =
* PCP-Härtung für den wordpress.org-Scan: Identifier zusätzlich über `esc_sql()` markiert, DirectDatabaseQuery-Hinweise in der zentralen DB-Schicht mit dokumentiertem `phpcs:ignore` unterdrückt.

= 2.1.1 =
* `FlzDbObjectsException::log_error()` verwendet `wp_trigger_error()` (WP 6.4+) statt direkter PHP-Fehlerprotokollierung.

= 2.1.0 =
* Stabile Vertragsbasis für FLZ-Plugins (CRUD, Transaktionen, CSV-Staging, Fehler-Logging, Filesystem-API)
