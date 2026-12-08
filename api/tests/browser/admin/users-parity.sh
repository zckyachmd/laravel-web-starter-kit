#!/usr/bin/env bash
# Run only in a separate review checkout, never against an existing installation.
set -euo pipefail
cd "$(dirname "$0")/../../.."

if [[ -e .env || -L .env || -e public/hot || ! -f public/build/manifest.json || ! -f vendor/autoload.php ]]; then
    echo 'Use a separate checkout without api/.env or Vite hot mode. Install Composer dependencies and build assets first.' >&2
    exit 1
fi
php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);' || {
    echo 'PHP pdo_sqlite is required.' >&2
    exit 1
}
node -e 'require.resolve("playwright")'

work="$(mktemp -d)"
output="$(mktemp -d "${TMPDIR:-/tmp}/users-parity.XXXXXX")"
pid=''
rollback_pid=''
cleanup() {
    if [[ -n "$pid" ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi
    if [[ -n "$rollback_pid" ]]; then kill "$rollback_pid" 2>/dev/null || true; wait "$rollback_pid" 2>/dev/null || true; fi
    rm -rf -- "$work"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

port="${USERS_PARITY_PORT:-8189}"
rollback_port="${USERS_PARITY_BLADE_PORT:-8190}"
for candidate in "$port" "$rollback_port"; do
    [[ "$candidate" =~ ^[0-9]{4,5}$ ]] && (( 10#$candidate >= 1024 && 10#$candidate <= 65535 )) || {
        echo 'Parity ports must be between 1024 and 65535.' >&2
        exit 1
    }
done
if [[ "$port" == "$rollback_port" ]]; then
    echo 'React and Blade parity checks require distinct ports.' >&2
    exit 1
fi
export APP_URL="http://127.0.0.1:$port" USERS_PARITY_BLADE_URL="http://127.0.0.1:$rollback_port"
export APP_ENV=local APP_DEBUG=false APP_MODE=hybrid
export DB_CONNECTION=sqlite DB_DATABASE="$work/users.sqlite" DB_URL=''
export SESSION_DRIVER=database SESSION_CONNECTION=sqlite SESSION_SECURE_COOKIE=false CACHE_STORE=array QUEUE_CONNECTION=sync MAIL_MAILER=array
export AUTH_REGISTRATION=false AUTH_EMAIL_VERIFICATION=false AUTH_TWO_FACTOR=false AUTH_PASSKEYS=false
export APP_CONFIG_CACHE="$work/config.php" APP_ROUTES_CACHE="$work/routes.php" VIEW_COMPILED_PATH="$work/views"
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
export USERS_PARITY_PASSWORD="$(php -r 'echo bin2hex(random_bytes(24));')"
export USERS_PARITY_OUTPUT="$output"
mkdir "$VIEW_COMPILED_PATH"
touch "$DB_DATABASE"
php artisan migrate --force --no-interaction
php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
($app->make(\App\Actions\Access\SyncAccessCatalog::class))();
\App\Models\User::factory()->create([
    'name' => 'Parity Reviewer',
    'username' => 'parity-reviewer',
    'email' => 'parity-reviewer@example.test',
    'password' => getenv('USERS_PARITY_PASSWORD'),
])->assignRole(\App\Actions\Access\SyncAccessCatalog::ADMIN);
\App\Models\User::factory()->create([
    'name' => 'Morgan Rivera',
    'username' => 'morgan-rivera',
    'email' => 'morgan.rivera@example.test',
    'password' => getenv('USERS_PARITY_PASSWORD'),
])->assignRole(\App\Actions\Access\SyncAccessCatalog::USER);
PHP

for locale in id en; do
    for origin in "$APP_URL" "$USERS_PARITY_BLADE_URL"; do
        if curl --silent --max-time 1 "$origin/" >/dev/null; then
            echo "Port for $origin is in use. Set USERS_PARITY_PORT and USERS_PARITY_BLADE_PORT to free ports." >&2
            exit 1
        fi
    done
    APP_LOCALE="$locale" APP_REACT_WORKSPACE=true php artisan serve --no-reload --host=127.0.0.1 --port="$port" >"$work/server.log" 2>&1 &
    pid=$!
    APP_LOCALE="$locale" APP_REACT_WORKSPACE=false APP_URL="$USERS_PARITY_BLADE_URL" php artisan serve --no-reload --host=127.0.0.1 --port="$rollback_port" >"$work/rollback.log" 2>&1 &
    rollback_pid=$!
    for origin in "$APP_URL" "$USERS_PARITY_BLADE_URL"; do
        if ! curl --fail --silent --show-error --max-time 2 --retry 12 --retry-connrefused --retry-delay 1 "$origin/login" >/dev/null; then
            cat "$work/server.log" "$work/rollback.log" >&2
            exit 1
        fi
    done
    kill -0 "$pid" "$rollback_pid"
    USERS_PARITY_LOCALE="$locale" node tests/browser/admin/users-parity.cjs
    kill "$pid" "$rollback_pid"
    wait "$pid" "$rollback_pid" 2>/dev/null || true
    pid=''
    rollback_pid=''
done
printf 'Review screenshots and layout measurements in %s\n' "$output"
