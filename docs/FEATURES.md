# Funktionsübersicht

Diese Seite beschreibt, was Vereinswerk kann – geordnet nach den Menüpunkten der Anwendung.
Die Oberfläche ist deutsch. Kurzüberblick: [README.md](../README.md), Installation: [INSTALL.md](INSTALL.md),
Anpassung: [CUSTOMIZING.md](CUSTOMIZING.md).

## Inhalt

- [Dashboard](#dashboard)
- [Mitglieder](#mitglieder)
- [Mitgliedsarten und Beiträge](#mitgliedsarten-und-beiträge)
- [Rechnungswesen](#rechnungswesen)
- [Offene Posten und Mahnwesen](#offene-posten-und-mahnwesen)
- [Zahlungsabgleich](#zahlungsabgleich)
- [SEPA-Mandate](#sepa-mandate)
- [Buchungsjournal und Export](#buchungsjournal-und-export)
- [Kommunikation](#kommunikation)
- [Self-Service für Mitglieder](#self-service-für-mitglieder)
- [Öffentliches Beitrittsformular](#öffentliches-beitrittsformular)
- [System](#system)
- [Automatische Aufgaben](#automatische-aufgaben)
- [Technik](#technik)

## Dashboard

Zentrale Einstiegsseite nach dem Login mit den wichtigsten Kennzahlen und Verknüpfungen in die Bereiche.

## Mitglieder

- **Mitgliederliste** mit Suche und Sortierung, getrennt nach normalen Mitgliedern, Debitoren, Kreditoren und
  **Neuanmeldungen**. Neuanmeldungen aus dem öffentlichen Formular werden dort geprüft und übernommen.
- **Mitglied anlegen/bearbeiten:** Die Mitgliedsart wird im Formular gewählt; je nach Art (Person oder Organisation)
  zeigt das Formular die passenden Felder (u. a. Anschrift, Webseite, USt-IdNr., Bankverbindung).
- **Kontakte:** Zu jedem Mitglied lassen sich mehrere Personen mit Rolle und Mail-Adresse hinterlegen; sie sind die
  Empfänger von Mails.
- **Kündigung:** Eine Kündigung wird bestätigt (Wirkung zum Jahresende, wenn kein anderes Datum gesetzt ist); ein
  Austritts-Mailtext kann automatisch versandt werden. Eine Willkommensmail lässt sich erneut senden.
- **Änderungsprotokoll:** Wesentliche Vorgänge am Mitglied werden protokolliert.
- **Etiketten/Aufkleber** für Adressen als PDF.
- **Debitoren / Kreditoren:** eigene Verwaltung für Gegenstellen, die keine Mitglieder sind (z. B. Lieferanten).
- **Aufgaben:** Wiedervorlagen und Aufgaben mit Erledigt-Status. Das System erzeugt sie bei Bedarf selbst
  (Datenqualitätsprüfung, drohende Kündigungen, Änderungswünsche aus dem Self-Service).

## Mitgliedsarten und Beiträge

- Beliebig viele **Mitgliedsarten** mit Code, Name, Art (Person/Organisation), Jahresbeitrag, Abrechnung, Badge-Farbe
  und Sortierung; Aktivieren/Deaktivieren statt Löschen, wenn schon Mitglieder zugeordnet sind.
- **Vorlagen** für Allgemeiner Verein, Sportverein, Förderverein, Kulturverein und Verband/Unternehmensnetzwerk.
- **Anteilige Beiträge** im Eintrittsjahr (je Art einstellbar).
- **Automatischer Wechsel** der Art nach definierter Dauer, jeweils zum 1.1. (z. B. Jugendliche → Erwachsene,
  Start-up → Unternehmen).
- **Beitragsänderungen:** Mitgliedsart und Beitrag zu einem Stichtag im Voraus planen, einsehen und stornieren;
  fällige Änderungen werden täglich automatisch angewendet.
- Auswahl, welche Arten im öffentlichen Beitrittsformular erscheinen.

## Rechnungswesen

- **Beitragsrechnungen** für alle abrechenbaren Mitglieder in einem Lauf (läuft im Hintergrund mit Statusanzeige) oder
  einzeln; Debitoren- und Kreditorenrechnungen.
- Rechnungs-PDFs mit **Briefkopf** aus den Vereinsdaten; Rechnungen werden archiviert und können erneut erzeugt werden
  (Rebuild), manuell korrigiert, **storniert** oder hochgeladen werden.
- **ZUGFeRD / E-Rechnung:** In die PDFs werden strukturierte ZUGFeRD-Daten eingebettet.
- Konfigurierbare **laufende Nummern** (Rechnungen, Debitoren, Kreditoren), MwSt-Satz, Anmerkung, Konten.
- **Versand** der Rechnungen per Mail an die Kontakte, mit Versandbericht an die Verwaltung.

## Offene Posten und Mahnwesen

- Liste unbezahlter Rechnungen mit Filter nach Mahnstufe.
- **Drei Mahnstufen** (Zahlungserinnerung, 1. Mahnung, letzte Mahnung) mit frei anpassbaren Texten; Einzelversand
  oder Stapelverarbeitung; „als bezahlt markieren“.
- **Zahlungserinnerung vor Fälligkeit** (ohne Mahnstufe): Tage vorher, Betreff und Text einstellbar; läuft täglich
  automatisch, manuell auslösbar.

## Zahlungsabgleich

- Import von Kontoauszügen als **CAMT.053 (XML)**, **CSV** oder **PDF**; bereits importierte Buchungen werden erkannt.
- Eindeutige Treffer (Betrag und Rechnungsreferenz im Verwendungszweck) werden automatisch zugeordnet,
  unsichere Treffer als Vorschlag angezeigt – Du bestätigst oder ignorierst sie.

## SEPA-Mandate

- Mandate zu Mitgliedern **dokumentieren** (Mandatsreferenz, Gläubiger-ID, IBAN), ändern und löschen; Gläubiger-ID in den
  Systemeinstellungen.
- Mandatsprüfung und IBAN-Pflicht sind **abschaltbar** (dann entfallen Menüpunkt, SEPA-Formular im Self-Service und
  IBAN-Pflichtfelder).
- Vereinswerk führt **keine Lastschriften** aus und erzeugt keine SEPA-XML-Dateien.

## Buchungsjournal und Export

- Journal aller Buchungen, manuelle Kreditorenbuchung.
- **Plausibilitätsprüfung** für einen Zeitraum.
- **Export** für einen Zeitraum als **TXT**, **DATEV-CSV**, **Lexware-CSV** oder **allgemeines CSV**.

## Kommunikation

- **Mailversand:** Serienmail an Mitglieder/Kontakte mit Empfängerauswahl, Anhängen aus der Dokumentenablage,
  Vorschau und Testmail. Visueller Editor (Block-Builder und Layout-Editor) auf MJML-Basis.
- **Freigabe-Workflow:** Mails können zur Freigabe durch eine zweite Person vorgelegt werden.
- **Versand-Cockpit:** Status je Mail und Empfänger, Nachfass-Liste, erneutes Senden als neue Mail.
- **Steuerung:** Versand in Batches und mit Stundenlimit (Schutz vor Provider-Sperren), Testmodus ohne Zustellung
  an Mitglieder, Statusberichte an definierte Empfänger.
- **Vorlagen** mit Platzhaltern und mitgelieferter Bibliothek; Kopf-/Fußbereich zentral pflegbar.
- **KI-Textentwurf** (optional): Mailtext-Vorschlag über eine OpenAI-kompatible API; nur aktiv, wenn ein API-Key
  hinterlegt ist.
- **Dokumente:** Ablage für Satzung, Protokolle und Mail-Anhänge; einzelne Dokumente lassen sich für Mitglieder im
  Self-Service freigeben.

## Self-Service für Mitglieder

Jedes Mitglied erhält per Mail einen **persönlichen Link** (`/selbstauskunft/<Token>`), ohne Konto:

- Eigene Stammdaten und Kontakte einsehen und Änderungen einreichen. Änderungen werden **nicht sofort übernommen**,
  sondern als Änderungswunsch zur Prüfung bei den Aufgaben der Verwaltung angezeigt.
- **SEPA-Mandat erteilen oder widerrufen**, jeweils bestätigt per Code, der per Mail zugestellt wird (nur wenn die
  SEPA-Prüfung aktiv ist).
- **Öffentliche Dokumente** herunterladen.

Der Link kann aus der Mitgliederverwaltung versandt werden oder per Platzhalter `{{selbstauskunft_url}}` in jeder Mail stehen.

## Öffentliches Beitrittsformular

`/createMember` ist ohne Login erreichbar, enthält ein **Captcha** und zeigt nur die Mitgliedsarten, die für die
öffentliche Anmeldung freigegeben sind. Eine Willkommensmail kann automatisch versandt werden; die Anmeldung erscheint
unter „Neuanmeldungen“. Mit `/createMember/<Code>` lässt sich eine Mitgliedsart vorauswählen.

## System

- **Adminverwaltung:** Benutzerkonten der Verwaltung; **Systemeinstellungen** für Mailserver, Absender,
  KI-Entwurf, Versandlimits, Testmodus und SEPA.
- **Erscheinungsbild:** Farbschemata, eigener Konfigurator mit Kontrastprüfung, Logo, Favicon, Vereinsname
  (siehe [CUSTOMIZING.md](CUSTOMIZING.md)).
- **Backups:** Sicherung per Klick (Datenbank und Dateien), Download, Upload und Wiederherstellung; geplante tägliche
  Sicherung über `BACKUP_SCHEDULE_ENABLED=true`, ältere Sicherungen werden automatisch bereinigt.
- **Web-Setup-Assistent** (`/setup`): einmalige Ersteinrichtung nach der Installation – Verein, Erscheinungsbild,
  Mitgliedsarten-Vorlage, E-Mail und Administrator-Konto; geschützt durch ein Token aus der `.env` und nach Abschluss
  gesperrt.
- **Zugangsschlüssel** `APP_ACCESS_KEY` als optionaler Zusatzschutz.

## Automatische Aufgaben

Der Scheduler (`php artisan schedule:run`, vom Installer eingerichtet) führt täglich aus:

| Zeit | Befehl | Wirkung |
|---|---|---|
| 01:00 / 01:30 | `backup:clean`, `backup:run` | alte Sicherungen bereinigen, neue anlegen (nur mit `BACKUP_SCHEDULE_ENABLED=true`) |
| 06:15 | `members:data-quality` | Wiedervorlagen für Datenqualität und drohende Kündigungen |
| 06:20 | `members:apply-contribution-changes` | fällige Beitrags-/Art-Änderungen und automatische Art-Wechsel anwenden |
| 08:00 | `bills:pre-due-reminders` | Zahlungserinnerungen vor Fälligkeit senden |

Weitere Artisan-Befehle: `vereinswerk:member-types` (Vorlagen anwenden), `mail-templates:install`
(Mailvorlagen-Bibliothek).

## Technik

Laravel 11 (PHP 8.2+), MySQL/MariaDB (Entwicklung und Tests: SQLite), Redis für Queue und Cache im Produktivbetrieb,
Vite, Tailwind CSS 4 und Alpine.js, DomPDF und `horstoeko/zugferd` für Rechnungen, MJML für Mails,
`spatie/laravel-backup` für Sicherungen, Docker-Setup und Installer-Skript für den Betrieb.
