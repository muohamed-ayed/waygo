#!/usr/bin/env bash
# Wait for MySQL, prepare the app, then hand over to the container command.
set -e

: "${DB_HOST:=db}"
: "${DB_PORT:=3306}"

echo "WAYGO: waiting for the database at ${DB_HOST}:${DB_PORT} ..."
for i in $(seq 1 60); do
  if php -r "exit(@fsockopen(getenv('DB_HOST'), (int) getenv('DB_PORT')) ? 0 : 1);"; then
    break
  fi
  sleep 2
done

php artisan config:clear >/dev/null 2>&1 || true
php artisan migrate --force

# Demo data is seeded once, guarded by a marker, so a restart does not duplicate it.
if [ "${WAYGO_SEED_DEMO_ACCOUNTS:-true}" = "true" ] && [ ! -f storage/framework/waygo-docker-seeded ]; then
  php artisan db:seed --force || true
  touch storage/framework/waygo-docker-seeded
fi

php artisan storage:link >/dev/null 2>&1 || true

exec "$@"
