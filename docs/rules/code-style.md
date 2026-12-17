# Code style rules

PHP follows the shared house rules in `tools/mago-rules` (prefix `aodihis/`).

| Rule | What it asks |
| :--- | :--- |
| `max-docblock-words` | Docblocks up to 50 words, 15 for classes, interfaces, traits and enums. |
| `no-array-filter-map` | Don't pair `array_filter` with `array_map`. |
| `no-chained-casts` | No `(int) (string) $x`. |
| `no-conditional-empty-array-spread` | Don't spread an empty array just to leave out keys. |
| `no-implicit-state` | No `global`, `static` variables or static properties. |
| `no-inline-comments` | No line comments. Use docblocks. Tool directives are fine. |
| `no-variable-comments` | No prose docblocks on properties, constants or assignments. Type tags are fine. |
| `require-readable-spacing` | Blank lines between logical groups. |

## Commands

```sh
composer lint       # default Mago rules plus aodihis/* rules; notes fail too
composer fmt        # format
composer fmt:check  # check formatting only
```

The pre-commit hook in `.githooks` runs `composer lint` and the `Unit` test suite. Run `composer fmt:check` yourself before committing. Configuration is in `mago.toml` and `.mago/worker.php`.
