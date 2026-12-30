#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
# Hard gate: this script is only for a disposable database.
: "${DB_NAME:?Set DB_NAME to almutqon_migration_test}"
: "${DB_USER:?Set DB_USER}"
: "${DB_PASS:?Set DB_PASS}"
if [[ "$DB_NAME" != almutqon_migration_test || "${APP_ENV:-}" != testing ]]; then
  echo "Refusing: use APP_ENV=testing and DB_NAME=almutqon_migration_test" >&2
  exit 1
fi
export DB_DATABASE="$DB_NAME" DB_USERNAME="$DB_USER" DB_PASSWORD="$DB_PASS"
export DB_HOST="${DB_HOST:-127.0.0.1}" DB_PORT="${DB_PORT:-5432}"
export APP_DEBUG=false CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync
php database/migrate.php
php tests/identitas.php
php tests/identitas-concurrency.php
find modern -path modern/vendor -prune -o -type f -name '*.php' -print0 | xargs -0 -n1 php -l
(
  cd modern
  composer validate --no-check-publish
  composer install --no-interaction --prefer-dist
  export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
  export SESSION_SECURE_COOKIE=false
  php artisan config:clear
  php artisan route:list
  composer test
)
