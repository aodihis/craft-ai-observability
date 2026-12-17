<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\API\Trace\StatusCode;
use Throwable;

/** Writes content and errors, honouring the content capture setting. */
class SpanWriter
{
    public function __construct(
        private readonly bool $captureContent = false,
    ) {}

    /** @param callable(): string $content Only run when content capture is on. */
    public function content(SpanInterface $span, string $direction, callable $content): void
    {
        if ($this->captureContent) {
            $span->setAttribute("langfuse.observation.{$direction}", $content());
        }
    }

    /** Exception messages can quote the prompt, so they count as content. */
    public function failure(SpanInterface $span, Throwable $exception): void
    {
        $message = $this->captureContent ? $exception->getMessage() : null;

        $span->setStatus(StatusCode::STATUS_ERROR, $message);
        $span->setAttribute('error.type', $exception::class);
        $span->setAttribute('langfuse.observation.level', 'ERROR');

        if ($message !== null) {
            $span->setAttribute('langfuse.observation.status_message', $message);
        }
    }
}
