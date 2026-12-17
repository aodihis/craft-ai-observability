# Docs

| Folder | Holds |
| :--- | :--- |
| [`decision/`](decision) | Engineering decisions: how we build it and why. |
| [`product/`](product) | Product decisions: what we build, for whom, and why. |
| [`rules/`](rules) | Constraints and guides for working in this codebase. |

## Decision records

Engineering and product decisions use the same format.

- File name: `NNNN-short-meaningful-name.md`. Each folder numbers its own records, and numbers are never reused.
- One decision per file.
- Don't rewrite an accepted decision. Write a new one and mark the old one `Superseded`.

### Status

| Status | Meaning |
| :--- | :--- |
| `Accepted` | In force. Follow it. |
| `Rejected` | Considered and turned down. Kept so it isn't argued again without new facts. |
| `Deprecated` | No longer applies, and nothing replaces it. |
| `Superseded` | Replaced by a newer record. Link to it. |

When a record supersedes another, update both:

- New record: `Supersedes: [0001](0001-name.md)`
- Old record: status `Superseded`, plus `Superseded by: [0004](0004-name.md)`

### Affects

Every record lists what it touches: files, folders, packages, rules or other records. When a decision changes a rule, update the file in `rules/` in the same change.

### Template

```markdown
# NNNN. Title

- Status: Accepted | Rejected | Deprecated | Superseded
- Date: YYYY-MM-DD
- Supersedes: none
- Superseded by: none

## Context

The problem, and the constraints on solving it.

## Decision

What we chose.

## Consequences

What gets easier, what gets harder.

## Affects

- `path/or/package`: how it changes
```
