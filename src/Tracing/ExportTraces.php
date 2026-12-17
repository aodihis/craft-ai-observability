<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use aodihis\craftaiobservability\Plugin;
use aodihis\craftaiobservability\Settings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Sends one batch of traces. Keys are read at run time, never queued. */
class ExportTraces implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(
        public readonly string $payload,
    ) {}

    public function handle(SpanExporterFactory $factory): void
    {
        $settings = Plugin::getInstance()->getSettings();

        if (!$settings instanceof Settings || !$settings->isConfigured()) {
            return;
        }

        $factory->transport($settings)->send($this->payload)->await();
    }
}
