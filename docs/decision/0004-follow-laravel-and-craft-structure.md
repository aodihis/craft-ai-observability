# 0004. Follow Laravel and Craft 6 plugin structure

- Status: Accepted
- Date: 2026-12-17
- Supersedes: none
- Superseded by: none

## Context

Craft 6 is built on Laravel, and its plugin base class is a Laravel service provider. Craft 5 layouts (`services/`, `records/`, `controllers/` with automatic routing, `setComponents()`) no longer describe how plugins work. The [Craft 6 extension docs](https://craftcms.com/docs/6.x/extend/) are for an unreleased version and may be incomplete, so where they are silent, `vendor/craftcms/cms` is the reference.

## Decision

Use Laravel conventions, placed where Craft's plugin traits look for them.

- Classes live in `src/`. HTTP classes go in `src/Http/`, Eloquent models in `src/Models/`.
- Services are plain classes resolved by the container, grouped by feature (`src/Tracing/Recorder.php`). No catch-all `src/Services/`.
- Routes, migrations, config, views and translations live at the package root, next to `src/`.
- Create a folder when its first file needs it. No empty placeholders.

The layout is in [`rules/architecture.md`](../rules/architecture.md).

## Consequences

- Craft discovers routes, migrations, config and translations without extra wiring.
- Laravel's documentation applies to most of the code.
- Laravel's `make:` generators are not plugin-aware, so generated files have to be moved by hand.
- While Craft 6 is in beta, these conventions may change under us.

## Affects

- [`rules/architecture.md`](../rules/architecture.md): layout
- [`rules/backend.md`](../rules/backend.md): class conventions
- `mago.toml`: PHP folders outside `src/` are added to `source.paths`
