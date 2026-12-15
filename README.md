<p align="center">
  <img src="public/images/vereinswerk-logo.svg" alt="Vereinswerk" width="320">
</p>

<h1 align="center">Vereinswerk</h1>

<p align="center">
  <strong>Mitglieder- und Finanzverwaltung für Vereine – selbst gehostet, frei konfigurierbar, Open Source.</strong>
</p>

<p align="center">
  <a href="LICENSE"><img alt="Lizenz: MIT" src="https://img.shields.io/badge/Lizenz-MIT-green.svg"></a>
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777bb4.svg">
  <img alt="Laravel 11" src="https://img.shields.io/badge/Laravel-11-ff2d20.svg">
</p>

<p align="center">
  🇩🇪 Deutsch &nbsp;·&nbsp; 🇬🇧 <a href="README.en.md">English version</a>
</p>

---

Vereinswerk verwaltet Mitglieder, Beiträge, Rechnungen und Zahlungen eines Vereins und übernimmt den
Schriftverkehr mit den Mitgliedern. Es läuft auf dem eigenen Server (Docker oder Linux), die Daten bleiben bei Dir.
Mitgliedsarten, Beiträge, Farben, Logo und Mailvorlagen lassen sich an den eigenen Verein anpassen – ob Sportverein,
Förderverein, Kulturverein oder Verband.

> Die Oberfläche ist derzeit **auf Deutsch**. Die Zielgruppe ist der deutschsprachige Raum (SEPA, ZUGFeRD/E-Rechnung,
> DATEV-/Lexware-Export).

## Screenshots

| Dashboard | Erscheinungsbild | Mitglieder |
|---|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Erscheinungsbild](docs/screenshots/appearance.png) | ![Mitgliederliste](docs/screenshots/members.png) |
| ![Einrichtungsassistent](docs/screenshots/setup.png) | ![Mitgliedsarten](docs/screenshots/member-types.png) | |

## Funktionen

- **Mitglieder & Kontakte** – Stammdaten für Personen und Organisationen, mehrere Mail-Kontakte je Mitglied,
  Eintritt/Kündigung, Neuanmeldungen mit Prüfung, Debitoren/Kreditoren, Aufgaben und Wiedervorlagen
  (u. a. Datenqualität, drohende Kündigungen).
- **Frei konfigurierbare Mitgliedsarten** – eigene Arten mit Jahresbeitrag, Badge-Farbe, Reihenfolge und Sichtbarkeit im
  Beitrittsformular; **Vorlagen** für Allgemeiner Verein, Sportverein, Förderverein, Kulturverein und Verband/Unternehmensnetzwerk.
- **Beitragsrechnungen** – Erzeugung für alle Mitglieder oder einzeln, **anteilige Beiträge** im Eintrittsjahr,
  **automatischer Wechsel** der Mitgliedsart nach definierter Dauer (z. B. Jugend → Erwachsene), geplante
  Beitragsänderungen zum Stichtag, Storno, laufende Rechnungsnummern.
- **ZUGFeRD / E-Rechnung** – Rechnungs-PDFs mit eingebetteten ZUGFeRD-Daten.
- **SEPA-Mandate** – Mandate dokumentieren, Gläubiger-ID, IBAN-Prüfung (abschaltbar). Es wird kein Lastschrifteinzug
  durchgeführt.
- **Offene Posten & Mahnwesen** – Übersicht unbezahlter Rechnungen, drei Mahnstufen mit eigenen Texten,
  Zahlungserinnerung vor Fälligkeit (automatisch per Scheduler), Stapelverarbeitung.
- **Zahlungsabgleich** – Kontoauszug importieren (CAMT.053, CSV, PDF), Zahlungen werden Rechnungen zugeordnet;
  unsichere Treffer bestätigst Du von Hand.
- **Buchungsjournal & Export** – Journal mit Plausibilitätsprüfung, Export als TXT, DATEV-CSV, Lexware-CSV oder
  allgemeines CSV.
- **Mailversand** – Serienmails mit Anhängen, Vorlagen (mitgelieferte Bibliothek, z. B. Willkommen, Einladung zur
  Mitgliederversammlung), visueller Editor, Testmodus, Batch-/Stundenlimit, Versand-Cockpit mit Status und Nachfass-Liste,
  Freigabe-Workflow. Optional ein KI-Textentwurf (OpenAI-kompatible API).
- **Self-Service für Mitglieder** – persönlicher Link: Daten prüfen und ändern (Änderungen gehen zur Freigabe an die
  Verwaltung), SEPA-Mandat per Bestätigungscode erteilen oder widerrufen, öffentliche Dokumente herunterladen.
