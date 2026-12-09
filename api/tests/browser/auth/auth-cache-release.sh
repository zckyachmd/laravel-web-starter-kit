#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../../.."
if [[ ! -f public/build/manifest.json || -e public/hot ]]; then
    echo 'Build the API assets and stop the local Vite hot server before running this check.' >&2
    exit 1
fi
work=$(mktemp -d "${TMPDIR:-/tmp}/starter-kit-auth-cache.XXXXXX")
pid=''
cleanup() {
    if [[ -n "$pid" ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi
    rm -rf -- "$work"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

export APP_ENV=production APP_DEBUG=false APP_MODE=hybrid APP_REACT_WORKSPACE=true
export APP_URL=http://127.0.0.1 APP_LOCALE=en APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
export APP_CONFIG_CACHE="$work/config.php" APP_ROUTES_CACHE="$work/routes.php" VIEW_COMPILED_PATH="$work/views" LARAVEL_STORAGE_PATH="$work/storage"
export APP_PACKAGES_CACHE="$work/packages.php" APP_SERVICES_CACHE="$work/services.php" APP_EVENTS_CACHE="$work/events.php"
export CACHE_STORE=array DB_CONNECTION=sqlite DB_DATABASE="$work/fixture.sqlite" DB_URL=''
export SESSION_DRIVER=database SESSION_CONNECTION=sqlite SESSION_DOMAIN='' SESSION_SECURE_COOKIE=false QUEUE_CONNECTION=sync MAIL_MAILER=array
export APP_MAINTENANCE_DRIVER=file APP_LANDING_PILOT=false APP_AUTH_FIELDS_PILOT=false APP_AUTH_PRESENTATION_PILOT=false
export AUTH_REGISTRATION=true AUTH_EMAIL_VERIFICATION=true AUTH_TWO_FACTOR=true AUTH_PASSKEYS=true AUTH_PASSWORD_CONFIRMATION=true AUTH_PASSWORD_RESET=true
export FIXTURE_PASSWORD="$(php -r 'echo bin2hex(random_bytes(18));')"
mkdir -p "$VIEW_COMPILED_PATH" "$LARAVEL_STORAGE_PATH/logs"
touch "$DB_DATABASE"
php artisan migrate --force --no-interaction >/dev/null
FIXTURE_RESET="$(php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$owner = \App\Models\User::factory()->unverified()->create([
    'username' => 'cache-fixture', 'email' => 'cache-fixture@example.test', 'password' => getenv('FIXTURE_PASSWORD'),
]);
\App\Models\User::factory()->create([
    'username' => 'confirm-fixture', 'email' => 'confirm-fixture@example.test', 'password' => getenv('FIXTURE_PASSWORD'),
]);
$factor = \App\Models\User::factory()->create([
    'username' => 'factor-fixture', 'email' => 'factor-fixture@example.test', 'password' => getenv('FIXTURE_PASSWORD'),
]);
app(\Laravel\Fortify\Actions\EnableTwoFactorAuthentication::class)($factor);
$factor->forceFill(['two_factor_confirmed_at' => now()])->save();
echo \Illuminate\Support\Facades\Password::broker()->createToken($owner);
PHP
)"
export FIXTURE_RESET

for scenario in hybrid-react hybrid-blade public internal; do
    mode=${scenario%%-*}
    react=true
    [[ "$scenario" != hybrid-blade ]] || react=false
    features=true
    [[ "$mode" != internal ]] || features=false
    APP_MODE="$mode" APP_REACT_WORKSPACE="$react" \
        AUTH_REGISTRATION="$features" AUTH_PASSWORD_RESET="$features" AUTH_EMAIL_VERIFICATION="$features" AUTH_TWO_FACTOR="$features" AUTH_PASSKEYS="$features" AUTH_PASSWORD_CONFIRMATION="$features" \
        php artisan config:cache >/dev/null
    php artisan route:cache >/dev/null
    APP_MODE=invalid php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $compiled = $app["router"]->getRoutes() instanceof \Illuminate\Routing\CompiledRouteCollection;
        exit($app->configurationIsCached() && $app->routesAreCached() && $compiled ? 0 : 1);
    '

    # Conflicting process defaults prove requests use the rebuilt caches, not an uncached boot.
    APP_MODE=invalid APP_REACT_WORKSPACE=invalid php -S 127.0.0.1:0 -t public >"$work/server.log" 2>&1 &
    pid=$!
    port=''
    for ((i=0; i<80; i++)); do
        port="$(sed -nE 's/.*Development Server \(http:\/\/127\.0\.0\.1:([0-9]+)\) started.*/\1/p' "$work/server.log" | head -1)"
        [[ -z "$port" ]] || break
        kill -0 "$pid" 2>/dev/null
        sleep .05
    done
    [[ -n "$port" ]] || { cat "$work/server.log" >&2; exit 1; }
    node tests/browser/auth/auth-cache-release.cjs "http://127.0.0.1:$port" "$scenario"
    kill "$pid" 2>/dev/null || true
    wait "$pid" 2>/dev/null || true
    pid=''
done
