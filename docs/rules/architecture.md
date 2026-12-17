# Architecture rules

## Layout

| Path | Holds |
| :--- | :--- |
| `src/` | Plugin code. Everything that runs on a site. |
| `src/Plugin.php` | Entry point. |
| `tools/` | Development tooling. Never shipped. |
| `docs/` | Decisions and rules. Never shipped. |

## Constraints

- This is a Craft plugin, not an application. It runs inside someone else's site.
- `src/` must not depend on `tools/`, `docs/` or dev dependencies.
- Use Craft's extension points. Don't patch or copy Craft core.
- Keep `Plugin::boot()` to wiring. Put behaviour in its own classes.
- Record a decision in [`../decision`](../decision) before adding a new layer, storage engine or external service.
