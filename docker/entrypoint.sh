#!/bin/sh
# Same image, one role per container: migrate | web | queue | reverb | scheduler
# or "all": everything in one container (hosts with a single service, e.g. Render's free plan).
set -e
cd /app

role="${1:-${CONTAINER_ROLE:-web}}"

mkdir -p storage/app/public storage/app/private storage/logs \
    storage/framework/cache/data storage/framework/sessions storage/framework/views

# Managed MySQL (Aiven, TiDB…) requires TLS: its CA certificate can be given as text.
if [ -n "$DB_SSL_CA_PEM" ]; then
    printf '%s\n' "$DB_SSL_CA_PEM" > /tmp/db-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/db-ca.pem
fi

php docker/db.php wait

migrate() {
    if php docker/db.php fresh; then fresh=1; else fresh=0; fi
    BROADCAST_CONNECTION=null php artisan migrate --force
    if [ "$fresh" = 1 ] && [ "${SEED_DEMO:-false}" = "true" ]; then
        echo "Empty database: seeding demo content."
        BROADCAST_CONNECTION=null php artisan db:seed --force
    fi
}

# Restarts a background process if it stops (used by the "all" role).
keep_running() {
    while true; do "$@" || true; sleep 2; done
}

if [ "$role" = "migrate" ]; then
    migrate
    exit 0
fi

if [ "$role" = "all" ]; then
    migrate
fi

php artisan optimize

case "$role" in
    web|all)
        [ -e public/storage ] || php artisan storage:link
        php artisan filament:optimize
        if [ "$role" = "all" ]; then
            # The host may have slept through midnight: start from today's batches.
            BROADCAST_CONNECTION=null php artisan oven:reset-stock
            BROADCAST_CONNECTION=null php artisan oven:demo-tick
            keep_running php artisan reverb:start --host=127.0.0.1 --port=8080 &
            keep_running php artisan queue:work --sleep=3 --tries=3 --max-time=3600 &
            keep_running php artisan schedule:work &
        fi
        exec frankenphp run --config /app/docker/Caddyfile
        ;;
    queue)
        exec php artisan queue:work --sleep=3 --tries=3 --max-time=3600
        ;;
    reverb)
        exec php artisan reverb:start --host=0.0.0.0 --port=8080
        ;;
    scheduler)
        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
