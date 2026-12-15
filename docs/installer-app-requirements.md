# App-seitige Anforderungen des Installers

Der Installer (`install.sh`, `Dockerfile`, `docker-compose.yml`, `docker/`, `deploy/`) kommt ohne Änderungen an
bestehenden App-Dateien aus, setzt aber an folgenden Stellen etwas von der Anwendung voraus bzw. profitiert davon.

## Vertrag mit dem Web-Setup-Assistenten (`/setup`)

- Der Installer schreibt `SETUP_TOKEN=<32 Zeichen, [A-Za-z0-9]>` in die `.env` und zeigt am Ende
  `<APP_URL>/setup?token=<SETUP_TOKEN>` an.
- Vereinsdaten, Admin-Konto, Farben, Logo, Mitgliedsarten-Vorlage und Mail-Absender werden **nur** im Assistenten erfasst.
- Der Assistent muss das Token prüfen (`hash_equals`), nach Abschluss **dauerhaft gesperrt** sein (Flag in der **Datenbank**)
  und darf bei bereits eingerichteter Instanz nicht erneut nutzbar sein, auch wenn das Token noch in der `.env` steht.
- **Wichtig (Docker):** Die `.env` liegt dort nicht im Container (Werte kommen per `env_file` als Umgebungsvariablen).
  Der Assistent darf also **nicht in die `.env` schreiben**, sondern muss alles in der Datenbank (Settings-Tabelle) ablegen,
  inklusive SMTP-Zugangsdaten.
- Da im Container `config:cache` verwendet wird, darf `env()` nur in `config/*.php` vorkommen:
  Token daher über eine Config lesen (z. B. `config('setup.token')` mit `env('SETUP_TOKEN')` in einer neuen `config/setup.php`).
- Der Assistent sollte erkennen, dass `migrate` bereits gelaufen ist (der Installer/Entrypoint führt `migrate --force` aus,
  aber keinen Seeder).

## Bereits vorhandene Routen / Schalter, auf die sich der Installer stützt

- `GET /up` (Laravel-Health-Route in `bootstrap/app.php`) wird für Healthchecks genutzt: Caddy-Container, `install.sh status`,
  Selbsttest nach der nativen Installation. Die Route muss unauthentifiziert und ohne Zugangsschlüssel-Middleware
  (`APP_ACCESS_KEY`) erreichbar bleiben.
- `BACKUP_SCHEDULE_ENABLED` (true/false) wird vom Installer gesetzt.

## Empfohlene Änderungen an der App

> Stand: Punkte 1–6 sind in der App umgesetzt (TRUSTED_PROXIES und APP_TIMEZONE über `config/app.php`, `mjml` in `dependencies`,
> Datenbank-Queue/-Cache mit eigenen Migrationen – Redis ist optional und wird vom Installer nicht mehr eingerichtet,
> `.env.example`, `.gitignore`). Der Web-Setup-Assistent (`/setup`) ist umgesetzt; Registrierung ist nur für angemeldete Admins möglich.

1. **TrustProxies:** in `bootstrap/app.php` `trustProxies(at: env('TRUSTED_PROXIES'), …)` bzw. über Config ergänzen.
   Der Installer schreibt `TRUSTED_PROXIES=*`. (Schema/Host funktionieren dank FastCGI-Parameter `HTTPS` auch ohne;
   die korrekte Client-IP hinter Caddy/nginx erfordert es.)
2. **Zeitzone:** `config/app.php`: `'timezone' => env('APP_TIMEZONE', 'Europe/Berlin')`. Der Installer schreibt `APP_TIMEZONE`.
3. **`mjml` in `dependencies`:** `package.json` führt `mjml` unter `devDependencies`, wird aber zur Laufzeit
   (spatie/mjml-php) benötigt. Das Dockerfile installiert es nach `npm prune --omit=dev` gezielt nach; der native Modus behält
   alle `node_modules`. Sauberer ist, `mjml` nach `dependencies` zu verschieben.
4. **Queue:** Es existiert keine `jobs`-Tabelle (nur `failed_jobs`); der Installer setzt daher `QUEUE_CONNECTION=redis`
   und `CACHE_STORE=redis` (Redis-Passwort über `REDIS_PASSWORD`, Client `predis`). Falls die App später auf die
   Datenbank-Queue umgestellt wird, müssen Installer und `.env`-Vorlage angepasst werden.
5. **`.env.example`:** auf die vom Installer verwendeten Schlüssel aktualisieren (`APP_TIMEZONE`, `SETUP_TOKEN`,
   `TRUSTED_PROXIES`, `REDIS_CLIENT=predis`, `MAIL_MAILER`, `BACKUP_SCHEDULE_ENABLED`); Altbezeichner entfernen.
6. **`.gitignore`:** `install.log`, `/backups`, `.env.bak-*` ergänzen (vom Installer erzeugt).
7. **Veraltete Dateien entfernen** (gehören zur Entmarkung): die alte, nur für lokale Entwicklung gedachte
   `docker-compose.yml` wurde durch den Produktions-Stack ersetzt (Merge-Konflikt möglich → neue Version übernehmen);
   `redis.conf`, `start_appliance.sh`, `start_prod_serv_tasks.sh`, `service_scripts/`, `do_backup`, `restore_backup`, `server.php`
   werden vom Installer nicht benötigt (Ersatz: `deploy/systemd/*`, `./install.sh backup`).
8. **Dateiuploads:** Die Anwendung nutzt `storage/app/public` (`storage:link`). Im Docker-Betrieb liefert Caddy `/storage/*`
   direkt aus dem Volume aus – Uploads sollten daher nicht in `public/` landen.
9. **Laufzeit-Erweiterungen:** Die Images/Pakete enthalten `pdo_mysql mbstring gd zip xml/dom intl bcmath xsl exif gmp curl pcntl`.
   Werden weitere Erweiterungen benötigt (z. B. `imagick`), bitte in `Dockerfile` und `install.sh` (`native_packages`) ergänzen.
