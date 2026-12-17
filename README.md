# AI Observability

See what AI does on your Craft CMS site. The plugin traces every `laravel/ai` agent run, including the Craft Assistant, and sends it to [Langfuse](https://langfuse.com) or Anvia Lens over OpenTelemetry.

It is a beta, like Craft CMS 6.

## Requirements

- PHP 8.5+
- Craft CMS 6.0.0-beta.1+
- A queue worker
- A Langfuse or Anvia Lens project and its public and secret keys

## Installation

```sh
composer require aodihis/craft-ai-observability:^1.0.0-beta.1
php artisan craft:plugin:install ai-observability
```

If Composer asks whether to trust the `tbachert/spi` plugin, you can answer no.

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

The env variable names are yours to choose; the plugin reads only this file.

| Setting | Default | Meaning |
| :--- | :--- | :--- |
| `platform` | `langfuse` | `langfuse` or `lens`. Any other value sends nothing and logs a warning. |
| `baseUrl` | none | The vendor's `http` or `https` URL. |
| `publicKey`, `secretKey` | none | Your project keys. |
| `captureContent` | `false` | Also send what was said. See [What is sent](#what-is-sent). |
| `queue` | `ai-observability` | Queue for sending. `null` uses the connection's default queue. |

Nothing is traced until `baseUrl`, `publicKey` and `secretKey` are all set. One destination at a time.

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

Keep it running with Supervisor or systemd, and run `php artisan queue:restart` after changing the config or updating the plugin. During development, `php artisan queue:listen --queue=ai-observability` picks up changes by itself.

The request that calls the model only adds a job to your site's queue connection, after the response. Craft's automatic queue runner doesn't touch this queue.

- With the `sync` connection there is no queue: traces are sent by the request itself.
- A failed send is tried three times, then listed in the failed jobs.
- With `captureContent`, prompts and responses are stored in the queue until sent, and in failed jobs.

## What is sent

One trace for each agent run, with a span for every model call and tool call: agent and tool names, provider, model, token counts, timing, errors, the conversation ID and the Craft user ID. The app name and environment are the only details about your server. Your vendor works out the cost.

Prompts, responses, system instructions, tool arguments and results, and error messages are sent only when `captureContent` is `true`. Attachments are never sent.

## Limits

- Embeddings, images and audio are not traced.
- Captured content is not shortened. Long runs make large batches, which a vendor or queue service may reject (Amazon SQS caps a job at 256 KB).
- More than 2048 spans in one request or job are dropped.
- The first run of a new conversation carries the conversation ID on its top span only, because `laravel/ai` creates the ID when the run ends.

## Troubleshooting

If traces don't show up, check in this order:

1. The worker is running with `--queue=ai-observability`, and was restarted after your last config change.
2. `baseUrl`, `publicKey` and `secretKey` have values. A wrong `platform` or URL logs a warning starting with `AI Observability`.
3. `php artisan queue:failed` for jobs the vendor refused.
4. The site's log for `Export failure`.

## Support

Report problems in the [issue tracker](https://github.com/aodihis/craft-ai-observability/issues).

## Development

From a Craft project, point Composer at your checkout:

```sh
composer config repositories.ai-observability path ../craft-ai-observability
composer require aodihis/craft-ai-observability:@dev
```

Lint and format with [Mago](https://mago.carthage.software), using the house rules from [aodihis/lint-rules](https://github.com/aodihis/lint-rules) (copied to `tools/mago-rules`).

```sh
composer install    # also turns on the pre-commit lint and test hook
composer lint       # default Mago rules plus aodihis/* rules
composer fmt        # format
composer fmt:check  # check formatting only
composer test       # unit and integration tests
```

GitHub Actions runs `composer lint`, `composer fmt:check` and `composer test` on every pull request.

## License

[MIT](LICENSE.md)
