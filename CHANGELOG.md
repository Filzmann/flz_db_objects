# Changelog

Alle wesentlichen Änderungen an `flz_db_objects` werden in dieser Datei
dokumentiert. Ein Datum wird erst bei einer tatsächlichen Veröffentlichung
ergänzt.

## Unreleased

- Präfix-Rename (wordpress.org-Regel, Präfix >= 4 Zeichen): Klassen `FlzPerson`/`FlzZeitraum`/`FlzCsvImportStage` heißen jetzt `FlzlibPerson`/`FlzlibZeitraum`/`FlzlibCsvImportStage` (Dateien entsprechend umbenannt).
- Dual-Use/Vendoring: Konstanten `defined()`-guarded, Class-Requires
  `class_exists`-guarded, Funktionsdeklarationen in einem `function_exists`-Block,
  Plugin-Hooks nur ohne `FLZLIB_DB_OBJECTS_EMBEDDED`. Dadurch als vendored Kopie in
  Fachplugins ladbar, ohne mit einer Standalone-Kopie zu kollidieren. Tests:
  `tests/embedded-contract-smoke.php`, `tests/standalone-hooks-smoke.php`,
  `tests/double-include-smoke.php`. Sync in Fachplugins via Workspace-Skript
  `scripts/sync-vendored-libs`.

## 2.1.2 (2026-12-09)

- - PCP-Härtung für den wordpress.org-Scan: Tabellennamen an allen Zuweisungen zusätzlich per `esc_sql()` markiert und `WordPress.DB.DirectDatabaseQuery`-Hinweise in der zentralen DB-Schicht per dokumentiertem `phpcs:ignore` unterdrückt (alle Queries laufen über `prepare()`/validierte Identifier).

## 2.1.1

- Kurzlebige, benutzergebundene Staging-API für bereits geprüfte CSV-Importe
  ergänzt; ein Prüfstand wird bei der Bestätigung genau einmal konsumiert.

- Reproduzierbare PR-/Main-CI für PHP 8.1 und 8.5 ergänzt.
- Branchgleiche Verbraucherprüfungen für die drei Fachplugins ergänzt.
- Formale Lizenz- und Abnahmenachweise in den Delivery-Vertrag aufgenommen.
- PHP-No-Regression-Ratsche nach zusätzlicher Wertobjekt-Abdeckung bei 58,18 Prozent remote enforced.
- Reproduzierbaren Ein-Wurzel-ZIP-Bau mit Manifest, SHA-256 und CI-Prüfung
  ergänzt.

## 2.0.0

- Dauerhaft öffentliche CSV-Dateien durch Speicher- und Direktdownload-APIs
  ersetzt; der alte Dateipfad schlägt erklärend fehl.
- Validierten CSV-Uploadvertrag mit Größen-, Zeilen- und Spaltenlimits ergänzt.
- Datenbank-, Transaktions- und Fehlerverträge gehärtet und getestet.

## 2.1.1 (2026-12-09)

- `FlzlibDbObjectsException::log_error()` protokolliert via `wp_trigger_error()`
  (WP 6.4+) statt direktem PHP-`error_log` (Plugin-Check DevelopmentFunctions).
