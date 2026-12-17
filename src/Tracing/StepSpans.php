<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use Laravel\Ai\Events\StartingStep;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Events\StepFailed;

/** One span per model call. */
class StepSpans
{
    public function __construct(
        private readonly OpenSpans $spans,
        private readonly SpanWriter $writer,
        private readonly MessageSerializer $serializer,
    ) {}

    public function start(StartingStep $event): void
    {
        $id = $event->invocationId;

        $span = $this->spans->start(
            $this->key($id, $event->stepNumber),
            "chat {$event->model}",
            [
                'langfuse.observation.type' => 'generation',
                'gen_ai.operation.name' => 'chat',
                'gen_ai.provider.name' => $event->provider->driver(),
                'gen_ai.request.model' => $event->model,
            ],
            $id,
        );

        $this->writer->content($span, 'input', fn(): string => $this->serializer->conversation(
            (string) $event->agent->instructions(),
            $event->messages,
        ));
    }

    public function finish(StepCompleted $event): void
    {
        $key = $this->key($event->invocationId, $event->stepNumber);
        $span = $this->spans->find($key);

        if ($span === null) {
            return;
        }

        $response = $event->response;
        $span->setAttributes(array_filter(
            [
                'gen_ai.response.model' => $response->meta->model,
                'gen_ai.usage.input_tokens' => $response->usage->inputTokens,
                'gen_ai.usage.output_tokens' => $response->usage->outputTokens,
                'gen_ai.usage.cached_input_tokens' => $response->usage->cacheReadInputTokens,
            ],
            static fn(mixed $value): bool => $value !== null,
        ));

        $this->writer->content($span, 'output', fn(): string => $this->serializer->reply(
            $response->text,
            $response->toolCalls,
        ));
        $this->spans->end($key);
    }

    public function fail(StepFailed $event): void
    {
        $key = $this->key($event->invocationId, $event->stepNumber);
        $span = $this->spans->find($key);

        if ($span === null) {
            return;
        }

        $this->writer->failure($span, $event->exception);
        $this->spans->end($key);
    }

    private function key(string $invocationId, int $stepNumber): string
    {
        return "{$invocationId}/step/{$stepNumber}";
    }
}
