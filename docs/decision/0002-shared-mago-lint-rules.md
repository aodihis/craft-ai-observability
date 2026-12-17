# 0002. Lint with Mago and the shared house rules

- Status: Superseded
- Date: 2026-12-17
- Supersedes: none
- Superseded by: [0005](0005-copy-mago-lint-rules.md)

## Context

The house lint rules live in [`aodihis/lint-rules`](https://github.com/aodihis/lint-rules) and are shared across projects. Its PHP package is in a subfolder, which Composer can't install straight from a VCS repository.

## Decision

- Lint and format PHP with Mago (`^1.51`).
- Add `aodihis/lint-rules` as a git submodule at `tools/lint-rules`.
- Install `aodihis/mago-rules` from it through a Composer `path` repository, as a dev dependency.

## Consequences

- Clones need `git submodule update --init` before `composer install`.
- Rule changes are made in `lint-rules`, then the submodule pointer is bumped here.
- Sites that install the plugin don't get the linter: `require-dev` and `repositories` only apply to the root project.

## Affects

- `.gitmodules`, `tools/lint-rules`
- `composer.json`: `repositories`, `require-dev`, `config.allow-plugins`, `scripts`
- `mago.toml`, `.mago/worker.php`
- [`rules/code-style.md`](../rules/code-style.md), [`rules/packages.md`](../rules/packages.md)
