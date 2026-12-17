<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use Illuminate\Contracts\Auth\Factory as Auth;
use Laravel\Ai\Events\AgentFailed;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AgentStreamed;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Events\StartingStep;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Events\StepFailed;
use Laravel\Ai\Events\StreamingAgent;
use Laravel\Ai\Events\ToolFailed;
use Laravel\Ai\Events\ToolInvoked;
use OpenTelemetry\SDK\Trace\TracerProviderInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/** Turns `laravel/ai` events into OpenTelemetry spans. */
class TraceRecorder
{
    public const array EVENTS = [
        PromptingAgent::class,
        StreamingAgent::class,
        AgentPrompted::class,
        AgentStreamed::class,
        AgentFailed::class,
        StartingStep::class,
        StepCompleted::class,
        StepFailed::class,
        InvokingTool::class,
        ToolInvoked::class,
        ToolFailed::class,
    ];

    public function __construct(
        private readonly OpenSpans $spans,
        private readonly AgentSpans $agents,
        private readonly StepSpans $steps,
        private readonly ToolSpans $tools,
        private readonly LoggerInterface $logger,
    ) {}

    public static function create(
        TracerProviderInterface $provider,
        Auth $auth,
        LoggerInterface $logger,
        bool $captureContent = false,
    ): self {
        $spans = new OpenSpans($provider);
        $writer = new SpanWriter($captureContent);
        $serializer = new MessageSerializer();

        return new self(
            $spans,
            new AgentSpans($spans, $writer, $auth),
            new StepSpans($spans, $writer, $serializer),
            new ToolSpans($spans, $writer, $serializer),
            $logger,
        );
    }

    /** Never throws: tracing must not break the site's AI call. */
    public function record(object $event): void
    {
        try {
            match (true) {
                $event instanceof PromptingAgent => $this->agents->start($event),
                $event instanceof AgentPrompted => $this->agents->finish($event),
                $event instanceof AgentFailed => $this->agents->fail($event),
                $event instanceof StartingStep => $this->steps->start($event),
                $event instanceof StepCompleted => $this->steps->finish($event),
                $event instanceof StepFailed => $this->steps->fail($event),
                $event instanceof InvokingTool => $this->tools->start($event),
                $event instanceof ToolInvoked => $this->tools->finish($event),
                $event instanceof ToolFailed => $this->tools->fail($event),
                default => null,
            };
        } catch (Throwable $exception) {
            $this->logger->error('AI Observability could not record {event}.', [
                'event' => $event::class,
                'exception' => $exception,
            ]);
        }
    }

    /** Exports ended spans. Spans still open, such as an abandoned stream's, are ended first. */
    public function flush(): void
    {
        $this->spans->flush();
    }
}
