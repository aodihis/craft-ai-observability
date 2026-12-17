<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Support;

use aodihis\craftaiobservability\Tracing\TraceRecorder;
use ArrayObject;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Contracts\Auth\Guard;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Events\StartingStep;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use OpenTelemetry\SDK\Trace\ImmutableSpan;
use OpenTelemetry\SDK\Trace\SpanExporter\InMemoryExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

abstract class RecorderTestCase extends TestCase
{
    protected ArrayObject $exported;

    protected function recorder(
        bool $captureContent = false,
        ?int $userId = null,
        ?Auth $auth = null,
        ?LoggerInterface $logger = null,
    ): TraceRecorder {
        $this->exported = new ArrayObject();

        if ($auth === null) {
            $guard = $this->createStub(Guard::class);
            $guard->method('id')->willReturn($userId);
            $guard->method('user')->willReturn($userId === null ? null : new GenericUser(['id' => $userId]));

            $auth = $this->createStub(Auth::class);
            $auth->method('guard')->willReturn($guard);
        }

        $provider = new TracerProvider(new SimpleSpanProcessor(new InMemoryExporter($this->exported)));

        return TraceRecorder::create(
            $provider->getTracer('test'),
            $auth,
            $logger ?? $this->createStub(LoggerInterface::class),
            $captureContent,
        );
    }

    protected function span(string $name): ImmutableSpan
    {
        foreach ($this->exported as $span) {
            if ($span->getName() === $name) {
                return $span;
            }
        }

        self::fail("No span named {$name}.");
    }

    protected function provider(): TextProvider
    {
        $provider = $this->createStub(TextProvider::class);
        $provider->method('driver')->willReturn('openai');

        return $provider;
    }

    protected function prompt(?string $parentInvocationId = null, ?string $parentToolInvocationId = null): AgentPrompt
    {
        return new AgentPrompt(
            new SupportAgent(),
            'Where is my order?',
            [],
            $this->provider(),
            'gpt-test',
            parentInvocationId: $parentInvocationId,
            parentToolInvocationId: $parentToolInvocationId,
        );
    }

    protected function response(string $invocationId): AgentResponse
    {
        $response = new AgentResponse($invocationId, 'On its way.', new TextUsage(10, 4), new Meta('test', 'gpt-test'));
        $response->conversationId = 'conversation';

        return $response;
    }

    protected function startingStep(string $invocationId, int $step): StartingStep
    {
        return new StartingStep(
            $invocationId,
            $step,
            new SupportAgent(),
            $this->provider(),
            'gpt-test',
            false,
            [new UserMessage('Where is my order?')],
            null,
        );
    }

    protected function stepCompleted(string $invocationId, int $step, array $toolCalls = []): StepCompleted
    {
        $response = new StepResponse(
            'Checking.',
            $toolCalls,
            FinishReason::Stop,
            new TextUsage(10, 4, cacheReadInputTokens: 3),
            new Meta('test', 'gpt-test-2026'),
        );

        return new StepCompleted(
            $invocationId,
            $step,
            new SupportAgent(),
            $this->provider(),
            'gpt-test',
            false,
            $response,
            1.0,
        );
    }
}
