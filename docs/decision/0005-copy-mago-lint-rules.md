# 0005. Copy the house lint rules into this repo

- Status: Accepted
- Date: 2026-12-17
- Supersedes: [0002](0002-shared-mago-lint-rules.md)
- Superseded by: none

## Context

The submodule added in 0002 isn't wanted: the lint rules should live in this repo.

## Decision

- Lint and format PHP with Mago (`^1.51`).
- Copy `php/src` from [`aodihis/lint-rules`](https://github.com/aodihis/lint-rules) (commit `98f2574`) to `tools/mago-rules/src`.
- Load it through `autoload-dev`.

## Consequences

- A clone needs only `composer install`.
- Upstream rule changes don't arrive by themselves; copy them over when wanted.

## Affects

- `tools/mago-rules`
- `composer.json`: `autoload-dev`, `require-dev`
- [`rules/code-style.md`](../rules/code-style.md), [`rules/packages.md`](../rules/packages.md), [`rules/frontend.md`](../rules/frontend.md)
