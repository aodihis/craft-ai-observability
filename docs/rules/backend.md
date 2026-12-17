# Backend rules

- PHP 8.5+ and Craft CMS 6. See [decision 0001](../decision/0001-require-php-8-5.md).
- Start every PHP file with `declare(strict_types=1);`.
- Namespace root is `aodihis\craftaiobservability\`, mapped to `src/` (PSR-4). One class per file.
- Plugin handle is `ai-observability`. Don't change it: installed sites identify the plugin by it.
- Extend `CraftCms\Cms\Plugin\Plugin`. Don't use Craft 5 (`craft\base\Plugin`) APIs.
- Style and linting: [`code-style.md`](code-style.md).

## Classes

- Services are plain classes. Inject them through the constructor or method signature, and mark shared ones `#[Singleton]`. Don't add getters to `Plugin`.
- Controllers stay thin: validate input, call a service, return a response.
- Models extend `CraftCms\Cms\Shared\BaseModel`.

## Routes

- Map every route explicitly. Craft doesn't discover controllers.
- `cp.php` requires only control panel access. Guard anything more with `can:<permission>`, and declare the permission in `Plugin::getPermissions()`.
- `web.php` has no authentication. Add it where a route needs it.
- Don't use `routes/actions.php`. It exists for Craft 5 compatibility.

## Database

- Prefix table names with `aiobservability_`.
- `Install.php` holds the full current schema, and its `down()` removes all of it.
- A schema change needs both an update to `Install.php` and a new migration. A fresh install runs only `Install.php` and marks the rest as applied.
