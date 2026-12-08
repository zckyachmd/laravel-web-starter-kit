#!/usr/bin/env bash
set -euo pipefail

fail() {
    printf '%s\n' "$*" >&2
    exit 1
}

usage='Usage: scripts/qa-local.sh quick [--filter PATTERN] | full'
test_args=()
case "${1:-}" in
    quick)
        if [[ $# -ne 1 ]]; then
            [[ $# -eq 3 && $2 == --filter && -n $3 && $3 != -* ]] || fail "$usage"
            test_args=("--filter=$3")
        fi
        ;;
    full) [[ $# -eq 1 ]] || fail "$usage" ;;
    *) fail "$usage" ;;
esac
mode=$1

[[ $EUID -ne 0 ]] || fail 'Run local QA as an unprivileged user.'
cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."

[[ ! -e .env && ! -L .env && ! -e .env.testing && ! -L .env.testing ]] || fail 'Use a separate review checkout without .env or .env.testing; do not remove them from your active checkout.'

[[ -f vendor/autoload.php && -f vendor/bin/phpunit ]] || fail 'Already installed Composer dependencies are required.'
if [[ $mode == full ]]; then
    [[ -f vendor/bin/pint && -f vendor/bin/phpstan ]] || fail 'Pint and PHPStan must already be installed.'
    [[ -x node_modules/.bin/vite && -d ../web/node_modules/react ]] || fail 'Install both api and web Node dependencies before running full QA.'
    command -v npm >/dev/null || fail 'npm must already be installed.'
fi

php_bin=${PHP_BIN:-php}
mysql_dir=${MYSQL_BIN_DIR:-}
[[ -z $mysql_dir || $mysql_dir == /* ]] || fail 'MYSQL_BIN_DIR must be an absolute path.'
[[ $php_bin != -* && ( $php_bin != */* || $php_bin == /* ) ]] || fail 'PHP_BIN must be a command name or an absolute path.'
mysqld=${mysql_dir:+$mysql_dir/}mysqld
mysql=${mysql_dir:+$mysql_dir/}mysql
for binary in "$php_bin" "$mysqld" "$mysql"; do
    command -v "$binary" >/dev/null || fail "Required executable unavailable: $binary"
done
version=$("$mysqld" --no-defaults --version)
[[ $version =~ [[:space:]]Ver[[:space:]]+8\.4\.[0-9]+[[:space:]] && $version != *MariaDB* ]] || fail 'MySQL Server 8.4 is required.'
"$php_bin" -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);' || fail 'PHP must have PDO MySQL enabled.'

umask 077
qa_dir=$(mktemp -d /tmp/starter-kit-qa.XXXXXXXX)
server_pid=
cleanup() {
    if [[ -n $server_pid ]]; then
        kill "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi
    rm -rf -- "$qa_dir"
}
trap cleanup EXIT
trap 'exit 129' HUP
trap 'exit 130' INT
trap 'exit 143' TERM

export DB_CONNECTION=mysql DB_DATABASE=starter_kit_test DB_URL=''
export DB_HOST=localhost DB_PORT=0 DB_SOCKET="$qa_dir/mysql.sock" DB_USERNAME=root DB_PASSWORD=''
export DB_CHARSET=utf8mb4 DB_COLLATION=utf8mb4_unicode_ci DB_FOREIGN_KEYS=true DB_SSLMODE=prefer
export MYSQL_ATTR_SSL_CA='' DB_ENCRYPT=no DB_TRUST_SERVER_CERTIFICATE=false
export DB_CACHE_CONNECTION=mysql DB_CACHE_LOCK_CONNECTION=mysql DB_QUEUE_CONNECTION=mysql SESSION_CONNECTION=mysql
export APP_CONFIG_CACHE="$qa_dir/config.php" APP_ENV=testing APP_DEBUG=false APP_LOCALE=en APP_FALLBACK_LOCALE=en
APP_KEY=$("$php_bin" -r 'echo "base64:".base64_encode(random_bytes(32));')
export APP_KEY

if [[ $mode == full ]]; then
    npm --offline run build
fi

server_args=(--no-defaults --datadir="$qa_dir/data" --tmpdir="$qa_dir"
    --socket="$DB_SOCKET" --pid-file="$qa_dir/mysql.pid" --log-error="$qa_dir/mysql.log"
    --skip-networking --mysqlx=OFF)
"$mysqld" "${server_args[@]}" --initialize-insecure || {
    [[ ! -f "$qa_dir/mysql.log" ]] || cat "$qa_dir/mysql.log" >&2
    fail 'Disposable MySQL initialization failed.'
}
"$mysqld" "${server_args[@]}" &
server_pid=$!

mysql_client=(env -u MYSQL_PWD "$mysql" --no-defaults --no-login-paths
    --protocol=SOCKET --socket="$DB_SOCKET" --user=root --connect-timeout=1)
ready=false
for ((attempt = 0; attempt < 30; attempt++)); do
    kill -0 "$server_pid" 2>/dev/null || break
    if [[ -S $DB_SOCKET ]] && "${mysql_client[@]}" -e 'SELECT 1' >/dev/null 2>&1; then
        ready=true
        break
    fi
    sleep 1
done
if [[ $ready != true ]]; then
    [[ ! -f "$qa_dir/mysql.log" ]] || cat "$qa_dir/mysql.log" >&2
    fail 'Disposable MySQL did not become ready.'
fi
"${mysql_client[@]}" -e 'CREATE DATABASE starter_kit_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'

"$php_bin" -d "pdo_mysql.default_socket=$DB_SOCKET" vendor/bin/phpunit ${test_args[@]+"${test_args[@]}"}
if [[ $mode == full ]]; then
    "$php_bin" vendor/bin/pint --test
    "$php_bin" vendor/bin/phpstan analyse --no-progress --memory-limit=512M
    "$php_bin" scripts/design-system-check.php
fi
