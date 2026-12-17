<?php

declare(strict_types=1);

/**
 * AI Observability settings. `platform` is `langfuse` or `lens`. Set values here, from any env
 * variable you like, for example `env('LANGFUSE_PUBLIC_KEY')`. Nothing is sent until the URL and
 * both keys are set.
 */
return [
    'platform' => 'langfuse',
    'baseUrl' => null,
    'publicKey' => null,
    'secretKey' => null,
    'captureContent' => false,
];
