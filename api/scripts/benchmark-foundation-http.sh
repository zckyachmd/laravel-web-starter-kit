#!/usr/bin/env bash
set -euo pipefail

for command in ab curl php; do
    command -v "$command" >/dev/null || {
        printf 'Required command not found: %s\n' "$command" >&2
        exit 2
    }
done

case "$OSTYPE" in
    darwin*) port_inspector=lsof ;;
    linux*) port_inspector=ss ;;
    *) printf 'Unsupported benchmark host: %s\n' "$OSTYPE" >&2; exit 2 ;;
esac
command -v "$port_inspector" >/dev/null || {
    printf 'Required command not found: %s\n' "$port_inspector" >&2
    exit 2
}

repo_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
port="${BENCH_PORT:-8765}"
requests="${BENCH_REQUESTS:-1000}"
if [[ ! "$port" =~ ^[0-9]{1,5}$ ]] || ((10#$port < 1 || 10#$port > 65535)); then
    printf 'BENCH_PORT must be a TCP port from 1 to 65535.\n' >&2
    exit 2
fi
if [[ ! "$requests" =~ ^[1-9][0-9]{0,5}$ ]]; then
    printf 'BENCH_REQUESTS must be a number from 1 to 999999.\n' >&2
    exit 2
fi
# shellcheck disable=SC2016
if ! php -r '$listener = @stream_socket_server("tcp://127.0.0.1:".$argv[1]); if (! is_resource($listener)) { fwrite(STDERR, "Benchmark port is unavailable.\n"); exit(1); } fclose($listener);' "$port"; then
    exit 2
fi

tmpdir="$(mktemp -d "${TMPDIR:-/tmp}/m01-04-http.XXXXXX")"
server_pid=""

cleanup() {
    if [[ -n "$server_pid" ]]; then
        kill -TERM "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi
    rm -rf "$tmpdir"
}

trap cleanup EXIT
trap 'exit 130' INT TERM

benchmark_environment=(
    APP_ENV=production
    APP_DEBUG=false
    LOG_CHANNEL=stderr
    LOG_DEPRECATIONS_CHANNEL=stderr
    LOG_LEVEL=warning
    'LOG_STDERR_FORMATTER=Monolog\Formatter\JsonFormatter'
    DB_CONNECTION=sqlite
    DB_DATABASE=:memory:
    CACHE_STORE=array
    SESSION_DRIVER=array
    QUEUE_CONNECTION=sync
)

run_isolated() {
    env "${benchmark_environment[@]}" "$@"
}

fail_server_start() {
    cat "$tmpdir/server.log" >&2
    printf '%s\n' "$1" >&2
    exit 1
}

fail_if_server_exited() {
    wait "$server_pid" 2>/dev/null || true
    if grep -Fq 'Failed to listen on' "$tmpdir/server.log"; then
        fail_server_start "Artisan could not bind the benchmark port $port."
    fi
    fail_server_start "$1"
}

port_listener_pids() {
    if [[ "$OSTYPE" == darwin* ]]; then
        lsof -nP -t -iTCP:"$port" -sTCP:LISTEN 2>/dev/null | sort -u || true
    else
        local listener_rows
        local row
        local remaining
        local all_pids=""
        local -a row_pids=()

        listener_rows="$(ss -H -ltnp "sport = :$port" 2>/dev/null)" || return 1
        [[ -n "$listener_rows" ]] || return 1

        while IFS= read -r row; do
            [[ -n "$row" ]] || return 1
            remaining="$row"
            row_pids=()
            while [[ "$remaining" == *pid=* ]]; do
                remaining="${remaining#*pid=}"
                [[ "$remaining" =~ ^([0-9]+)(,|\)|[[:space:]]|$) ]] || return 1
                row_pids+=("${BASH_REMATCH[1]}")
                remaining="${remaining#"${BASH_REMATCH[1]}"}"
            done
            [[ "${#row_pids[@]}" -eq 1 ]] || return 1
            all_pids+="${row_pids[0]}"$'\n'
        done <<< "$listener_rows"

        printf '%s' "$all_pids" | sort -u
    fi
}

is_server_process_or_child() {
    local candidate="$1"
    local parent

    while [[ "$candidate" =~ ^[0-9]+$ ]] && ((candidate > 1)); do
        [[ "$candidate" == "$server_pid" ]] && return 0
        parent="$(ps -o ppid= -p "$candidate" 2>/dev/null | tr -d '[:space:]')"
        [[ "$parent" =~ ^[0-9]+$ ]] || return 1
        candidate="$parent"
    done

    return 1
}

server_owns_port() {
    local listener_pids
    local listener_pid
    local count=0

    listener_pids="$(port_listener_pids)"
    [[ -n "$listener_pids" ]] || return 1

    while IFS= read -r listener_pid; do
        [[ -n "$listener_pid" ]] || continue
        count=$((count + 1))
        is_server_process_or_child "$listener_pid" || return 1
    done <<< "$listener_pids"

    [[ "$count" -eq 1 ]]
}

(
    cd "$repo_root"
    run_isolated php "$repo_root/scripts/benchmark-foundation-request.php"
) >"$tmpdir/runtime-check.json"

(
    cd "$repo_root"
    exec env "${benchmark_environment[@]}" php -d "auto_prepend_file=$repo_root/scripts/benchmark-preflight.php" artisan serve --no-reload --tries=1 --host=127.0.0.1 --port="$port"
) >"$tmpdir/server.log" 2>&1 &
server_pid=$!

url="http://127.0.0.1:$port/"
status=""
server_ready=0
for _ in {1..40}; do
    if grep -Fq 'Failed to listen on' "$tmpdir/server.log"; then
        fail_server_start "Artisan could not bind the benchmark port $port."
    fi
    if grep -Fq "Server running on [http://127.0.0.1:$port]" "$tmpdir/server.log"; then
        if ! kill -0 "$server_pid" 2>/dev/null; then
            fail_if_server_exited "The benchmark server exited immediately after startup."
        fi
        if ! server_owns_port; then
            fail_server_start "The benchmark server does not exclusively own port $port."
        fi
        server_ready=1
        break
    fi
    if ! kill -0 "$server_pid" 2>/dev/null; then
        fail_if_server_exited "The benchmark server exited before startup."
    fi
    sleep 0.1
done

if [[ "$server_ready" != 1 ]]; then
    fail_server_start "Timed out waiting for the benchmark server to start on port $port."
fi

if ! kill -0 "$server_pid" 2>/dev/null; then
    fail_server_start "The benchmark server exited before the warm-up request."
fi
if ! server_owns_port; then
    fail_server_start "The benchmark server no longer owns port $port before the warm-up request."
fi

status="$(curl --silent --output /dev/null --write-out '%{http_code}' --max-time 1 "$url" || true)"
if [[ "$status" != 200 ]]; then
    fail_server_start "Expected HTTP 200 from the started benchmark server, received ${status:-no response}."
fi
if ! kill -0 "$server_pid" 2>/dev/null; then
    fail_server_start "The benchmark server exited after the warm-up request."
fi

printf 'Resolved runtime check: '
cat "$tmpdir/runtime-check.json"
printf 'environment=php-artisan-serve app_env=production debug=false db=sqlite-memory cache=array session=array queue=sync log=stderr app_key=process-random server=--no-reload tries=1\n'
printf 'warmup_requests=1 request_status=%s measured_requests_per_run=%s repetitions=3\n' "$status" "$requests"

for concurrency in 1 4; do
    for repeat in 1 2 3; do
        result="$tmpdir/ab-$concurrency-$repeat.txt"
        if ! kill -0 "$server_pid" 2>/dev/null; then
            fail_server_start "The benchmark server exited before the measured run."
        fi
        if ! server_owns_port; then
            fail_server_start "The benchmark server no longer owns port $port before the measured run."
        fi
        ab -n "$requests" -c "$concurrency" -s 10 "$url" >"$result" 2>&1
        printf 'concurrency=%s repeat=%s\n' "$concurrency" "$repeat"
        awk '/^(Concurrency Level:|Complete requests:|Failed requests:|Non-2xx responses:|Requests per second:|Time per request:)/ || /^[[:space:]]+(50|95|99|100)%/ { print }' "$result"
        completed="$(awk '/^Complete requests:/ { print $3 }' "$result")"
        failed="$(awk '/^Failed requests:/ { print $3 }' "$result")"
        non_2xx="$(awk '/^Non-2xx responses:/ { print $3; found=1 } END { if (!found) print 0 }' "$result")"
        printf 'Non-2xx responses: %s\n' "$non_2xx"
        if [[ "$completed" != "$requests" || "$failed" != 0 || "$non_2xx" != 0 ]]; then
            exit 1
        fi
        if ! kill -0 "$server_pid" 2>/dev/null; then
            fail_server_start "The benchmark server exited during the measured run."
        fi
        if ! server_owns_port; then
            fail_server_start "The benchmark server no longer owns port $port after the measured run."
        fi
    done
done
