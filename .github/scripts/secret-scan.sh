#!/usr/bin/env bash
set -euo pipefail

if [[ $(git rev-parse --is-shallow-repository) != false ]]; then
    echo 'Secret scanning requires a complete checkout.' >&2
    exit 1
fi

event=$1
base=$2
head=$3
for commit in "$base" "$head"; do
    if [[ ! $commit =~ ^[0-9a-f]{40}$ ]] || ! git cat-file -e "${commit}^{commit}"; then
        echo 'Secret scan base or head is unavailable.' >&2
        exit 1
    fi
done

if [[ $event == pull_request ]]; then
    base=$(git merge-base "$base" "$head")
elif [[ $event != push ]]; then
    echo 'Unsupported secret scan event.' >&2
    exit 1
fi

gitleaks git --redact --no-banner --verbose --log-opts="--diff-merges=first-parent $base..$head" .
