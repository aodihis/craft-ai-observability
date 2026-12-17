# Architecture rules

## Layout

| Path | Holds |
| :--- | :--- |
| `src/` | Plugin classes. |
| `src/Plugin.php` | Entry point and service provider. |
| `src/Http/Controllers/` | Controllers. |
| `src/Http/Requests/` | Form requests: validation and authorization of input. |
| `src/Models/` | Eloquent models. |
| `src/<Feature>/` | Services and data objects for one feature. |
| `routes/cp.php` | Control panel routes. |
| `routes/web.php` | Front-end routes. |
| `database/migrations/` | Migrations, including `Install.php`. |
| `config/ai-observability.php` | Default settings. Craft publishes it to the site's `config/craft/`. |
| `tests/` | `Unit/` and `Integration/` suites. Never shipped. |
| `resources/templates/` | Control panel templates. |
| `lang/` | Translations. |
| `tools/` | Development tooling. Never shipped. |
| `docs/` | Decisions and rules. Never shipped. |

Folders are created when their first file needs them. See [decision 0004](../decision/0004-follow-laravel-and-craft-structure.md).

## Constraints

- This is a Craft plugin, not an application. It runs inside someone else's site.
- Shipped code must not depend on `tools/`, `docs/` or dev dependencies.
- Use Craft's extension points. Don't patch or copy Craft core.
- Never call a vendor from a web request. Queue it. See [decision 0007](../decision/0007-send-traces-from-a-queue-worker.md).
- Keep `Plugin::boot()` to wiring. Put behaviour in its own classes.
- Record a decision in [`../decision`](../decision) before adding a new layer, storage engine or external service.
