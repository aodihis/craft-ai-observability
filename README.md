# AI Observability

See what AI does on your Craft CMS site. Every AI run, including the Craft Assistant, shows up in [Langfuse](https://langfuse.com) or [Anvia Lens](https://anvia.dev/lens).

This plugin is in beta, like Craft CMS 6.

## Before you start

- Craft CMS 6 on PHP 8.5 or newer
- A Langfuse or Anvia Lens project, with its URL, public key and secret key

Run the commands below in your Craft project folder.

## 1. Install

```sh
composer require aodihis/craft-ai-observability
php artisan craft:plugin:install ai-observability
```

If Composer asks about `tbachert/spi`, answer no.

## 2. Add your keys

Add these lines to your `.env` file:

```sh
AI_OBSERVABILITY_PLATFORM=langfuse
AI_OBSERVABILITY_URL=https://cloud.langfuse.com
AI_OBSERVABILITY_PUBLIC_KEY=your-public-key
AI_OBSERVABILITY_SECRET_KEY=your-secret-key
AI_OBSERVABILITY_CAPTURE_CONTENT=false
```

| You use | `AI_OBSERVABILITY_PLATFORM` | `AI_OBSERVABILITY_URL` |
| :--- | :--- | :--- |
| Langfuse Cloud, EU | `langfuse` | `https://cloud.langfuse.com` |
| Langfuse Cloud, US | `langfuse` | `https://us.cloud.langfuse.com` |
| Langfuse, self-hosted | `langfuse` | Your Langfuse address |
| Anvia Lens | `lens` | Your Lens address |

Set `AI_OBSERVABILITY_CAPTURE_CONTENT=true` to also see what was asked and answered. With this on, questions and answers are also stored in your site's queue, including failed jobs.

## 3. Create the config file

Create `config/craft/ai-observability.php` with this content:

```php
<?php

return [
    'platform' => env('AI_OBSERVABILITY_PLATFORM', 'langfuse'),
    'baseUrl' => env('AI_OBSERVABILITY_URL'),
    'publicKey' => env('AI_OBSERVABILITY_PUBLIC_KEY'),
    'secretKey' => env('AI_OBSERVABILITY_SECRET_KEY'),
    'captureContent' => (bool) env('AI_OBSERVABILITY_CAPTURE_CONTENT', false),
    'queue' => 'ai-observability',
];
```

## 4. Start the worker

PHP can't send data in the background by itself, so a worker does it. **Nothing is sent unless the worker is running.**

```sh
php artisan queue:work --queue=ai-observability
```

On a live site, ask your host to keep this command running, for example with Supervisor.

After you change a setting or update the plugin, run:

```sh
php artisan queue:restart
```

Then start the worker again if nothing restarts it for you.

## 5. Check it works

Send a message to the Craft Assistant, then open your Langfuse or Lens project. The run appears there.

## What is sent

- **Always:** agent, tool and model names, token counts, timing, errors, conversation ID, Craft user ID, app name and environment.
- **Only with content capture on:** prompts, answers, instructions, tool inputs and results, and error messages.
- **Never:** attached files.

Images, audio and embeddings are not tracked yet.

## Nothing shows up?

1. Is the worker running?
2. Are the URL and both keys filled in?
3. Run `php artisan queue:failed` to see sends that failed.
4. Look in `storage/logs` for `AI Observability` or `Export failure`.

Still stuck? [Open an issue](https://github.com/aodihis/craft-ai-observability/issues).

## License

[MIT](LICENSE.md)
