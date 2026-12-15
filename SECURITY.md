# Sicherheitsrichtlinie / Security Policy

## Sicherheitslücken melden (Deutsch)

Bitte melde Sicherheitslücken **nicht** über öffentliche Issues, Pull Requests oder Diskussionen.

Nutze stattdessen die private Meldefunktion von GitHub:

1. Öffne den Reiter **Security** des Repositories (`https://github.com/celphicious/vereinswerk/security`).
2. Wähle **Report a vulnerability** („Private vulnerability reporting“).
3. Beschreibe das Problem: betroffene Version/Commit, Schritte zur Reproduktion, erwartete Auswirkung.
   Bitte keine echten Mitgliederdaten oder Zugangsdaten anhängen.

Wir bestätigen den Eingang nach Möglichkeit innerhalb weniger Tage, prüfen die Meldung und stimmen uns mit Dir
über Korrektur und Veröffentlichung ab. Vereinswerk wird ehrenamtlich entwickelt; Fristen können wir nicht garantieren.

### Unterstützte Versionen

Sicherheitskorrekturen gibt es für den aktuellen Stand des Branches `main` und die jeweils neueste Veröffentlichung.

### Hinweise für Betreiber

- `APP_DEBUG=false` und `APP_ENV=production` im Produktivbetrieb.
- Den Setup-Link (`/setup?token=…`) und die `.env` nicht weitergeben; Demo-Zugangsdaten (`admin@example.org` / `password`)
  gehören nur in Entwicklungsumgebungen.
- Regelmäßig `./install.sh update` ausführen und Backups testen.

## Reporting a vulnerability (English)

Please do **not** report security vulnerabilities through public issues, pull requests or discussions.

Use GitHub's private vulnerability reporting instead: open the **Security** tab of the repository
(`https://github.com/celphicious/vereinswerk/security`), choose **Report a vulnerability** and describe the problem
(affected version/commit, reproduction steps, expected impact). Please do not attach real member data or credentials.

We will acknowledge your report as soon as we can and coordinate a fix and disclosure with you. Vereinswerk is
maintained by volunteers, so we cannot guarantee response times. Security fixes are provided for the current `main`
branch and the latest release.
