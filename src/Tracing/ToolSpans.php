<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\ToolFailed;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Tools\ToolNameResolver;

/** One span per tool call. */
class ToolSpans
{
    public function __construct(
        private readonly OpenSpans $spans,
        private readonly SpanWriter $writer,
        private readonly MessageSerializer $serializer,
    ) {}

    public static function key(?string $invocationId, ?string $toolInvocationId): string
    {
        return "{$invocationId}/tool/{$toolInvocationId}";
    }

    public function start(InvokingTool $event): void
    {
        $id = $event->invocationId;
        $name = ToolNameResolver::resolve($event->tool);

        $span = $this->spans->start(
            self::key($id, $event->toolInvocationId),
            "execute_tool {$name}",
            [
                'langfuse.observation.type' => 'tool',
                'gen_ai.operation.name' => 'execute_tool',
                'gen_ai.tool.name' => $name,
                'gen_ai.tool.call.id' => $event->toolInvocationId,
            ],
            $id,
        );

        $this->writer->content($span, 'input', fn(): string => $this->serializer->text($event->arguments));
    }

    public function finish(ToolInvoked $event): void
    {
        $key = self::key($event->invocationId, $event->toolInvocationId);
        $span = $this->spans->find($key);

        if ($span === null) {
            return;
        }

        $this->writer->content($span, 'output', fn(): string => $this->serializer->text($event->result));
        $this->spans->end($key);
    }

    public function fail(ToolFailed $event): void
    {
        $key = self::key($event->invocationId, $event->toolInvocationId);
        $span = $this->spans->find($key);

        if ($span === null) {
            return;
        }

        $this->writer->failure($span, $event->exception);
        $this->spans->end($key);
    }
}
