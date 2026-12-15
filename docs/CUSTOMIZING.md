# Anpassen

Vereinswerk lässt sich ohne Programmierung an den eigenen Verein anpassen – das meiste direkt in der Oberfläche.
Am Ende dieses Dokuments steht, wie Du eigene Vorlagen im Code ergänzt.

Inhalt: [Farbschemata](#farbschemata) · [Logo, Favicon, Name](#logo-favicon-und-vereinsname) ·
[Vereinsdaten](#vereinsdaten-und-rechnungsabsender) · [Mitgliedsarten](#mitgliedsarten-und-vorlagen) ·
[Mailvorlagen](#mailvorlagen) · [Rechnungsvorlage](#rechnungsvorlage) · [Zugangsschlüssel](#zugangsschlüssel-app_access_key) ·
[Eigene Presets](#eigene-presets-im-code)

## Farbschemata

Menü **System → Erscheinungsbild**, Reiter **Farbschema**.

**Mitgelieferte Schemata:** Ozean (Standard), Wald, Petrol, Bordeaux, Sonnenuntergang, Violett, Graphit,
Sportlich Rot und Himmel. Alle sind so abgestimmt, dass Text und Hintergrund mindestens den Kontrast
WCAG AA (4,5 : 1) erreichen.

**Eigenes Schema:** Im Konfigurator wählst Du eine Primär- und eine Akzentfarbe; die übrigen Farben werden
automatisch abgeleitet. Unter „Erweitert“ kannst Du jede der neun Farben einzeln setzen (Dunkel, Primär,
Hell-Akzent, Zart, Seitenhintergrund, Linien, Akzent, Sidebar Anfang/Ende). Zusätzlich wählbar:

- **Sidebar-Stil:** Farbverlauf, Einfarbig oder Hell
- **Eckenradius:** Eckig, Normal oder Rund
- **Lesbarkeit:** Der Konfigurator zeigt die Kontrastprüfung (WCAG AA) und eine Live-Vorschau.

**Export / Import:** Ein Schema lässt sich als JSON-Datei exportieren und in einer anderen Installation wieder
importieren (Abschnitt „Export & Import“). Importierte Schemata werden immer als „Eigenes Schema“ gespeichert.
**Zurücksetzen** stellt das Standardschema „Ozean“ wieder her.

Die Farben werden zur Laufzeit als CSS-Variablen (`--vw-ink`, `--vw-deep`, …) ausgegeben und sind in der Datenbank
gespeichert – ein neuer Build ist nicht nötig.

## Logo, Favicon und Vereinsname

Menü **System → Erscheinungsbild**, Reiter **Logo & Name**.

- **Vereinsname, Kurzname, Untertitel** erscheinen in der Seitenleiste und in der Kopfzeile.
- **Logo:** SVG, PNG, JPG oder WebP, bis 2 MB. SVG-Dateien werden vor dem Speichern bereinigt (keine Skripte).
  PDF-Rechnungen, Etiketten und Mails brauchen ein Rasterbild: Bei einem SVG-Logo kannst Du zusätzlich eine
  **PNG-Version** hochladen; ein WebP-Logo erhält automatisch eine PNG-Version.
- **Favicon:** SVG, PNG oder ICO.
- Mit den Häkchen „Eigenes Logo/Favicon entfernen“ gelangst Du zurück zum Standard.

Die Dateien liegen unter `storage/app/public/branding/` und werden über `php artisan storage:link` ausgeliefert
(der Installer richtet das ein).

## Vereinsdaten und Rechnungsabsender

- **Finanzen → Rechnungswesen → Rechnungseinstellungen:** Name, Anschrift, Telefon, E-Mail, Webseite, Vorstand,
  Registergericht, Steuernummer, USt-IdNr., Bankverbindung (Bank, IBAN, BIC), MwSt-Satz und Rechnungsanmerkung. Diese
  Angaben erscheinen auf den Rechnungen und in den ZUGFeRD-Daten.
- **System → Adminverwaltung → Systemeinstellungen:** Mailserver (SMTP), Absender, optionaler KI-Textentwurf,
  Batch-/Stundenlimit, E-Mail-Testmodus und SEPA-Einstellungen (Gläubiger-ID, IBAN-Prüfung).
- Laufende **Rechnungsnummern** pflegst Du unter Rechnungswesen („Rechnungsnummern“).
- **Konten** für das Buchungsjournal (Kontonummern für den Export) unter Rechnungswesen („Konten“).

## Mitgliedsarten und Vorlagen

Menü **Finanzen → Mitgliedsarten**. Jede Art hat Code, Name, Beschreibung, Art (Person oder Organisation),
Jahresbeitrag, Abrechnung ja/nein, anteilige Berechnung im Eintrittsjahr, Badge-Farbe, Sichtbarkeit im öffentlichen
Beitrittsformular und optional einen **automatischen Wechsel** in eine andere Art nach einer Anzahl Monate
(wirksam zum 1.1. danach).

**Vorlagen** (Presets) legen mehrere Arten auf einmal an – im Setup-Assistenten, in der Verwaltung oder per Befehl:

| Schlüssel | Vorlage |
|---|---|
| `allgemein` | Allgemeiner Verein (ordentlich, ermäßigt, Fördermitglied, Ehrenmitglied) |
| `sportverein` | Sportverein (Erwachsene, Jugendliche mit Wechsel nach 8 Jahren, Familie, Passiv, Ehrenmitglied) |
| `foerderverein` | Förderverein (Mitglied, Fördermitglied Firma, Ehrenmitglied) |
| `verband` | Verband / Unternehmensnetzwerk (Unternehmen klein/groß, persönlich, Start-up, Kooperationspartner, Ehrenmitglied) |
| `kulturverein` | Kulturverein (Aktiv, Passiv/Fördernd, Ermäßigt, Ehrenmitglied) |

Die Beträge sind realistische Beispielwerte und nach dem Anlegen frei änderbar.

```bash
php artisan vereinswerk:member-types                      # verfügbare Vorlagen anzeigen
php artisan vereinswerk:member-types sportverein          # fehlende Arten ergänzen (Vorhandenes bleibt)
php artisan vereinswerk:member-types sportverein --replace  # Arten ersetzen; Arten mit Mitgliedern werden deaktiviert
```

Im Docker-Betrieb: `docker compose exec app php artisan vereinswerk:member-types …`.
Das Anlegen ist idempotent. Die Systemarten für Debitoren, Kreditoren und Neuanmeldungen werden immer angelegt.

## Mailvorlagen

- **Kommunikation → Vorlagen:** wiederverwendbare Mailtexte mit visuellem Editor (Vorlage anlegen, bearbeiten,
  Vorschau).
- **Bibliothek:** Eine gestaltete Standardbibliothek (z. B. Willkommen, Austritt, Beitragsrechnung,
  Zahlungserinnerung, Einladung zur Mitgliederversammlung) installierst bzw. aktualisierst Du mit

  ```bash
  php artisan mail-templates:install            # fehlende Vorlagen anlegen, bestehende bleiben
  php artisan mail-templates:install --update   # Vorlagen gleichen Namens überschreiben
  php artisan mail-templates:install --dry-run  # nur anzeigen
  ```

  Die Farben der Bibliothek folgen dem gewählten Farbschema.
- **Platzhalter** wie `{{name}}`, `{{firma}}`, `{{mitgliedsnummer}}`, `{{jahr}}`, `{{kuendigung}}` und
  `{{selbstauskunft_url}}` (persönlicher Self-Service-Link) werden beim Versand je Empfänger ersetzt; im Editor zeigt
  ein Hinweis die verfügbaren Platzhalter.
- **Kopf- und Fußbereich** aller Mails (Layout) bearbeitest Du im Mailversand; „Standard wiederherstellen“ setzt sie zurück.
- **Mahntexte:** Texte der Zahlungserinnerung vor Fälligkeit (Tage vorher, Betreff, Text) und der drei Mahnstufen
  stehen in den Rechnungseinstellungen.

## Rechnungsvorlage

Rechnungs-PDFs entstehen aus der Blade-Vorlage `resources/views/vendor/invoices/templates/verein.blade.php`
(Paket `laraveldaily/laravel-invoices`; Gestaltung über `style.css` im selben Ordner). Dort kannst Du Layout,
Schrift und Texte anpassen. Absender, Bank und Anmerkung kommen aus den Rechnungseinstellungen, das Logo aus
Erscheinungsbild (bei SVG-Logo: PNG-Version hochladen). Das ZUGFeRD-XML wird danach per `ZugferdService` in das PDF
eingebettet – ändere beim Anpassen der Vorlage nur die Darstellung, nicht die Beträge und Positionen.

## Zugangsschlüssel (`APP_ACCESS_KEY`)

Optionaler Zugangsschutz für die gesamte Anwendung, z. B. für eine Testinstanz im Internet. In der `.env`:

```dotenv
APP_ACCESS_KEY=ein-langes-zufaelliges-geheimnis
```

Ist der Wert gesetzt, muss die Seite einmalig mit `https://…/?key=ein-langes-zufaelliges-geheimnis` aufgerufen
werden; danach merkt sich die Sitzung die Freigabe. Ohne Schlüssel antwortet die Anwendung mit 403.
**Ohne Schlüssel erreichbar bleiben:** das öffentliche Beitrittsformular (`/createMember`), das Captcha,
die Selbstauskunft (`/selbstauskunft/…`) und der Health-Check `/up`. Leer lassen schaltet den Schutz ab.
Der Zugangsschlüssel ersetzt keinen Login; er ist eine zusätzliche Hürde. Nach Änderung der `.env` ggf.
`php artisan config:clear` bzw. Container neu starten.

## Eigene Presets im Code

### Mitgliedsarten-Vorlage ergänzen

Vorlagen stehen in `config/member_type_presets.php` unter `presets`. Ein neuer Eintrag:

```php
'tanzverein' => [
    'name' => 'Tanzverein',
    'description' => 'Aktive, Passive und Ehrenmitglieder.',
    'types' => [
        ['code' => 'AKT', 'name' => 'Aktiv', 'description' => 'Tanzende Mitglieder.', 'kind' => 'person',
         'annual_fee' => 90, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#2563eb'],
        ['code' => 'EHR', 'name' => 'Ehrenmitglied', 'description' => 'Beitragsfrei.', 'kind' => 'person',
         'annual_fee' => 0, 'billable' => false, 'prorate_first_year' => true, 'public_signup' => false, 'color' => '#d97706'],
    ],
],
```

Felder je Art: `code` (höchstens 10 Zeichen, eindeutig), `name`, `description`, `kind` (`person` oder `organization`),
`annual_fee` (EUR pro Jahr), `billable` (Beitragsrechnungen), `prorate_first_year` (anteilig im Eintrittsjahr),
optional `converts_to_code` und `converts_after_months` (automatischer Wechsel), `public_signup` (im öffentlichen
Formular wählbar) und `color` (Badge). Die Reihenfolge der Einträge ergibt die Sortierung. Die neue Vorlage
erscheint danach automatisch im Setup-Assistenten, in der Verwaltung und bei `php artisan vereinswerk:member-types`.
Nach Änderungen bei aktivem Config-Cache `php artisan config:clear` (bzw. `config:cache`) ausführen.

### Farbschema-Preset ergänzen

Die Schemata definiert `app/Services/ThemeService.php` in der Methode `presets()` im Array `$defs`:

```php
'meer' => ['Meer', 'Kurze Beschreibung.', '#0B6E99', '#C2410C', 'gradient', []],
//  Schlüssel   Name   Beschreibung       Primärfarbe  Akzentfarbe  Sidebar-Stil  Überschreibungen einzelner Tokens
```

Aus Primär- und Akzentfarbe leitet `fromBaseColors()` alle neun Tokens ab; im letzten Element (`[]`) kannst Du einzelne
Tokens (`ink`, `deep`, `bright`, `soft`, `mist`, `line`, `accent`, `sidebar_from`, `sidebar_to`) fest vorgeben.
Der Sidebar-Stil ist `gradient`, `solid` oder `light`. Prüfe das Ergebnis im Konfigurator auf WCAG-AA-Kontrast
(`contrastChecks()`); die vorhandenen Tests unter `tests/Feature/ThemeServiceTest.php` prüfen dies für alle
Presets und sollten nach dem Ergänzen weiterhin bestehen (`php artisan test --filter=ThemeService`).
