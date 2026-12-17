<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use Illuminate\Contracts\Bus\Dispatcher;
use OpenTelemetry\SDK\Common\Export\TransportInterface;
use OpenTelemetry\SDK\Common\Future\CancellationInterface;
use OpenTelemetry\SDK\Common\Future\CompletedFuture;
use OpenTelemetry\SDK\Common\Future\ErrorFuture;
use OpenTelemetry\SDK\Common\Future\FutureInterface;
use Override;
use Throwable;

/**
 * Queues encoded traces, so the process calling the model never waits.
 *
 * @implements TransportInterface<'application/json'>
 */
class QueueTransport implements TransportInterface
{
    public function __construct(
        private readonly Dispatcher $bus,
        private readonly ?string $queue,
    ) {}

    #[Override]
    public function contentType(): string
    {
        return 'application/json';
    }

    #[Override]
    public function send(string $payload, ?CancellationInterface $cancellation = null): FutureInterface
    {
        try {
            $this->bus->dispatch(new ExportTraces($payload)->onQueue($this->queue));
        } catch (Throwable $exception) {
            return new ErrorFuture($exception);
        }

        return new CompletedFuture(null);
    }

    #[Override]
    public function shutdown(?CancellationInterface $cancellation = null): bool
    {
        return true;
    }

    #[Override]
    public function forceFlush(?CancellationInterface $cancellation = null): bool
    {
        return true;
    }
}
