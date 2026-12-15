<p align="center">
  <img src="public/images/vereinswerk-logo.svg" alt="Vereinswerk" width="320">
</p>

<h1 align="center">Vereinswerk</h1>

<p align="center">
  <strong>Member and finance management for clubs and associations – self-hosted, configurable, open source.</strong>
</p>

<p align="center">
  <a href="LICENSE"><img alt="License: MIT" src="https://img.shields.io/badge/License-MIT-green.svg"></a>
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777bb4.svg">
  <img alt="Laravel 11" src="https://img.shields.io/badge/Laravel-11-ff2d20.svg">
</p>

<p align="center">
  🇩🇪 <a href="README.md">Deutsche Version</a> &nbsp;·&nbsp; 🇬🇧 English
</p>

---

Vereinswerk manages the members, dues, invoices and payments of a club and handles the correspondence with its
members. It runs on your own server (Docker or Linux), so your data stays with you. Membership types, fees, colours,
logo and mail templates can be adapted to your organisation – sports club, supporters' association, cultural society
or trade association.

> **Note on language:** the user interface is currently **German only**. The target audience is the DACH region
> (SEPA, ZUGFeRD e-invoicing, DATEV/Lexware export). Documentation under `docs/` is in German, except where noted.

## Screenshots

| Dashboard | Appearance | Members |
|---|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Appearance](docs/screenshots/appearance.png) | ![Member list](docs/screenshots/members.png) |
| ![Setup wizard](docs/screenshots/setup.png) | ![Membership types](docs/screenshots/member-types.png) | |

## Features

- **Members and contacts** – records for persons and organisations, several mail contacts per member, joining and
  cancellation, new applications awaiting review, debtors/creditors, tasks and follow-ups (e.g. data quality,
  upcoming cancellations).
- **Freely configurable membership types** – your own types with annual fee, badge colour, order and visibility in
  the sign-up form; **templates** for a general club, sports club, supporters' association, cultural society and
  trade association/business network.
- **Membership invoices** – generated for all members or individually, **pro-rata fees** in the year of joining,
  **automatic type changes** after a set duration (e.g. youth to adult), scheduled fee changes on a given date,
  cancellation (storno) and running invoice numbers.
- **ZUGFeRD / e-invoice** – invoice PDFs with embedded ZUGFeRD data.
- **SEPA mandates** – record mandates, creditor ID, IBAN checks (can be switched off). Direct debits are not
  executed by Vereinswerk.
- **Open items and dunning** – overview of unpaid invoices, three reminder levels with their own texts, pre-due
  payment reminders (automatic via the scheduler), batch processing.
- **Payment matching** – import bank statements (CAMT.053, CSV, PDF); payments are matched to invoices and uncertain
  matches are confirmed manually.
- **Journal and export** – booking journal with plausibility check; export as TXT, DATEV CSV, Lexware CSV or generic CSV.
- **Mail dispatch** – bulk mail with attachments, templates (bundled library, e.g. welcome, invitation to the general
  meeting), visual editor, test mode, batch/hourly limits, dispatch cockpit with status and follow-up list, approval
  workflow. Optional AI text drafts (OpenAI-compatible API).
- **Member self-service** – personal link: review and change own data (changes go to the administration for approval),
  grant or revoke a SEPA mandate via confirmation code, download public documents.
- **Public sign-up form** – with captcha, membership type selection and welcome mail.
- **Documents** – store statutes, minutes and mail attachments; release selected documents to members.
- **Backups** – scheduled and manual backups, download, upload and restore from the UI.
- **Colour schemes and branding** – nine colour schemes, a custom configurator with contrast checks (WCAG AA), logo,
  favicon, club name; schemes can be exported and imported as JSON.
- **Web setup wizard** – after installation, `/setup` guides you through club details, appearance, membership type
  template, e-mail and the administrator account.

A more detailed description (in German) is in [docs/FEATURES.md](docs/FEATURES.md).

## Quick start

The guided installer sets up Vereinswerk with Docker or natively on a Linux server (database, web server, queue,
scheduler, optional HTTPS and backups).

```bash
curl -fsSL https://raw.githubusercontent.com/celphicious/vereinswerk/main/install.sh | bash
```

Or clone first and inspect the script:

```bash
git clone https://github.com/celphicious/vereinswerk.git
cd vereinswerk
./install.sh
```

At the end the installer prints a **setup link** (`<APP_URL>/setup?token=…`). In the browser you then set up, in five
steps, the club, appearance, membership type template, e-mail delivery and the administrator account. The link
contains a secret – do not share it. `./install.sh --dry-run` rehearses everything without changing anything.
Details, options and troubleshooting: [docs/INSTALL.md](docs/INSTALL.md) (German).

## System requirements

- **Docker (recommended):** Docker Engine or Docker Desktop with Compose v2.
- **Native:** Debian 12, Ubuntu 22.04 or 24.04 with PHP 8.2+, MariaDB/MySQL, Redis, Node.js 20 and Composer
  (the installer sets this up).
- At least 2 GB RAM (frontend build) and about 5 GB free disk space.
- For local development PHP 8.2+, Composer, Node.js and SQLite are enough.

## Customising

Colours, logo, membership types, mail templates, invoice template and adding your own presets in code:
see [docs/CUSTOMIZING.md](docs/CUSTOMIZING.md) (German).

## Update and backup

```bash
./install.sh update    # update code, run migrations, rebuild caches, restart (native: with sudo)
./install.sh backup    # back up database, files and .env
./install.sh status    # show installation status
```

In the application you can also create backups under **Backups**; enable the daily automatic backup with
`BACKUP_SCHEDULE_ENABLED=true` (the installer can do this for you). See [docs/INSTALL.md](docs/INSTALL.md).

## Local development

Requirements: PHP 8.2+ (with `sqlite`, `gd`, `zip`, `intl`, `bcmath`, `xsl`), Composer, Node.js 20+.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate

# Use SQLite instead of MySQL: set in .env
#   DB_CONNECTION=sqlite
# and create the database file (remove DB_DATABASE or point it to the file)
touch database/database.sqlite

php artisan migrate --seed
php artisan storage:link

npm run dev            # Vite (in one terminal)
php artisan serve      # application (in a second terminal)
```

Demo login after seeding: `admin@example.org` / `password` (**development only**).
Run the tests with `php artisan test` – see [CONTRIBUTING.md](CONTRIBUTING.md).

## Contributing

Bug reports, ideas and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md) and the
[Code of Conduct](CODE_OF_CONDUCT.md).

## Security

Please do **not** report vulnerabilities publicly; use GitHub Security Advisories instead – see
[SECURITY.md](SECURITY.md).

## License

Vereinswerk is released under the [MIT License](LICENSE).
