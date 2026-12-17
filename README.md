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
    'queue' => 'ai-observability',
];
```

The env variable names are yours to choose; the plugin reads only this file. Nothing is sent until `baseUrl`, `publicKey` and `secretKey` are all set. One destination at a time. `platform` defaults to `langfuse`; any other unlisted value sends nothing and logs a warning.

| Vendor | `platform` | `baseUrl` |
| :--- | :--- | :--- |
| Langfuse Cloud | `langfuse` | `https://cloud.langfuse.com` (EU), `https://us.cloud.langfuse.com` (US) |
| Langfuse, self-hosted | `langfuse` | Your Langfuse URL |
| Anvia Lens | `lens` | Your Lens URL |

## Run the queue worker

**Nothing reaches the vendor until a worker runs this queue:**

```sh
php artisan queue:work --queue=ai-observability
```

Keep it running with Supervisor or systemd, and run `php artisan queue:restart` after changing the config. During development, `php artisan queue:listen --queue=ai-observability` picks up changes by itself.

The request that calls the model only adds a job to your site's queue connection, after the response. Craft's automatic queue runner doesn't touch this queue, so no web request sends traces.

- `queue` sets the queue name. `null` uses the connection's default queue.
- With the `sync` connection there is no queue: traces are sent by the request itself.
- A failed send is tried three times, then listed in the failed jobs.
- With `captureContent`, prompts and responses are stored in the queue until sent, and in failed jobs.
- Some queue services cap the job size (Amazon SQS: 256 KB), which large captured content can exceed.

## What is sent

One trace for each `laravel/ai` agent run, with a span for every model call and tool call: agent and tool names, provider, model, token counts, timing, errors, the conversation ID and the Craft user ID.

Prompts, responses, system instructions, tool arguments and results, and error messages are sent only when `captureContent` is `true`. Attachments are never sent.

The first run of a new conversation carries the conversation ID on its top span only, because `laravel/ai` creates the ID when the run ends. The only other details sent about your server are the app name and environment.

Traces are queued after the response, or after each queued job. Embeddings, images and audio are not traced yet.

## Development

Lint and format with [Mago](https://mago.carthage.software), using the house rules from [aodihis/lint-rules](https://github.com/aodihis/lint-rules) (copied to `tools/mago-rules`).

```sh
composer install    # also turns on the pre-commit lint and test hook
composer lint       # default Mago rules plus aodihis/* rules
composer fmt        # format
composer fmt:check  # check formatting only
composer test       # unit and integration tests
```

GitHub Actions runs `composer lint`, `composer fmt:check` and `composer test` on every pull request.
