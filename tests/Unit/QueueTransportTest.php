<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Unit;

use aodihis\craftaiobservability\Tracing\QueueTransport;
use Illuminate\Contracts\Bus\Dispatcher;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class QueueTransportTest extends TestCase
{
    public function testReportsAQueueFailureWithoutThrowingAtTheCaller(): void
    {
        $bus = $this->createStub(Dispatcher::class);
        $bus->method('dispatch')->willThrowException(new RuntimeException('queue down'));

        $result = new QueueTransport($bus, 'ai-observability')->send('{}');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('queue down');

        $result->await();
    }
}
