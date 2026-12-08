#!/usr/bin/env bash
set -euo pipefail
scanner=$(cd "$(dirname "$0")/../.." && pwd)/.github/scripts/secret-scan.sh
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
cd "$work"
git init -q --initial-branch=main repo
cd repo
git config user.name Fixture
git config user.email fixture@example.invalid
cat > "$work/gitleaks.toml" <<'CONFIG'
[extend]
useDefault = false
[[rules]]
id = "synthetic"
description = "Synthetic marker"
regex = '''SYNTHETIC_TOKEN_[A-Z]{12}'''
CONFIG
export GITLEAKS_CONFIG="$work/gitleaks.toml"
echo base > file
git add file && git commit -qm base
base=$(git rev-parse HEAD)
if ! "$scanner" push "$base" "$base" > /dev/null 2>&1; then
    echo 'Empty clean range failed' >&2; exit 1
fi
git checkout -qb side
echo SYNTHETIC_TOKEN_ABCDEFGHIJKL > side
git add side && git commit -qm side
side=$(git rev-parse HEAD)
git rm -q side && git commit -qm cleanup
git checkout -q main
echo main > file && git commit -qam main
git merge -q --no-ff side -m merge
head=$(git rev-parse HEAD)
for event in pull_request push; do
    if "$scanner" "$event" "$base" "$head" > "$work/out" 2>&1; then
        echo "Expected synthetic marker detection for $event" >&2; exit 1
    fi
    if ! grep -q "$side" "$work/out"; then
        cat "$work/out" >&2; echo 'Non-first-parent commit was not scanned' >&2; exit 1
    fi
done
git checkout -qb conflict
echo side > file && git commit -qam conflict-side
git checkout -q main
echo main-again > file && git commit -qam conflict-main
if git merge --no-ff conflict -m conflict-merge > /dev/null 2>&1; then
    echo 'Expected synthetic merge conflict' >&2; exit 1
fi
echo SYNTHETIC_TOKEN_MNOPQRSTUVWX > file
git add file && git commit -qm conflict-merge
merge=$(git rev-parse HEAD)
for event in pull_request push; do
    if "$scanner" "$event" "$head" "$merge" > "$work/out" 2>&1; then
        echo "Expected merge-resolution marker for $event" >&2; exit 1
    fi
    if ! grep -q "$merge" "$work/out"; then
        cat "$work/out" >&2; echo 'Merge resolution was not scanned' >&2; exit 1
    fi
done
if "$scanner" push 0000000000000000000000000000000000000000 "$head" > /dev/null 2>&1; then
    echo 'Missing base was accepted' >&2; exit 1
fi
git clone -q --depth 1 "file://$work/repo" "$work/shallow"
cd "$work/shallow"
if "$scanner" push "$base" "$head" > /dev/null 2>&1; then
    echo 'Shallow checkout was accepted' >&2; exit 1
fi
echo 'Synthetic PR/push, side-branch, merge resolution, missing-base and shallow-checkout checks passed.'
