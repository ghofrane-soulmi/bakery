#!/bin/sh
# Same image, one role per container: migrate | web | queue | reverb | scheduler
set -e
cd /app

mkdir -p storage/app/public storage/app/private storage/logs \
    storage/framework/cache/data storage/framework/sessions storage/framework/views

php docker/db.php wait

if [ "$1" = "migrate" ]; then
    if php docker/db.php fresh; then fresh=1; else fresh=0; fi
    BROADCAST_CONNECTION=null php artisan migrate --force
    if [ "$fresh" = 1 ] && [ "${SEED_DEMO:-false}" = "true" ]; then
        echo "Empty database: seeding demo content."
        BROADCAST_CONNECTION=null php artisan db:seed --force
    fi
    exit 0
fi

php artisan optimize

case "$1" in
    web)
        [ -e public/storage ] || php artisan storage:link
        php artisan filament:optimize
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
