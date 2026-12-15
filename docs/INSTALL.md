# Installation

Vereinswerk lässt sich auf zwei Wegen betreiben. Der geführte Installer `install.sh` erledigt beides
interaktiv – Du musst nur Fragen beantworten.

| | **Docker** (empfohlen) | **Linux-Server nativ** |
|---|---|---|
| Geeignet für | Fast jedes System (Linux, macOS, Windows/WSL) | Eigener Server mit Debian 12, Ubuntu 22.04 oder 24.04 |
| Installiert | Container: PHP-FPM, Caddy, MariaDB, Queue, Scheduler | nginx, PHP 8.2/8.3, MariaDB, Node 20, Composer, systemd-Dienste |
| HTTPS | automatisch über Caddy (Let's Encrypt) | optional über certbot |
| Updates | `./install.sh update` | `sudo ./install.sh update` |

Mindestanforderung: 2 GB RAM (Frontend-Build), ca. 5 GB freier Speicher.

## Schnellstart

```bash
git clone https://github.com/celphicious/vereinswerk.git && cd vereinswerk && ./install.sh
```

Oder ohne vorheriges Klonen (der Installer lädt den Code selbst):

```bash
curl -fsSL https://raw.githubusercontent.com/celphicious/vereinswerk/main/install.sh | bash
```

> Tipp: Lade das Skript im Zweifel zuerst herunter und lies es durch, bevor Du es ausführst.

Der Installer führt durch sechs Schritte:

1. **Systemprüfung** – Betriebssystem, RAM, Speicher, Ports 80/443, vorhandene Installation
2. **Installationsart** – Docker oder nativ (Auswahl mit ↑/↓ und Enter)
3. **Zugriff & Adresse** – lokal (`http://localhost:PORT`) oder eigene Domain mit HTTPS
4. **Einstellungen** – Zeitzone, automatische Datensicherung, (nativ) Verzeichnis und Datenbank
5. **Zusammenfassung** – Du bestätigst, bevor etwas verändert wird
6. **Installation** – mit Fortschrittsanzeige; alle Ausgaben landen in `install.log`

Am Ende zeigt der Installer einen **Setup-Link** (`https://…/setup?token=…`). Dort legst Du im Browser
Vereinsdaten, Administrator-Konto, Farben und Logo fest. Der Link enthält ein Geheimnis
(`SETUP_TOKEN` in der `.env`) – gib ihn nicht weiter.

Mit `./install.sh --dry-run` kannst Du alles durchspielen, ohne dass etwas verändert wird.

## Modus 1: Docker

Voraussetzungen: Docker Engine (oder Docker Desktop) mit Compose v2. Fehlt Docker auf Linux, bietet der
Installer nach Rückfrage die Installation über das offizielle Skript `get.docker.com` an.

**Lokal ausprobieren:** Wähle „Nur lokal“ und einen Port (Vorgabe 8080) – danach ist Vereinswerk unter
`http://localhost:8080` erreichbar.

**Eigene Domain mit HTTPS:** Die Domain muss per DNS (A/AAAA-Eintrag) auf den Server zeigen, die Ports
80 und 443 müssen erreichbar sein. Caddy holt und erneuert das Zertifikat automatisch.

Was der Installer erzeugt:

- `.env` mit zufälligem `APP_KEY`, Datenbank-Passwörtern und `SETUP_TOKEN` (Rechte 600)
- Container: `app` (PHP-FPM, führt beim Start die Migrationen aus), `queue`, `scheduler`, `web` (Caddy),
  `db` (MariaDB 11)
- Benannte Volumes: `db_data`, `storage` (Uploads, Dokumente, Logs), `caddy_data`

Nützliche Befehle (im Projektverzeichnis):

```bash
docker compose ps                      # Zustand
docker compose logs -f app queue       # Logs
docker compose exec app php artisan …  # artisan-Befehle
docker compose restart                 # Neustart
docker compose down                    # Stoppen (Daten bleiben erhalten)
```

## Modus 2: Linux-Server nativ

Unterstützt: Debian 12, Ubuntu 22.04, Ubuntu 24.04. Als root oder mit sudo starten:

```bash
sudo ./install.sh
```

Der Installer

- installiert PHP (8.2; auf Ubuntu 22.04 über das PPA `ondrej/php`, auf Ubuntu 24.04 8.3), MariaDB, nginx,
  Composer und Node.js 20 (NodeSource),
- legt Datenbank und Benutzer an,
- kopiert den Code nach `/var/www/vereinswerk` (oder klont ihn aus einem Git-Repository),
- führt `composer install --no-dev`, `npm ci && npm run build`, Migrationen und Caches aus,
- richtet den nginx-vHost (`deploy/nginx/vereinswerk.conf`) ein, auf Wunsch HTTPS mit certbot,
- richtet systemd-Dienste ein: `vereinswerk-queue.service` (Queue-Worker) und
  `vereinswerk-scheduler.timer` (minütlich `schedule:run`),
- richtet optional Logrotate ein und öffnet die Ports in `ufw`, falls aktiv.

```bash
systemctl status vereinswerk-queue vereinswerk-scheduler.timer
journalctl -u vereinswerk-queue -f
tail -f /var/www/vereinswerk/storage/logs/laravel.log
```

## Nicht-interaktiv (CI, Automatisierung)

```bash
# Docker, nur lokal
./install.sh --unattended --mode docker --domain localhost --port 8080

# Docker mit Domain und HTTPS
./install.sh --unattended --mode docker --domain verein.example.org --email admin@example.org

# Nativ
sudo ./install.sh --unattended --mode native --domain verein.example.org \
     --email admin@example.org --certbot --logrotate --source copy
```

Alle Optionen: `./install.sh --help`. Statt Flags funktionieren Umgebungsvariablen (`VW_MODE`, `VW_DOMAIN`,
`VW_EMAIL`, `VW_PORT`, `VW_TZ`, `VW_BACKUPS`, `VW_INSTALL_DIR`, `VW_REPO`, `VW_BRANCH`, …). Eine vorhandene
`.env` bleibt standardmäßig erhalten (`--force-env` überschreibt sie nach Sicherung als `.env.bak-…`).

## Update

```bash
./install.sh update          # Docker
sudo ./install.sh update     # nativ
```

Der Installer bietet zuerst eine Datensicherung an, holt den neuen Code (`git pull`), baut neu,
führt Migrationen aus, aktualisiert die Caches und startet Queue-Worker bzw. Container neu.
Im nativen Modus ist die Anwendung währenddessen im Wartungsmodus. Zustand prüfen: `./install.sh status`.

## Datensicherung und Wiederherstellung

```bash
./install.sh backup
```

legt im Unterordner `backups/` ab: `db-ZEITSTEMPEL.sql.gz` (Datenbank), `storage-ZEITSTEMPEL.tar.gz`
(hochgeladene Dateien) und `env-ZEITSTEMPEL` (Konfiguration mit `APP_KEY` – ohne ihn sind verschlüsselte
Daten unlesbar). Kopiere die Sicherungen zusätzlich auf einen anderen Speicher.

Zusätzlich kann die Anwendung selbst täglich sichern (`BACKUP_SCHEDULE_ENABLED=true` in der `.env`,
um 01:30 Uhr über spatie/laravel-backup).

**Wiederherstellen (Docker):**

```bash
cp backups/env-ZEITSTEMPEL .env
docker compose up -d db
gunzip -c backups/db-ZEITSTEMPEL.sql.gz | docker compose exec -T db sh -c 'exec mariadb -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'
docker compose up -d
docker compose exec -T app tar -xzf - -C /var/www/html/storage < backups/storage-ZEITSTEMPEL.tar.gz
```

**Wiederherstellen (nativ):**

```bash
cd /var/www/vereinswerk
cp backups/env-ZEITSTEMPEL .env && chown www-data:www-data .env
gunzip -c backups/db-ZEITSTEMPEL.sql.gz | mariadb -u DB_BENUTZER -p DB_NAME
tar -xzf backups/storage-ZEITSTEMPEL.tar.gz -C storage && chown -R www-data:www-data storage
sudo -u www-data php artisan config:cache && sudo systemctl restart vereinswerk-queue
```

## Fehlerbehebung

| Symptom | Lösung |
|---|---|
| Installer bricht ab | Die letzten Zeilen werden angezeigt; alles Weitere steht in `install.log`. Ursache beheben und `./install.sh` erneut starten – der Ablauf ist wiederholbar. |
| „Docker-Daemon läuft nicht“ | Linux: `sudo systemctl start docker`; Zugriff ohne sudo: `sudo usermod -aG docker $USER` und neu anmelden. macOS/Windows: Docker Desktop starten. |
| Port 80/443 belegt | Anderen Webserver stoppen oder im Docker-Modus „Nur lokal“ mit freiem Port wählen und einen eigenen Reverse-Proxy davorsetzen. |
| HTTPS-Zertifikat schlägt fehl | DNS-Eintrag prüfen (`dig +short verein.example.org`), Ports 80/443 von außen erreichbar? Logs: `docker compose logs web` bzw. `/var/log/letsencrypt/`. |
| Weiße Seite / Fehler 500 | `docker compose logs app` bzw. `storage/logs/laravel.log`; prüfen, ob `APP_KEY` in der `.env` gesetzt ist. |
| Build bricht mit „Killed“ ab | Zu wenig Arbeitsspeicher. Swap anlegen (`fallocate -l 2G /swapfile …`) oder größere Maschine nutzen. |
| E-Mails/PDF-Rechnungen werden nicht erzeugt | Queue-Worker prüfen: `docker compose logs queue` bzw. `systemctl status vereinswerk-queue`. |
| Mails mit Design (MJML) schlagen fehl | Node.js und `node_modules/.bin/mjml` müssen vorhanden sein (im Docker-Image und beim nativen Modus enthalten). |
| Setup-Link vergessen | `grep SETUP_TOKEN .env` im Installationsverzeichnis. |

## Manuelle Installation (ohne Skript)

Voraussetzungen: PHP ≥ 8.2 mit den Erweiterungen `pdo_mysql mbstring gd zip xml dom intl bcmath xsl curl gmp`,
MariaDB/MySQL, Composer 2, Node.js 20, ein Webserver (nginx/Apache) mit Document-Root `public/`.

```bash
git clone https://github.com/celphicious/vereinswerk.git /var/www/vereinswerk && cd /var/www/vereinswerk
composer install --no-dev --optimize-autoloader
npm ci && npm run build            # node_modules bleiben bestehen: MJML wird zur Laufzeit benötigt
cp .env.example .env && php artisan key:generate
# .env anpassen: APP_ENV=production, APP_DEBUG=false, APP_URL, DB_*, APP_TIMEZONE,
#                CACHE_STORE=database, QUEUE_CONNECTION=database, SETUP_TOKEN=<32 Zeichen>
php artisan migrate --force
php artisan storage:link
chown -R www-data:www-data storage bootstrap/cache
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Dazu:

- Queue und Cache liegen standardmäßig in der Datenbank (Tabellen `jobs`/`cache`, per Migration angelegt). Redis ist
  optional: `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis` und `REDIS_*` setzen (Paket `predis` ist enthalten).
- Queue-Worker dauerhaft laufen lassen: `php artisan queue:work --sleep=3 --timeout=300 --tries=1`
  (Vorlage: `deploy/systemd/vereinswerk-queue.service`)
- Scheduler jede Minute: Cron `* * * * * cd /var/www/vereinswerk && php artisan schedule:run >> /dev/null 2>&1`
  (oder `deploy/systemd/vereinswerk-scheduler.timer`)
- nginx-Vorlage: `deploy/nginx/vereinswerk.conf` (Platzhalter `__DOMAIN__`, `__ROOT__`, `__PHP_SOCK__` ersetzen)
- Anschließend `https://DEINE-DOMAIN/setup?token=<SETUP_TOKEN>` im Browser öffnen.
