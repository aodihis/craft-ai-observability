<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Integration;

use aodihis\craftaiobservability\tests\Support\SupportAgent;
use aodihis\craftaiobservability\Tracing\ExportTraces;
use aodihis\craftaiobservability\Tracing\SpanExporterFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use OpenTelemetry\SDK\Common\Export\TransportInterface;
use OpenTelemetry\SDK\Common\Future\CompletedFuture;
use OpenTelemetry\SDK\Common\Future\ErrorFuture;
use OpenTelemetry\SDK\Trace\SpanExporterInterface;
use Override;
use RuntimeException;

/** Runs the real exporter factory, so traces go through the queue. */
final class QueuedExportTest extends IntegrationTestCase
{
    public function testQueuesTheTracesAndSendsThemOnlyWhenTheJobRuns(): void
    {
        Queue::fake();
        Http::fake(['https://ai.test/*' => Http::response([
            'id' => 'chatcmpl',
            'model' => 'gpt-test',
            'choices' => [['index' => 0, 'message' => ['content' => 'Hi.'], 'finish_reason' => 'stop']],
        ])]);

        new SupportAgent()->prompt('Hello', provider: 'test');
        Queue::assertNothingPushed();
        $this->app->terminate();

        Queue::assertPushedOn('ai-observability', ExportTraces::class);
        $job = Queue::pushed(ExportTraces::class)->sole();

        $sent = [];
        $transport = $this->createStub(TransportInterface::class);
        $transport
            ->method('send')
            ->willReturnCallback(static function (string $payload) use (&$sent): CompletedFuture {
                $sent[] = $payload;

                return new CompletedFuture(null);
            });
        $factory = $this->createStub(SpanExporterFactory::class);
        $factory->method('transport')->willReturn($transport);

        $job->handle($factory);

        self::assertSame([$job->payload], $sent);
        self::assertStringContainsString('invoke_agent SupportAgent', $job->payload);
    }

    public function testFailsTheJobSoItIsRetriedWhenTheVendorIsUnreachable(): void
    {
        $transport = $this->createStub(TransportInterface::class);
        $transport->method('send')->willReturn(new ErrorFuture(new RuntimeException('offline')));
        $factory = $this->createStub(SpanExporterFactory::class);
        $factory->method('transport')->willReturn($transport);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('offline');

        new ExportTraces('{}')->handle($factory);
    }

    #[Override]
    protected function exporterFactory(SpanExporterInterface $exporter): SpanExporterFactory
    {
        return new SpanExporterFactory();
    }
}
