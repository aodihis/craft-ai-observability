# Backend rules

- PHP 8.5+ and Craft CMS 6. See [decision 0001](../decision/0001-require-php-8-5.md).
- Start every PHP file with `declare(strict_types=1);`.
- Namespace root is `aodihis\craftaiobservability\`, mapped to `src/` (PSR-4). One class per file.
- Plugin handle is `ai-observability`. Don't change it: installed sites identify the plugin by it.
- Extend `CraftCms\Cms\Plugin\Plugin`. Don't use Craft 5 (`craft\base\Plugin`) APIs.
- Style and linting: [`code-style.md`](code-style.md).
