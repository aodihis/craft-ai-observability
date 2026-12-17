<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Integration;

use aodihis\craftaiobservability\Tracing\ExportTraces;
use aodihis\craftaiobservability\Tracing\SpanExporterFactory;
use aodihis\craftaiobservability\Tracing\TraceRecorder;
use Illuminate\Support\Facades\Event;
use Laravel\Ai\Events\PromptingAgent;

final class NotConfiguredTest extends IntegrationTestCase
{
    /** @var array<string, mixed> */
    protected array $pluginConfig = ['baseUrl' => 'https://lens.test', 'publicKey' => 'pk-test'];

    public function testRegistersNothingWhenAKeyIsMissing(): void
    {
        self::assertFalse($this->app->bound(TraceRecorder::class));
        self::assertFalse(Event::hasListeners(PromptingAgent::class));
    }

    public function testDropsAQueuedJobWhenTheSettingsHaveSinceBeenRemoved(): void
    {
        $factory = $this->createMock(SpanExporterFactory::class);
        $factory->expects($this->never())->method('transport');

        new ExportTraces('{}')->handle($factory);
    }
}
