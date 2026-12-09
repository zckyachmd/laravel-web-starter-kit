#!/usr/bin/env bash
set -euo pipefail

event=$1 base=$2 head=$3 changed_files=$4
skip_heavy=false

# Compare only exposes up to 300 files; ambiguous results run the full suite.
if [[ "$base" =~ ^[0-9a-f]{40}$ && "$head" =~ ^[0-9a-f]{40}$ ]] &&
   [[ "$event" == push || ( "$event" == pull_request && "$changed_files" =~ ^[1-9][0-9]{0,2}$ ) ]] &&
   comparison=$(gh api "repos/$GITHUB_REPOSITORY/compare/$base...$head?per_page=1") &&
   jq -e --arg base "$base" --arg event "$event" --arg count "$changed_files" '
     def lightweight_path:
       type == "string" and
       (test("^docs/.+[.]md$") or IN("README.md", "CHANGELOG.md", "CONTRIBUTING.md", ".gitignore"));

     (.files | type == "array" and length > 0 and length < 300) and
     (.files | (map(.filename) | unique | length) == length) and
     (if $event == "push" then
        .status == "ahead" and .merge_base_commit.sha == $base
      else
        (.files | length | tostring) == $count
      end) and
     all(.files[];
       (.filename | lightweight_path) and
       (if (.status | IN("renamed", "copied")) then
          (.previous_filename | lightweight_path)
        else
          (.status | IN("added", "modified", "removed")) and .previous_filename == null
        end))
   ' <<< "$comparison" >/dev/null; then
  skip_heavy=true
  echo "Only Markdown documentation or root .gitignore changed; skip heavy jobs."
else
  echo "Run heavy jobs for app changes or an uncertain diff."
fi

echo "skip_heavy=$skip_heavy" >> "$GITHUB_OUTPUT"
