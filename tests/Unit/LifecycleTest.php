<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Unit;

use aodihis\craftaiobservability\tests\Support\LookupTool;
use aodihis\craftaiobservability\tests\Support\RecorderTestCase;
use aodihis\craftaiobservability\tests\Support\RememberedAgent;
use aodihis\craftaiobservability\tests\Support\SupportAgent;
use Illuminate\Contracts\Auth\Factory as Auth;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Events\StreamingAgent;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Prompts\AgentPrompt;
use OpenTelemetry\SDK\Trace\TracerProvider;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class LifecycleTest extends RecorderTestCase
{
    public function testNestsASubAgentUnderTheToolThatCalledIt(): void
    {
        $recorder = $this->recorder();
        $child = $this->prompt(parentInvocationId: 'run', parentToolInvocationId: 'call');

        $recorder->record(new PromptingAgent('run', $this->prompt()));
        $recorder->record(new InvokingTool('run', 'call', new SupportAgent(), new LookupTool(), []));
        $recorder->record(new PromptingAgent('child', $child));
        $recorder->record(new AgentPrompted('child', $child, $this->response('child')));
        $recorder->record(new ToolInvoked('run', 'call', new SupportAgent(), new LookupTool(), [], 'done', 1.0));
        $recorder->record(new AgentPrompted('run', $this->prompt(), $this->response('run')));

        [$sub, $tool] = [$this->exported[0], $this->exported[1]];

        self::assertSame($tool->getSpanId(), $sub->getParentSpanId());
        self::assertSame($tool->getTraceId(), $sub->getTraceId());
        self::assertNull($sub->getAttributes()->get('langfuse.trace.name'));
    }

    public function testStartsItsOwnTraceWhenTheSiteHasAnActiveSpan(): void
    {
        $recorder = $this->recorder();

        $host = new TracerProvider()
            ->getTracer('site')
            ->spanBuilder('request')
            ->startSpan();

        $scope = $host->activate();

        try {
            $recorder->record(new PromptingAgent('run', $this->prompt()));
            $recorder->closeOpenSpans();
        } finally {
            $scope->detach();
            $host->end();
        }

        self::assertFalse($this->exported[0]->getParentContext()->isValid());
    }

    public function testAttributesARunToItsParticipantNotTheSignedInUser(): void
    {
        $recorder = $this->recorder(userId: 1);
        $agent = new RememberedAgent()->forParticipant((object) ['id' => 42]);
        $parent = new AgentPrompt($agent, 'Hi', [], $this->provider(), 'gpt-test');
        $child = $this->prompt(parentInvocationId: 'run', parentToolInvocationId: 'call');

        $recorder->record(new PromptingAgent('run', $parent));
        $recorder->record(new PromptingAgent('child', $child));
        $recorder->closeOpenSpans();

        self::assertSame('42', $this->exported[0]->getAttributes()->get('user.id'));
        self::assertSame('42', $this->exported[1]->getAttributes()->get('user.id'));
    }

    public function testKeepsOneAgentSpanAcrossAFailover(): void
    {
        $recorder = $this->recorder();

        $recorder->record(new PromptingAgent('run', $this->prompt()));
        $recorder->record(new PromptingAgent('run', $this->prompt()));
        $recorder->record(new AgentPrompted('run', $this->prompt(), $this->response('run')));
        $recorder->closeOpenSpans();

        self::assertCount(1, $this->exported);
    }

    public function testMarksSpansThatNeverFinishedAsIncomplete(): void
    {
        $recorder = $this->recorder();

        $recorder->record(new StreamingAgent('run', $this->prompt()));
        $recorder->record($this->startingStep('run', 1));
        $recorder->closeOpenSpans();

        self::assertCount(2, $this->exported);
        self::assertTrue($this->exported[0]->getAttributes()->get('ai_observability.incomplete'));
        self::assertTrue($this->exported[1]->getAttributes()->get('ai_observability.incomplete'));
    }

    public function testLogsInsteadOfThrowing(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');

        $auth = $this->createStub(Auth::class);
        $auth->method('guard')->willThrowException(new RuntimeException('No guard.'));

        $this->recorder(auth: $auth, logger: $logger)->record(new PromptingAgent('run', $this->prompt()));
    }
}
