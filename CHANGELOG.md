# Changelog

Alle wesentlichen Änderungen an `flz_db_objects` werden in dieser Datei
dokumentiert. Ein Datum wird erst bei einer tatsächlichen Veröffentlichung
ergänzt.

## Unreleased

## 2.1.0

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
