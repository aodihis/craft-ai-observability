<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability;

use aodihis\craftaiobservability\Tracing\SpanExporterFactory;
use aodihis\craftaiobservability\Tracing\TraceRecorder;
use CraftCms\Cms\Plugin\Plugin as BasePlugin;
use CraftCms\Cms\Plugin\PluginSettings;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use OpenTelemetry\API\Common\Time\Clock;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SDK\Resource\ResourceInfo;
use OpenTelemetry\SDK\Trace\SpanProcessor\BatchSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use Override;
use Psr\Log\LoggerInterface;

class Plugin extends BasePlugin
{
    public function boot(): void
    {
        $settings = $this->getSettings();

        if (!$settings instanceof Settings) {
            return;
        }

        if ($settings->platform() === null) {
            Log::warning("AI Observability: unknown platform \"{$settings->platform}\". Nothing is traced.");
        }

        if (($settings->baseUrl ?? '') !== '' && !$settings->hasValidUrl()) {
            Log::warning('AI Observability: baseUrl must be an http or https URL. Nothing is traced.');
        }

        if (!$settings->isConfigured()) {
            return;
        }

        $this->app->singleton(
            TracerProvider::class,
            static fn(Application $app): TracerProvider => new TracerProvider(
                new BatchSpanProcessor(
                    $app->make(SpanExporterFactory::class)->create($settings),
                    Clock::getDefault(),
                    maxExportBatchSize: 64,
                    autoFlush: false,
                ),
                resource: ResourceInfo::create(Attributes::create([
                    'service.name' => (string) config('app.name'),
                    'deployment.environment.name' => $app->environment(),
                ])),
            ),
        );

        $this->app->singleton(TraceRecorder::class, static fn(Application $app): TraceRecorder => TraceRecorder::create(
            $app->make(TracerProvider::class)->getTracer('aodihis/craft-ai-observability'),
            $app->make(Factory::class),
            $app->make(LoggerInterface::class),
            $settings->captureContent,
        ));

        Event::listen(TraceRecorder::EVENTS, function (object $event): void {
            rescue(fn() => $this->app->make(TraceRecorder::class)->record($event));
        });

        $this->app->terminating($this->flushLast(...));

        Event::listen(JobAttempted::class, function (JobAttempted $event): void {
            if (!$event->job instanceof SyncJob) {
                $this->flush();
            }
        });
    }

    #[Override]
    protected static function createSettings(): PluginSettings
    {
        return new Settings();
    }

    /** Queues the flush behind callbacks added during the request, such as `dispatchAfterResponse()`. */
    private function flushLast(): void
    {
        $this->app->terminating($this->flush(...));
    }

    private function flush(): void
    {
        if (!$this->app->resolved(TraceRecorder::class)) {
            return;
        }

        rescue(function (): void {
            $this->app->make(TraceRecorder::class)->closeOpenSpans();
            $this->app->make(TracerProvider::class)->forceFlush();
        });
    }
}
