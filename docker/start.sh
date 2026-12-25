#!/bin/sh
# Wait for the database before migrating: a free-tier DB can take a while to wake up,
# and a failed migrate must not keep the site down.
tries=0
until php artisan migrate --force; do
  tries=$((tries + 1))
  if [ "$tries" -ge 10 ]; then
    echo "migrate still failing after $tries tries; starting the server anyway" >&2
    break
  fi
  echo "database not ready (try $tries), retrying in 6s" >&2
  sleep 6
done
php artisan config:cache
php artisan route:cache
php artisan view:cache
# Several workers so live-room polling never blocks other requests.
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-8}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
