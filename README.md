# opkatalog.de – Elektronische Weiterbildungsübersicht

![PHP 8+](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL 8 / MariaDB](https://img.shields.io/badge/MySQL-8.0%2B%20%7C%20MariaDB%2010.5%2B-4479A1?logo=mysql&logoColor=white)
![Bootstrap 5.3.3](https://img.shields.io/badge/Bootstrap-5.3.3%20(lokal)-7952B3?logo=bootstrap&logoColor=white)
![DSGVO-konform](https://img.shields.io/badge/DSGVO-konform%20(kein%20CDN)-198754)
![MIT License](https://img.shields.io/badge/Lizenz-MIT-0d6efd)

Webapplikation zur strukturierten Erfassung und abteilungsweiten Übersicht des Weiterbildungsstandes (**Rotationen**, **Fortbildungen** und **Operationskatalog**) für **Ärzte in Weiterbildung**, **Oberärzte** und **Chefärzte** in chirurgischen Fachgebieten (Orthopädie / Unfallchirurgie sowie Visceralchirurgie).

🔗 **Live-Demo:** [https://opkatalog.de/](https://opkatalog.de/)

---

## Überblick & Kernfunktionen

- **Abteilungs-Dashboard:** Zentrale Startseite mit Überblick über den Weiterbildungsstand aller Ärzte in Weiterbildung (erfüllte Soll-Zahlen, durchschnittliches Weiterbildungsjahr, Rotationen und Fortbildungen) für eine planbare OP-Einsatzplanung.
- **BÄK-Richtzahlen nach MWBO 2018:** Strukturierter OP-Katalog mit klarem Ampelsystem und im Administrationsbereich flexibel anpassbaren Soll-Werten pro Region und Eingriff.
- **Rotationen & Fortbildungen zentral:** Pflichtrotationen (z. B. ZNA, Intensivstation), Fortbildungen und detaillierte OP-Zahlen jederzeit mobil und am Desktop aktuell abrufbar.
- **Responsives Design & Druckansicht:** Mobilfreundliche Oberfläche mit fixierten Tabellenköpfen/Spalten sowie sauberem `@media print`-Stylesheet.
- **DSGVO-freundlich:** Ausschließlich lokal eingebundenes Bootstrap 5.3.3 und Vanilla JavaScript (keine externen CDNs, kein jQuery, keine Tracker, 2-Klick-Lösung für eingebettete Karten).
- **SEO-Grundlagen integriert:** Eindeutige `<title>`-, Meta- und Open-Graph-Tags, `<link rel="canonical">`, strukturierte Daten (Schema.org JSON-LD), `robots.txt` und `sitemap.xml`.

---

## Projektstruktur

```text
.
├── .gitignore
├── LICENSE
├── README.md
└── httpdocs/                      # Webroot (DocumentRoot)
    ├── .htaccess                  # HTTPS/www-Redirect, Zugriffsschutz, Caching, Security-Header
    ├── index.php                  # Zentrale Einstiegsdatei
    ├── robots.txt
    ├── sitemap.xml
    ├── content/                   # Seiten- und Dashboard-Module
    ├── includes/
    │   ├── config.php             # Router & Seiten-/SEO-Konfiguration
    │   ├── db_config.example.php  # Vorlage für Datenbank- & Demo-Zugangsdaten
    │   ├── db_daten.php           # Datenbankverbindung & Helper (Prepared Statements)
    │   ├── secure.php             # Session-, Rollen-, Output-Buffering- & CSRF-Schutz
    │   └── sort.php               # Strikte Spalten-Whitelist für Sortierungen
    ├── templates/                 # Bootstrap-5-Layouts (öffentlich & eingeloggt)
    ├── css/                       # Lokales bootstrap.min.css & my.css
    ├── js/                        # Lokales bootstrap.bundle.min.js & app.js
    └── pictures/                  # Bilder und Logos
```

---

## Technische Voraussetzungen

- **PHP:** 8.0 oder neuer empfohlen (kompatibel ab PHP 7.2, inkl. `mysqli`-Erweiterung)
- **Datenbank:** MySQL 8.0+ oder MariaDB 10.5+ (Zeichensatz `utf8mb4`)
- **Webserver:** Apache 2.4+ mit aktiviertem `mod_rewrite` (alternativ Nginx mit entsprechender Konfiguration)
- **Frontend:** Lokal eingebundenes Bootstrap 5.3.3 und Vanilla JavaScript (keine CDN-Abhängigkeiten, kein jQuery)

---

## Installation & Konfiguration

1. Repository klonen oder auf den Webserver kopieren und `httpdocs/` als `DocumentRoot` einrichten.
2. Konfigurationsvorlage kopieren:
   ```bash
   cp httpdocs/includes/db_config.example.php httpdocs/includes/db_config.php
   ```
3. In `httpdocs/includes/db_config.php` die eigenen Datenbank-Zugangsdaten und optional Demo-Zugangsdaten eintragen. Alternativ können alle Werte über Umgebungsvariablen gesetzt werden:
   - `OPKATALOG_DB_HOST`, `OPKATALOG_DB_PORT`, `OPKATALOG_DB_USER`, `OPKATALOG_DB_PASS`, `OPKATALOG_DB_NAME`
   - `OPKATALOG_DEMO_BOSS_USER`, `OPKATALOG_DEMO_BOSS_PASS`, `OPKATALOG_DEMO_USER_USER`, `OPKATALOG_DEMO_USER_PASS`
4. `httpdocs/includes/db_config.php`, Backups (`_backup/`) und Datenbank-Dumps (`*.sql`) sind in `.gitignore` ausgeschlossen und werden nicht auf GitHub veröffentlicht.

### Lokal testen

```bash
php -S localhost:8000 -t httpdocs
```

Danach im Browser `http://localhost:8000/` öffnen.

---

## Rollen & Funktionen

- **Arzt in Weiterbildung (`user`):** Einsicht in die eigene Übersicht sowie Bearbeitung eigener Stammdaten, Rotationen, Fortbildungen und OP-Zahlen.
- **Weiterbilder / Chef- bzw. Oberarzt (`boss`):** Übersicht über alle Ärzte in Weiterbildung der Abteilung inkl. OP-Detailansicht und Einzelübersicht.
- **Administrator (`admin`):** Vollzugriff inkl. Verwaltung von Weiterbildern, Ärzten in Weiterbildung, Rotationen, Fortbildungen, OP-Regionen sowie **OP-Katalog & Richtzahlen**.
- **Demo-Modus:** Direkt über die Startseite (`/`) können Demo-Zugänge für Chefarzt/Oberarzt und Arzt in Weiterbildung serverseitig getestet werden, ohne Zugangsdaten im HTML-Quelltext preiszugeben.

---

## Sicherheit & Datenschutz

- Geschützte interne Verzeichnisse (`includes/`, `templates/`, `content/`) und Konfigurationsdateien werden über `httpdocs/.htaccess` vor direktem HTTP-Zugriff gesperrt.
- Formulare und Löschaktionen sind über CSRF-Tokens und `POST`-Requests abgesichert.
- Datenbankabfragen und Tabellensortierungen nutzen Prepared Statements bzw. strikte Spalten-Whitelists.
- Interne, Login-, Registrierungs- und Fehlerseiten liefern konsequent `noindex, nofollow` aus.
- Sicherheits-Header (`X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`), `www`-Kanonisierung, Gzip-Kompression und Browser-Caching sind vorkonfiguriert.

---

## Autor, Bildnachweise & Lizenz

- **Autor:** Dr. med. Christian Rosch, M.Sc. ([opkatalog.de](https://opkatalog.de/) · [LinkedIn](https://www.linkedin.com/in/christian-rosch))
- **Bildnachweise:**
  - OP-Bild: [Ruhrfisch / Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Cardiac_operating_room.jpg) (CC BY-SA 2.0)
  - Skalpell-Bild: [Pixabay](https://pixabay.com/de/skalpell-hand-handschuhen-31123/) (CC0 1.0)
- **Lizenz:** Dieses Projekt steht unter der [MIT-Lizenz](LICENSE).
