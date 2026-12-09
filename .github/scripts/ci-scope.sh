#!/usr/bin/env bash
set -euo pipefail

event=$1 base=$2 head=$3 changed_files=$4
browser_scope=full

# Compare only exposes up to 300 files; ambiguous results run the full suite.
if [[ "$base" =~ ^[0-9a-f]{40}$ && "$head" =~ ^[0-9a-f]{40}$ ]] &&
   [[ "$event" == push || ( "$event" == pull_request && "$changed_files" =~ ^[1-9][0-9]{0,2}$ ) ]] &&
   comparison=$(gh api "repos/$GITHUB_REPOSITORY/compare/$base...$head?per_page=1") &&
   scope=$(jq -er --arg base "$base" --arg event "$event" --arg count "$changed_files" '
     def lightweight_path:
       test("^docs/.+[.]md$") or IN("README.md", "CHANGELOG.md", "CONTRIBUTING.md", ".gitignore");
     def account_path:
       test("^web/protected/security/[^/]+[.](ts|tsx|css)$");
     def valid_path:
       type == "string" and length > 0;

     if ((.files | type == "array" and length > 0 and length < 300) and
         (if $event == "push" then
            .status == "ahead" and .merge_base_commit.sha == $base
          else
            (.files | length | tostring) == $count
          end) and
         all(.files[];
           (.filename | valid_path) and
           (if (.status | IN("renamed", "copied")) then
              (.previous_filename | valid_path)
            else
              (.status | IN("added", "modified", "removed")) and .previous_filename == null
            end)) and
         (.files | (map(.filename) | unique | length) == length))
     then [.files[] | .filename, (.previous_filename // empty)] as $paths
          | if ($paths | all(lightweight_path)) then "none"
            elif $event == "pull_request" and ($paths | all(lightweight_path or account_path)) then "account"
            else "full" end
     else "full" end
   ' <<< "$comparison"); then
  browser_scope=$scope
fi

skip_heavy=false
case "$browser_scope" in
  none)
    skip_heavy=true
    echo "Only Markdown documentation or root .gitignore changed; skip heavy jobs." ;;
  account)
    echo "Account security UI only; retain live browser checks and skip native previews." ;;
  *)
    echo "Run heavy jobs for app changes or an uncertain diff." ;;
esac

printf 'skip_heavy=%s
browser_scope=%s
' "$skip_heavy" "$browser_scope" >> "$GITHUB_OUTPUT"
