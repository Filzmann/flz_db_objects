# Automatisierte Prüffälle – flz_db_objects

Generiert aus `tests/acceptance/cases.php` (alleinige Quelle der Wahrheit).
Nicht manuell editieren; regenerieren mit `php scripts/acceptance/generate-docs.php`
aus dem Workspace `tagore-plugins`.

Automatisierte Ausführung in der lokalen DDEV-Instanz `tagore-local`:

```bash
cd ../tagore-local && bash ../tagore-plugins/scripts/check-acceptance --only flz_db_objects
```

Alle Fälle verwenden ausschließlich synthetische Daten und räumen ihre
Artefakte nach dem Lauf wieder auf.


## Schema

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| DBO-01 | Tabelle der Test-Entity zweimal anlegen. | Beide Aufrufe laufen fehlerfrei; die Tabelle existiert genau einmal. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## CRUD

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| DBO-02 | Entity speichern, laden, zählen, aktualisieren, löschen. | Jeder Schritt liefert den erwarteten Zustand; nach delete ist die Entity weg. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## Transaktion

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| DBO-03 | Transaktion mit absichtlicher Exception ausführen; prüfen, dass nichts gespeichert wurde. | Die Exception wird als FlzlibDbObjectsException durchgereicht; die Entity existiert nicht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## CSV-Staging

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| DBO-04 | Zeilen stagen, prüfen, konsumieren, erneut prüfen; verworfene Staging-Daten sind weg. | store legt an, exists meldet true, consume liefert die Zeilen und räumt auf, discard entfernt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## Präfix-Migration

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| DBO-05 | Migration mit synthetischem Mapping aufrufen; fremde Präfixe bleiben unberührt. | Nur Namen mit eigenem Präfix werden umbenannt; wp_/fremde Optionen bleiben. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## Key-Value-Settings

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| DBO-06 | Wert über Test-Setting anlegen, lesen, überschreiben. | Lesen liefert gespeicherten bzw. Default-Wert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
