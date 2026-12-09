#!/usr/bin/env bash
set -euo pipefail
root=$(cd -- "$(dirname -- "$0")/../.." && pwd)
temp=$(mktemp -d)
trap 'rm -rf "$temp"' EXIT
cat >"$temp/gh" <<'STUB'
#!/usr/bin/env bash
[[ "$FIXTURE" != error ]] || exit 1
printf '%s' "$FIXTURE"
STUB
chmod +x "$temp/gh"
export PATH="$temp:$PATH" GITHUB_OUTPUT="$temp/out" GITHUB_REPOSITORY=fixture/repo
base=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa
head=bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb
doc='{"filename":"README.md","status":"modified"}'
ignore='{"filename":".gitignore","status":"modified"}'
code='{"filename":"api/routes/web.php","status":"modified"}'
workflow='{"filename":".github/workflows/ci.yml","status":"modified"}'
contract='{"filename":"docs/contracts/users-v1.openapi.yaml","status":"modified"}'
api_response() {
  printf '{"status":"ahead","merge_base_commit":{"sha":"%s"},"files":[%s]}' "$base" "$1"
}
verify() {
  local event=$1 count=$2 expected=$3 expected_browser=${5:-full}
  if [[ "$expected" == true ]]; then expected_browser=none; fi
  export FIXTURE=$4
  : >"$GITHUB_OUTPUT"
  bash "$root/.github/scripts/ci-scope.sh" "$event" "$base" "$head" "$count" >/dev/null
  [[ "$(cat "$GITHUB_OUTPUT")" == "$(printf 'skip_heavy=%s\nbrowser_scope=%s' "$expected" "$expected_browser")" ]] || {
    echo "Unexpected scope for $event, count=$count, expected=$expected: $FIXTURE" >&2
    exit 1
  }
}
verify pull_request 2 true "$(api_response "$doc,$ignore")"
verify push '' true "$(api_response "$doc,$ignore")"
verify pull_request 1 true "$(api_response '{"filename":"docs/new.md","previous_filename":"docs/old.md","status":"renamed"}')"
verify pull_request 1 false "$(api_response '{"filename":"README.md","previous_filename":"api/routes/web.php","status":"renamed"}')"
verify pull_request 1 false "$(api_response '{"filename":"docs/new.md","status":"copied"}')"
verify pull_request 2 false "$(api_response "$doc,$code")"
verify pull_request 1 false "$(api_response "$workflow")"
verify pull_request 1 false "$(api_response "$contract")"
verify pull_request 2 false "$(api_response "$doc")"
verify pull_request 300 false "$(jq -cn --argjson d "$doc" '{files:[range(300)|$d]}')"
verify push '' false "$(jq -cn --argjson d "$doc" --arg base "$base" '{status:"ahead",merge_base_commit:{sha:$base},files:[range(300)|$d]}')"
verify push '' false '{"status":"diverged","files":[{"filename":"README.md","status":"modified"}]}'
verify push '' false '{"status":"ahead","merge_base_commit":{"sha":"other"},"files":[{"filename":"README.md","status":"modified"}]}'
verify push '' false "$(api_response "$code")"
verify pull_request 1 false 'error'
verify push '' false '{}'
account='{"filename":"web/protected/security/recovery-page.tsx","status":"modified"}'
shared='{"filename":"web/shared/ui/button.tsx","status":"modified"}'
verify pull_request 1 false "$(api_response "$account")" account
verify pull_request 2 false "$(api_response "$account,$doc")" account
verify pull_request 2 false "$(api_response "$account,$shared")"
verify pull_request 2 false "$(api_response "$account,$code")"
verify pull_request 2 false "$(api_response "$account,$contract")"
verify pull_request 2 false "$(api_response "$account,$workflow")"
verify push '' false "$(api_response "$account")"
verify pull_request 1 false "$(api_response '{"filename":"web/protected/security/renamed.tsx","previous_filename":"web/protected/security/old.tsx","status":"renamed"}')" account
verify pull_request 1 false "$(api_response '{"filename":"web/protected/security/renamed.tsx","previous_filename":"web/shared/ui/button.tsx","status":"renamed"}')"
verify pull_request 1 false "$(api_response '{"filename":"web/protected/security/renamed.tsx","status":"renamed"}')"
verify pull_request 2 false "$(api_response "$account,$account")"
verify pull_request 1 false "$(api_response '{"filename":"web/protected/security/future-test.cjs","status":"added"}')"
echo "28 CI scope cases passed."
