# 0001. Require PHP 8.5

- Status: Accepted
- Date: 2026-12-17
- Supersedes: none
- Superseded by: none

## Context

The plugin targets Craft CMS 6 only ([product 0001](../product/0001-target-craft-cms-6.md)) and has no earlier releases to stay compatible with.

## Decision

Require PHP `^8.5`.

## Consequences

- Code may use any PHP 8.5 feature.
- Sites on older PHP versions can't install the plugin.

## Affects

- `composer.json`: `require.php`
- `README.md`: requirements
- [`rules/backend.md`](../rules/backend.md)