- **Öffentliches Beitrittsformular** – mit Captcha, Auswahl der Mitgliedsart und Willkommensmail.
- **Dokumente** – Satzung, Protokolle und Mail-Anhänge ablegen; einzelne Dokumente für Mitglieder freigeben.
- **Backups** – geplante und manuelle Sicherungen, Download, Upload und Wiederherstellung in der Oberfläche.
- **Farbschemata & Branding** – neun Farbschemata, eigener Konfigurator mit Kontrastprüfung (WCAG AA), Logo, Favicon,
  Vereinsname; Schema als JSON exportier- und importierbar.
- **Web-Setup-Assistent** – nach der Installation führt `/setup` durch Verein, Erscheinungsbild,
  Mitgliedsarten-Vorlage, E-Mail und Administrator-Konto.

Eine ausführlichere Beschreibung steht in [docs/FEATURES.md](docs/FEATURES.md).

## Schnellstart

Der geführte Installer richtet Vereinswerk wahlweise mit Docker oder nativ auf einem Linux-Server ein
(Datenbank, Webserver, Queue, Scheduler, optional HTTPS und Backups).

```bash
curl -fsSL https://raw.githubusercontent.com/celphicious/vereinswerk/main/install.sh | bash
```

Oder zuerst klonen und das Skript prüfen:

```bash
git clone https://github.com/celphicious/vereinswerk.git
cd vereinswerk
./install.sh
```

Am Ende zeigt der Installer einen **Setup-Link** (`<APP_URL>/setup?token=…`). Im Browser legst Du dort in
fünf Schritten Verein, Erscheinungsbild, Mitgliedsarten-Vorlage, E-Mail-Versand und das Administrator-Konto fest.
Der Link enthält ein Geheimnis – gib ihn nicht weiter. Mit `./install.sh --dry-run` kannst Du alles probeweise
durchspielen. Details, Optionen und Fehlerbehebung: [docs/INSTALL.md](docs/INSTALL.md).

## Systemvoraussetzungen

- **Docker-Betrieb (empfohlen):** Docker Engine oder Docker Desktop mit Compose v2.
- **Nativ:** Debian 12, Ubuntu 22.04 oder 24.04 mit PHP 8.2+, MariaDB/MySQL, Redis, Node.js 20 und Composer
  (der Installer richtet das ein).
- Mindestens 2 GB RAM (für den Frontend-Build) und ca. 5 GB freier Speicher.
- Für lokale Entwicklung genügen PHP 8.2+, Composer, Node.js und SQLite.

## Anpassen

Farben, Logo, Mitgliedsarten, Mailvorlagen, Rechnungsvorlage und eigene Vorlagen im Code:
siehe [docs/CUSTOMIZING.md](docs/CUSTOMIZING.md).

## Update und Backup

```bash
./install.sh update    # Code aktualisieren, Migrationen, Caches, Neustart (nativ: mit sudo)
./install.sh backup    # Datenbank, Dateien und .env sichern
./install.sh status    # Zustand anzeigen
```

Zusätzlich gibt es in der Anwendung unter **Backups** Sicherungen per Klick; die tägliche automatische Sicherung
schaltest Du mit `BACKUP_SCHEDULE_ENABLED=true` ein (setzt der Installer auf Wunsch). Mehr dazu in
[docs/INSTALL.md](docs/INSTALL.md).

## Entwicklung lokal

Voraussetzungen: PHP 8.2+ (mit `sqlite`, `gd`, `zip`, `intl`, `bcmath`, `xsl`), Composer, Node.js 20+.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate

# SQLite statt MySQL: in .env setzen
#   DB_CONNECTION=sqlite
# und die Datenbankdatei anlegen (DB_DATABASE entfernen oder auf den Pfad setzen)
touch database/database.sqlite

php artisan migrate --seed
php artisan storage:link

npm run dev            # Vite (in einem Terminal)
php artisan serve      # Anwendung (in einem zweiten Terminal)
```

Demo-Login nach dem Seeden: `admin@example.org` / `password` (**nur für Entwicklung**).
Tests: `php artisan test` – siehe [CONTRIBUTING.md](CONTRIBUTING.md).

## Mitmachen

Fehler melden, Ideen einbringen und Code beisteuern ist willkommen – siehe [CONTRIBUTING.md](CONTRIBUTING.md) und
den [Verhaltenskodex](CODE_OF_CONDUCT.md).

## Sicherheit

Sicherheitslücken bitte **nicht** öffentlich melden, sondern über GitHub Security Advisories – siehe
[SECURITY.md](SECURITY.md).

## Lizenz

Vereinswerk steht unter der [MIT-Lizenz](LICENSE).
