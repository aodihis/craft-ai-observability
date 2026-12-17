<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Integration;

use aodihis\craftaiobservability\Tracing\TraceRecorder;

final class BadUrlTest extends IntegrationTestCase
{
    /** @var array<string, mixed> */
    protected array $pluginConfig = [
        'baseUrl' => 'traces.example.com',
        'publicKey' => 'pk-test',
        'secretKey' => 'sk-test',
    ];

    public function testRegistersNothingForAUrlWithoutAScheme(): void
    {
        self::assertFalse($this->app->bound(TraceRecorder::class));
    }
}
