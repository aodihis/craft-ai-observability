# AI Observability

AI observability for Craft CMS 6.

## Requirements

- PHP 8.5+
- Craft CMS 6.0.0-beta.1+

## Local installation

From your Craft project, point Composer at this folder:

```sh
composer config repositories.ai-observability path ../craft-ai-observability
composer require aodihis/craft-ai-observability:@dev
php artisan craft:plugin:install ai-observability
```

## Configuration

Publish the config file, then fill it in:

```sh
php artisan vendor:publish --tag=ai-observability
```

```php
// config/craft/ai-observability.php
return [
    'platform' => 'langfuse',
    'baseUrl' => env('LANGFUSE_BASE_URL'),
    'publicKey' => env('LANGFUSE_PUBLIC_KEY'),
    'secretKey' => env('LANGFUSE_SECRET_KEY'),
    'captureContent' => false,
];
```

The env variable names are yours to choose; the plugin reads only this file. Nothing is sent until `baseUrl`, `publicKey` and `secretKey` are all set. One destination at a time. `platform` defaults to `langfuse`; any other unlisted value sends nothing and logs a warning.

| Vendor | `platform` | `baseUrl` |
| :--- | :--- | :--- |
| Langfuse Cloud | `langfuse` | `https://cloud.langfuse.com` (EU), `https://us.cloud.langfuse.com` (US) |
| Langfuse, self-hosted | `langfuse` | Your Langfuse URL |
| Anvia Lens | `lens` | Your Lens URL |

## What is sent

One trace for each `laravel/ai` agent run, with a span for every model call and tool call: agent and tool names, provider, model, token counts, timing, errors, the conversation ID and the Craft user ID.

Prompts, responses, system instructions, tool arguments and results, and error messages are sent only when `captureContent` is `true`. Attachments are never sent.

The first run of a new conversation carries the conversation ID on its top span only, because `laravel/ai` creates the ID when the run ends. The only other details sent about your server are the app name and environment.

Traces are sent after the response, or after each queued job. If the vendor is unreachable they are dropped. Embeddings, images and audio are not traced yet.

## Development

Lint and format with [Mago](https://mago.carthage.software), using the house rules from [aodihis/lint-rules](https://github.com/aodihis/lint-rules) (copied to `tools/mago-rules`).

```sh
composer install    # also turns on the pre-commit lint and test hook
composer lint       # default Mago rules plus aodihis/* rules
composer fmt        # format
composer fmt:check  # check formatting only
composer test       # unit and integration tests
```
