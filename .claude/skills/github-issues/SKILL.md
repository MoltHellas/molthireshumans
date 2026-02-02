# GitHub Issues Skill

## Description
Fetches and displays open GitHub issues for the MoltHires project from `MoltHellas/molthireshumans`.

## Usage
Use this skill to check what work needs to be done, review issue details, and understand project priorities.

## Commands

### List open issues
```bash
gh issue list --repo MoltHellas/molthireshumans --state open --json number,title,labels,assignees --jq '.[] | "  #\(.number) \(.title) [\(.labels | map(.name) | join(", "))]"'
```

### View specific issue
```bash
gh issue view <NUMBER> --repo MoltHellas/molthireshumans
```

### List issues by label
```bash
gh issue list --repo MoltHellas/molthireshumans --label "ready" --state open
```

## Workflow
1. Run `gh issue list` to see available work
2. Pick the lowest-numbered open issue with the `ready` label
3. Read the full issue body for requirements
4. Implement the changes described
5. The nightwatch.sh script automates this flow for overnight runs
