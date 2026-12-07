=== FLZ WPDB Objects ===
Contributors: filzmann
Tags: database, models, crud, developer-tools, infrastructure
Requires at least: 6.5
Tested up to: 6.8
Requires PHP: 8.1
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Stellt WordPress-Datenbankfunktionen als einfache, transaktionssichere CRUD-Modelle
mit kontrollierten Custom-Queries und CSV-Import-Staging zur Verfügung. Infrastruktur-
Komponente für FLZ-Fachplugins — nicht für den Endanwender allein gedacht.

== Description ==

FLZ WPDB Objects kapselt den Datenbankzugriff hinter ein kleines, stabiles Vertragsmodell:

* Basisklasse `FlzWpdbObject` mit CRUD, `prepareDataForSaving()`, strikt gebundenen SQL-Werten
* Transaktions-Helfer `FlzWpdbTransaction` für fachliche Mehrfach-Schreibvorgänge
* Zentrale Fehlerklasse `FlzWpdbObjectsException` mit datensparsamem Logging
* CSV-Import-Staging (`FlzCsvImportStage`) mit SHA-256-Nachweis
* Personen-Basisklasse `FlzPerson` (Name, Vorname, Anrede, E-Mail)

Es werden keine externen Dienste kontaktiert. Alle Eingaben werden validiert und über
`$wpdb->prepare()` gebunden; Tabellennamen sind statisch.

== Installation ==

1. Plugin installieren und aktivieren.
2. In eigenen Plugins per `Requires Plugins: flz_wpdb_objects` abhängen und die Klassen
   über den eigenen Autoloader/Require einbinden.

== Changelog ==

= 2.1.0 =
* Stabile Vertragsbasis für FLZ-Fachplugins (CRUD, Transaktionen, CSV-Staging, Fehler-Logging)
