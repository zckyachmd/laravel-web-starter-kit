#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../../.."
if [[ ! -f public/build/manifest.json || -e public/hot ]]; then
    echo 'Build the API assets and stop the Vite hot server before this disposable test.' >&2
    exit 1
fi
work=$(mktemp -d "${TMPDIR:-/tmp}/starter-kit-login-bridge.XXXXXX")
pid=''
cleanup() {
    if [[ -n "$pid" ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi
    rm -rf -- "$work"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

export LOGIN_SSR_TEST_ARTIFACTS="$work/artifacts"
export APP_ENV=production APP_DEBUG=false APP_MODE=hybrid APP_REACT_WORKSPACE=true APP_URL=http://127.0.0.1
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')" APP_LOCALE=en
export APP_CONFIG_CACHE="$work/config.php" APP_ROUTES_CACHE="$work/routes.php" VIEW_COMPILED_PATH="$work/views" LARAVEL_STORAGE_PATH="$work/storage"
export APP_PACKAGES_CACHE="$work/packages.php" APP_SERVICES_CACHE="$work/services.php" APP_EVENTS_CACHE="$work/events.php"
export CACHE_STORE=array DB_CONNECTION=sqlite DB_DATABASE="$work/fixture.sqlite" DB_URL=''
export SESSION_DRIVER=database SESSION_CONNECTION=sqlite SESSION_DOMAIN='' SESSION_SECURE_COOKIE=false QUEUE_CONNECTION=sync MAIL_MAILER=array
export APP_MAINTENANCE_DRIVER=file APP_AUTH_FIELDS_PILOT=false APP_AUTH_PRESENTATION_PILOT=false
export AUTH_REGISTRATION=false AUTH_EMAIL_VERIFICATION=false AUTH_TWO_FACTOR=false AUTH_PASSKEYS=false AUTH_PASSWORD_RESET=false AUTH_PASSWORD_CONFIRMATION=true
export FIXTURE_PASSWORD="$(php -r 'echo bin2hex(random_bytes(18));')"
mkdir -p "$LOGIN_SSR_TEST_ARTIFACTS" "$VIEW_COMPILED_PATH" "$LARAVEL_STORAGE_PATH/logs"
node ../web/scripts/check-login-entry-ssr.mjs
touch "$DB_DATABASE"
php artisan migrate --force --no-interaction >/dev/null
php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (['en', 'id'] as $locale) {
    \App\Models\User::factory()->create([
        'username' => 'login-bridge-'.$locale,
        'email' => 'login-bridge-'.$locale.'@example.test',
        'password' => getenv('FIXTURE_PASSWORD'),
    ]);
}
PHP
# The binder must refuse foreign or different-path hrefs instead of publishing arbitrary presenter URLs.
php <<'PHP'
<?php
require 'tests/browser/auth/login-ssr-bridge-router.php';
$origin = 'http://127.0.0.1:8888';
$document = \Dom\HTMLDocument::createFromString('<a href="/forgot-password">native fixture</a>', LIBXML_NOERROR, 'UTF-8');
$anchor = $document->querySelector('a');
foreach (['https://other.example/forgot-password', $origin.'/register', '//other.example/forgot-password'] as $url) {
    if (bindLoginBridgeLink($anchor, ['url' => $url, 'label' => 'unsafe fixture'], $origin, '/forgot-password')) {
        exit(1);
    }
}
if ($anchor->getAttribute('href') !== '/forgot-password' || $anchor->textContent !== 'native fixture') {
    exit(1);
}
PHP

for enabled in false true; do
    export AUTH_REGISTRATION="$enabled" AUTH_PASSWORD_RESET="$enabled" AUTH_PASSKEYS="$enabled"
    php artisan config:cache >/dev/null
    php artisan route:cache >/dev/null
    if [[ "$enabled" == true ]]; then
        for locale in en id; do
            token="$(BRIDGE_LOCALE="$locale" php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$email = 'login-bridge-'.getenv('BRIDGE_LOCALE').'@example.test';
echo \Illuminate\Support\Facades\Password::broker()->createToken(\App\Models\User::where('email', $email)->firstOrFail());
PHP
)"
            export "BRIDGE_RESET_$locale=$token"
        done
    fi

    APP_MODE=invalid APP_REACT_WORKSPACE=invalid php -S 127.0.0.1:0 -t public tests/browser/auth/login-ssr-bridge-router.php >"$work/server.log" 2>&1 &
    pid=$!
    port=''
    for ((i=0; i<80; i++)); do
        port="$(sed -nE 's/.*Development Server \(http:\/\/127\.0\.0\.1:([0-9]+)\) started.*/\1/p' "$work/server.log" | head -1)"
        [[ -z "$port" ]] || break
        kill -0 "$pid" 2>/dev/null
        sleep .05
    done
    [[ -n "$port" ]] || { echo 'Disposable bridge server did not start.' >&2; exit 1; }
    node tests/browser/auth/login-ssr-bridge.cjs "http://127.0.0.1:$port" "$enabled"
    kill "$pid" 2>/dev/null || true
    wait "$pid" 2>/dev/null || true
    pid=''
done
