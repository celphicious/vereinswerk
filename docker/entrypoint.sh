#!/bin/sh
# Vereinswerk – Container-Entrypoint
# Rollen (CONTAINER_ROLE): app (php-fpm, Standard) | queue | scheduler
set -eu

ROLE="${CONTAINER_ROLE:-app}"
cd /var/www/html

log() { printf '[vereinswerk:%s] %s\n' "$ROLE" "$*"; }

wait_for_db() {
    log "Warte auf Datenbank ${DB_HOST:-db}:${DB_PORT:-3306} ..."
    tries=0
    until php -r '
        try {
            new PDO(
                "mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"),
                getenv("DB_USERNAME"), getenv("DB_PASSWORD"),
                [PDO::ATTR_TIMEOUT => 3]
            );
        } catch (Throwable $e) { exit(1); }
    ' 2>/dev/null; do
        tries=$((tries + 1))
        if [ "$tries" -ge 60 ]; then
            log "Datenbank nach 60 Versuchen nicht erreichbar – Abbruch."
            exit 1
        fi
        sleep 2
    done
    log "Datenbank erreichbar."
}

prepare_dirs() {
    mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
             storage/framework/views storage/logs storage/backups bootstrap/cache
}

case "$ROLE" in
    app)
        prepare_dirs
        wait_for_db
        if [ -z "${APP_KEY:-}" ]; then
            log "APP_KEY fehlt – bitte in .env setzen (php artisan key:generate --show)."
            exit 1
        fi
        log "Migrationen ..."
        php artisan migrate --force
        php artisan storage:link --force >/dev/null 2>&1 || true
        php artisan config:cache
        php artisan route:cache || log "route:cache übersprungen (Routen nicht cachebar)."
        php artisan view:cache || true
        touch /tmp/vw-ready
        log "Bereit."
        if [ "$#" -eq 0 ]; then set -- php-fpm; fi
        exec "$@"
        ;;
    queue)
        prepare_dirs
        wait_for_db
        php artisan config:cache
        log "Starte Queue-Worker."
        exec php artisan queue:work --sleep=3 --timeout=300 --tries=1 --max-time=3600
        ;;
    scheduler)
        prepare_dirs
        wait_for_db
        php artisan config:cache
        log "Starte Scheduler."
        while true; do
            php artisan schedule:run --no-interaction || true
            sleep 60
        done
        ;;
    *)
        log "Unbekannte CONTAINER_ROLE '$ROLE' (erlaubt: app, queue, scheduler)."
        exit 1
        ;;
esac
