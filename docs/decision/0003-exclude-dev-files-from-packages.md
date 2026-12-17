# 0003. Keep development files out of the package

- Status: Accepted
- Date: 2026-12-17
- Supersedes: none
- Superseded by: none

## Context

Sites that install the plugin only need the code that runs, its metadata and the README. Docs, agent instructions and tooling would only add weight to `vendor/`.

## Decision

Mark development files `export-ignore` in `.gitattributes`, so `git archive` (and therefore Composer dist downloads) leaves them out.

## Consequences

- Source installs and local `path` installs still contain every file.
- Each new top-level development file or folder needs its own `.gitattributes` line.
- Code in `src/` must never read anything from an excluded path.

## Affects

- `.gitattributes`
- [`rules/packages.md`](../rules/packages.md)
