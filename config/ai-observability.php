<?php

declare(strict_types=1);

/**
 * AI Observability settings. `platform` is `langfuse` or `lens`. Set values here, from any env
 * variable you like, for example `env('LANGFUSE_PUBLIC_KEY')`. Nothing is sent until the URL and
 * both keys are set.
 * Traces are sent by a queue worker: `php artisan queue:work --queue=ai-observability`.
 */
return [
    'platform' => 'langfuse',
    'baseUrl' => null,
    'publicKey' => null,
    'secretKey' => null,
    'captureContent' => false,
    'queue' => 'ai-observability',
];
