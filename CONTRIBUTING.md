# Mitmachen / Contributing

Danke, dass Du Vereinswerk verbessern möchtest! Fehlerberichte, Ideen, Dokumentation und Code sind willkommen.
Bitte beachte den [Verhaltenskodex](CODE_OF_CONDUCT.md). Sicherheitslücken meldest Du nicht als Issue, sondern wie
in [SECURITY.md](SECURITY.md) beschrieben.

*English summary:* Fork, create a branch, run `vendor/bin/pint` and `php artisan test`, open a pull request using the
template. The UI is German; code comments may be German or English; commit messages and PR text in German or English.

## Issues

- Suche zuerst, ob es das Thema schon gibt.
- Nutze die Vorlagen für **Fehler** und **Funktionswünsche**. Gib bei Fehlern Version/Commit, Betriebsart (Docker/nativ),
  Schritte zur Reproduktion und relevante Logausschnitte an (`storage/logs/laravel.log`).
- **Keine echten Mitgliederdaten**, Zugangsdaten oder Setup-Links in Issues, Screenshots oder Logs.

## Entwicklungsumgebung

Voraussetzungen: PHP 8.2+, Composer, Node.js 20+, SQLite.

```bash
git clone https://github.com/celphicious/vereinswerk.git
cd vereinswerk
composer install
npm ci
cp .env.example .env
php artisan key:generate
# in .env: DB_CONNECTION=sqlite  (und: touch database/database.sqlite)
php artisan migrate --seed
php artisan storage:link
npm run dev            # Terminal 1
php artisan serve      # Terminal 2
```

Demo-Login: `admin@example.org` / `password` (nur Entwicklung). Ausführlicher: [README.md](README.md).

## Code-Stil

- PHP: [Laravel Pint](https://laravel.com/docs/pint) – vor dem Commit `vendor/bin/pint` (oder nur geänderte Dateien:
  `vendor/bin/pint --dirty`).
- Laravel-Konventionen: Controller dünn halten, Logik in `app/Services`, Validierung per `$request->validate()` oder
  Form Requests, Migrationen statt manueller Schemaänderungen.
- `env()` nur in `config/*.php` verwenden (die Produktivinstallation nutzt `config:cache`).
- Frontend: Tailwind CSS 4 (Klassen mit `vw-`-Präfix und Farb-Tokens wie `text-vw-ink`) und Alpine.js; gebaut mit Vite
  (`npm run build`). Farben nicht fest verdrahten, sondern die Theme-Tokens nutzen.

## Tests

```bash
php artisan test
```

Die Tests laufen mit SQLite im Speicher (siehe `phpunit.xml`). Neue Funktionen und Fehlerkorrekturen sollten einen Test
in `tests/Feature` bzw. `tests/Unit` bekommen.

## Sprache

- **Oberfläche und Mailtexte: Deutsch** – bitte am Ton und an der Anrede der bestehenden Texte orientieren.
- **Code-Kommentare:** Deutsch oder Englisch.
- Bezeichner im Code: Englisch bevorzugt; bestehende deutsche Fachbegriffe (z. B. `Mahnstufe`) bleiben.
- Keine Namen realer Vereine, Personen, Domains oder E-Mail-Adressen in Code, Tests, Seeds und Doku – nutze `example.org`.

## Commits und Pull Requests

1. Fork erstellen, Branch von `main` anlegen (`fix/…`, `feature/…`).
2. Kleine, thematisch abgeschlossene Commits mit aussagekräftiger Nachricht (Imperativ, z. B. „Add pro-rata fee for
   mid-year joiners“ oder „Mitgliedsart-Wechsel am 1.1. korrigieren“).
3. `vendor/bin/pint` und `php artisan test` müssen grün sein; `npm run build` muss durchlaufen, wenn Frontend betroffen ist.
4. Pull Request gegen `main` öffnen und die Vorlage ausfüllen. Bei sichtbaren Änderungen bitte Screenshots anhängen.
5. Größere Vorhaben vorher als Issue besprechen.

Mit einem Beitrag stimmst Du zu, dass er unter der [MIT-Lizenz](LICENSE) des Projekts veröffentlicht wird.
