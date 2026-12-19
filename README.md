# opkatalog.de – Elektronische Weiterbildungsübersicht

Webapplikation zur strukturierten Erfassung und Übersicht des Weiterbildungsstandes (Rotationen, Fortbildungen und Operationskatalog) für Ärzte in Weiterbildung, Ober- und Chefärzte in chirurgischen Fachgebieten (Orthopädie/Unfallchirurgie sowie Visceralchirurgie).

## Technische Voraussetzungen

- **PHP:** 8.0 oder neuer (inkl. `mysqli`-Erweiterung)
- **Datenbank:** MySQL 8.0+ oder MariaDB 10.5+ (Zeichensatz `utf8mb4`)
- **Webserver:** Apache 2.4+ mit aktiviertem `mod_rewrite` (alternativ Nginx mit entsprechender Konfiguration)
- **Frontend:** Lokal eingebundenes Bootstrap 5.3.3 und Vanilla JavaScript (keine CDN-Abhängigkeiten, kein jQuery)

## Installation & Konfiguration

1. Repository auf den Webserver kopieren (`httpdocs/` als DocumentRoot einrichten).
2. Konfigurationsvorlage kopieren:
   ```bash
   cp httpdocs/includes/db_config.example.php httpdocs/includes/db_config.php
   ```
3. In `httpdocs/includes/db_config.php` die eigenen Datenbank-Zugangsdaten und ggf. Demo-Zugangsdaten eintragen (alternativ über die Umgebungsvariablen `OPKATALOG_DB_HOST`, `OPKATALOG_DB_PORT`, `OPKATALOG_DB_USER`, `OPKATALOG_DB_PASS`, `OPKATALOG_DB_NAME`, `OPKATALOG_DEMO_BOSS_USER`, `OPKATALOG_DEMO_BOSS_PASS`, `OPKATALOG_DEMO_USER_USER`, `OPKATALOG_DEMO_USER_PASS` setzen).
4. `httpdocs/includes/db_config.php` ist in `.gitignore` hinterlegt und wird nicht auf GitHub veröffentlicht.

## Rollen & Funktionen

- **Arzt in Weiterbildung (`user`):** Einsicht in die eigene Übersicht sowie Bearbeitung eigener Stammdaten, Rotationen, Fortbildungen und OP-Zahlen.
- **Weiterbilder / Chef- bzw. Oberarzt (`boss`):** Übersicht über alle Ärzte in Weiterbildung der Abteilung inkl. OP-Detailansicht und Einzelübersicht.
- **Administrator (`admin`):** Vollzugriff inkl. Verwaltung von Weiterbildern, Ärzten in Weiterbildung, Rotationen, Fortbildungen und OP-Regionen.
- **Demo-Modus:** Über die Startseite (`?cont=login`) können Demo-Zugänge für Chefarzt/Oberarzt und Arzt in Weiterbildung serverseitig getestet werden, ohne Zugangsdaten im HTML-Quelltext preiszugeben.

## Sicherheitshinweise

- Alle geschützten internen Verzeichnisse (`includes/`, `templates/`, `content/`) und Konfigurationsdateien werden über `httpdocs/.htaccess` vor direktem HTTP-Zugriff geschützt.
- Formulare und Löschaktionen sind über CSRF-Tokens und `POST`-Requests abgesichert.
- Datenbankabfragen und Tabellensortierungen nutzen Prepared Statements bzw. strikte Spalten-Whitelists.
