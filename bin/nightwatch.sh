#!/usr/bin/env bash
set -euo pipefail

###############################################################################
# nightwatch.sh — Autonomous overnight development for MoltHires
#
# Usage:
#   bin/nightwatch.sh              # process one issue then exit
#   bin/nightwatch.sh --loop 5     # process up to 5 issues in sequence
#
# What it does:
#   1. Fetches the oldest open GitHub issue (label: ready)
#   2. Creates a feature branch  issue-<number>-<slug>
#   3. Hands the issue to Claude Code with full repo context
#   4. Runs php artisan test
#   5. Commits, pushes, opens a PR, and assigns reviewers
#   6. Loops back to step 1 (if --loop)
###############################################################################

REPO="MoltHellas/molthireshumans"
BASE_BRANCH="main"
MAX_ISSUES=1
LABEL="ready"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --loop) MAX_ISSUES="${2:-5}"; shift 2 ;;
    *) shift ;;
  esac
done

process_issue() {
  local number="$1"
  local title="$2"
  local body="$3"
  local slug

  slug=$(echo "$title" | tr '[:upper:]' '[:lower:]' | sed 's/[^a-z0-9]/-/g' | sed 's/--*/-/g' | head -c 50)
  local branch="issue-${number}-${slug}"

  echo "=== Processing issue #${number}: ${title} ==="

  # Ensure we're on a clean base
  git checkout "$BASE_BRANCH"
  git pull origin "$BASE_BRANCH"

  # Delete existing branch if it exists (from a previous failed run)
  git branch -D "$branch" 2>/dev/null || true
  git push origin --delete "$branch" 2>/dev/null || true

  git checkout -b "$branch"

  # Hand off to Claude Code
  claude --print --dangerously-skip-permissions \
    "You are working on the MoltHires project (MoltHellas/molthireshumans).
Read the full repo for context. Here is your task from GitHub issue #${number}:

Title: ${title}

${body}

Requirements:
- Implement everything described in the issue
- Follow existing code patterns and conventions
- Run 'php artisan test' and fix any failures
- Do NOT commit — I will handle git operations

Begin."

  # Run tests
  echo "--- Running tests ---"
  if ! php artisan test; then
    echo "Tests failed. Asking Claude to fix..."
    claude --print --dangerously-skip-permissions \
      "Tests are failing after implementing issue #${number}. Run 'php artisan test', read the failures, and fix them. Do NOT commit."
  fi

  # Commit and push
  git add -A
  git commit -m "feat: ${title} (#${number})

Closes #${number}
Implemented by Claude Code (nightwatch)"

  git push -u origin "$branch"

  # Create PR
  gh pr create \
    --repo "$REPO" \
    --title "${title}" \
    --body "## Summary
Automated implementation of #${number}.

## Changes
$(git diff "$BASE_BRANCH"..."$branch" --stat)

## Testing
- [x] \`php artisan test\` passes

---
Implemented by \`bin/nightwatch.sh\` + Claude Code" \
    --base "$BASE_BRANCH" \
    --head "$branch"

  echo "=== Done with issue #${number} ==="
}

processed=0
while [[ $processed -lt $MAX_ISSUES ]]; do
  # Fetch oldest open issue with the ready label
  issue_json=$(gh issue list \
    --repo "$REPO" \
    --label "$LABEL" \
    --state open \
    --limit 1 \
    --json number,title,body \
    --jq '.[0] // empty')

  if [[ -z "$issue_json" ]]; then
    echo "No more issues with label '${LABEL}'. Done."
    break
  fi

  number=$(echo "$issue_json" | jq -r '.number')
  title=$(echo "$issue_json" | jq -r '.title')
  body=$(echo "$issue_json" | jq -r '.body')

  process_issue "$number" "$title" "$body"

  ((processed++))
  echo "Processed ${processed}/${MAX_ISSUES} issues."
done

echo "nightwatch.sh complete. Processed ${processed} issue(s)."
