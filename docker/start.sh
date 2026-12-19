#!/usr/bin/env sh
set -eu

if [ "${DB_CONNECTION:-}" = "sqlite" ] && [ "${DB_DATABASE:-}" = "/tmp/carolina-preview.sqlite" ]; then
    touch "$DB_DATABASE"
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
else
    # Apply required additive migrations without running unrelated pending schema changes.
    php artisan migrate --force --path=database/migrations/2026_12_08_000001_create_admin_notification_reads.php
    php artisan migrate --force --path=database/migrations/2026_12_11_000001_create_carol_action_reviews_table.php
    php artisan migrate --force --path=database/migrations/2026_12_19_000001_track_damage_quantities.php
    php artisan migrate --force --path=database/migrations/2026_12_19_000002_link_damage_receipts.php
fi

if [ "${RUN_INITIAL_SEED:-false}" = "true" ]; then
    php artisan db:seed --class=HostedSetupSeeder --force
fi

php artisan config:cache
php artisan storage:link --relative --force >/dev/null 2>&1 || true
# Keep mail delivery outside the HTTP request. Failed messages are retried and
# retained in failed_jobs for inspection instead of blocking receipt rendering.
if [ "${RUN_BACKGROUND_JOBS:-true}" = "true" ]; then
    php artisan queue:work database --queue=mail --sleep=3 --tries=3 --backoff=30 --timeout=45 &
    MAIL_WORKER_PID=$!
    php artisan schedule:work --no-interaction &
    SCHEDULER_PID=$!
fi
# Keep a slow HTTP request from monopolizing the only listener worker.
# Render runs this container on Linux, where PHP supports multiple CLI workers.
PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-3}" php -S 0.0.0.0:"${PORT:-8000}" -t public docker/router.php &
WEB_SERVER_PID=$!
trap 'kill "${MAIL_WORKER_PID:-$WEB_SERVER_PID}" "${SCHEDULER_PID:-$WEB_SERVER_PID}" "$WEB_SERVER_PID" 2>/dev/null || true' EXIT TERM INT
wait "$WEB_SERVER_PID"
