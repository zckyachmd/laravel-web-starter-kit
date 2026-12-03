#!/usr/bin/env bash
set -euo pipefail

for command in ab curl php; do
    command -v "$command" >/dev/null || {
        printf 'Required command not found: %s\n' "$command" >&2
        exit 2
    }
done

repo_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
port="${BENCH_PORT:-8765}"
tmpdir="$(mktemp -d "${TMPDIR:-/tmp}/m01-04-http.XXXXXX")"
server_pid=""

cleanup() {
    if [[ -n "$server_pid" ]]; then
        pkill -P "$server_pid" 2>/dev/null || true
        kill "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi
    rm -rf "$tmpdir"
}

trap cleanup EXIT
trap 'exit 130' INT TERM

(
    cd "$repo_root"
    env \
        APP_ENV=production \
        APP_DEBUG=false \
        APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')" \
        DB_CONNECTION=sqlite \
        DB_DATABASE=:memory: \
        DB_URL= \
        CACHE_STORE=array \
        SESSION_DRIVER=array \
        QUEUE_CONNECTION=sync \
        php artisan serve --host=127.0.0.1 --port="$port"
) >"$tmpdir/server.log" 2>&1 &
server_pid=$!

url="http://127.0.0.1:$port/"
status=""
server_ready=0
for _ in 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17 18 19 20; do
    status="$(curl --silent --output /dev/null --write-out '%{http_code}' --max-time 1 "$url" || true)"
    if [[ "$status" == 200 ]] && grep -Fq "Server running on [http://127.0.0.1:$port]" "$tmpdir/server.log"; then
        server_ready=1
        break
    fi
    sleep 0.25
done

if [[ "$server_ready" != 1 ]]; then
    cat "$tmpdir/server.log" >&2
    printf 'Expected HTTP 200 from %s, received %s\n' "$url" "${status:-no response}" >&2
    exit 1
fi

printf 'environment=php-artisan-serve app_env=production debug=false db=sqlite-memory cache=array session=array queue=sync\n'
printf 'warmup_requests=1 request_status=%s measured_requests_per_run=1000 repetitions=3\n' "$status"

for concurrency in 1 4; do
    for repeat in 1 2 3; do
        result="$tmpdir/ab-$concurrency-$repeat.txt"
        ab -n 1000 -c "$concurrency" -s 10 "$url" >"$result" 2>&1
        printf 'concurrency=%s repeat=%s\n' "$concurrency" "$repeat"
        awk '/^(Concurrency Level:|Complete requests:|Failed requests:|Non-2xx responses:|Requests per second:|Time per request:)/ || /^[[:space:]]+(50|95|99|100)%/ { print }' "$result"
        completed="$(awk '/^Complete requests:/ { print $3 }' "$result")"
        failed="$(awk '/^Failed requests:/ { print $3 }' "$result")"
        non_2xx="$(awk '/^Non-2xx responses:/ { print $3; found=1 } END { if (!found) print 0 }' "$result")"
        printf 'Non-2xx responses: %s\n' "$non_2xx"
        if [[ "$completed" != 1000 || "$failed" != 0 || "$non_2xx" != 0 ]]; then
            exit 1
        fi
    done
done
