<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Unit;

use aodihis\craftaiobservability\tests\Support\LookupTool;
use aodihis\craftaiobservability\tests\Support\RecorderTestCase;
use aodihis\craftaiobservability\tests\Support\SupportAgent;
use Laravel\Ai\Events\AgentFailed;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AgentStreamed;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Events\StepFailed;
use Laravel\Ai\Events\StreamingAgent;
use Laravel\Ai\Events\ToolFailed;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\StreamedAgentResponse;
use OpenTelemetry\API\Trace\StatusCode;
use RuntimeException;

final class AttributesTest extends RecorderTestCase
{
    public function testRecordsARunWithAModelCallAndATool(): void
    {
        $recorder = $this->recorder(captureContent: true, userId: 7);

        $recorder->record(new PromptingAgent('run', $this->prompt()));
        $recorder->record($this->startingStep('run', 1));
        $recorder->record($this->stepCompleted('run', 1, [new ToolCall('call', 'lookup', ['id' => 5])]));
        $recorder->record(new InvokingTool('run', 'call', new SupportAgent(), new LookupTool(), ['id' => 5]));
        $recorder->record(
            new ToolInvoked('run', 'call', new SupportAgent(), new LookupTool(), [], ['ok' => true], 1.0),
        );
        $recorder->record(new AgentPrompted('run', $this->prompt(), $this->response('run')));

        $agent = $this->span('invoke_agent SupportAgent');
        $generation = $this->span('chat gpt-test');
        $tool = $this->span('execute_tool lookup');

        self::assertSame($agent->getSpanId(), $generation->getParentSpanId());
        self::assertSame($agent->getSpanId(), $tool->getParentSpanId());
        self::assertSame($agent->getTraceId(), $tool->getTraceId());

        self::assertEquals(
            [
                'langfuse.observation.type' => 'agent',
                'gen_ai.operation.name' => 'invoke_agent',
                'gen_ai.agent.name' => 'SupportAgent',
                'langfuse.trace.name' => 'SupportAgent',
                'langfuse.observation.input' => 'Where is my order?',
                'langfuse.observation.output' => 'On its way.',
                'session.id' => 'conversation',
                'gen_ai.conversation.id' => 'conversation',
                'user.id' => '7',
            ],
            $agent->getAttributes()->toArray(),
        );

        $attributes = $generation->getAttributes();
        self::assertSame('generation', $attributes->get('langfuse.observation.type'));
        self::assertSame('openai', $attributes->get('gen_ai.provider.name'));
        self::assertSame('gpt-test', $attributes->get('gen_ai.request.model'));
        self::assertSame('gpt-test-2026', $attributes->get('gen_ai.response.model'));
        self::assertSame(10, $attributes->get('gen_ai.usage.input_tokens'));
        self::assertSame(4, $attributes->get('gen_ai.usage.output_tokens'));
        self::assertSame(3, $attributes->get('gen_ai.usage.cached_input_tokens'));
        self::assertSame('7', $attributes->get('user.id'));
        self::assertSame(
            '[{"role":"system","content":"Help with orders."},{"role":"user","content":"Where is my order?"}]',
            $attributes->get('langfuse.observation.input'),
        );
        self::assertStringContainsString('"arguments":{"id":5}', $attributes->get('langfuse.observation.output'));

        self::assertSame('{"id":5}', $tool->getAttributes()->get('langfuse.observation.input'));
        self::assertSame('{"ok":true}', $tool->getAttributes()->get('langfuse.observation.output'));
        self::assertSame('call', $tool->getAttributes()->get('gen_ai.tool.call.id'));
    }

    public function testSendsNoContentUnlessCaptureIsOn(): void
    {
        $recorder = $this->recorder();

        $recorder->record(new PromptingAgent('run', $this->prompt()));
        $recorder->record($this->startingStep('run', 1));
        $recorder->record($this->stepCompleted('run', 1));
        $recorder->record(new InvokingTool('run', 'call', new SupportAgent(), new LookupTool(), ['id' => 5]));
        $recorder->record(
            new ToolFailed(
                'run',
                'call',
                new SupportAgent(),
                new LookupTool(),
                [],
                new RuntimeException('secret'),
                1.0,
            ),
        );
        $recorder->record(new AgentPrompted('run', $this->prompt(), $this->response('run')));

        self::assertCount(3, $this->exported);

        foreach ($this->exported as $span) {
            foreach (array_keys($span->getAttributes()->toArray()) as $name) {
                self::assertDoesNotMatchRegularExpression('/input$|output$|status_message$/', $name);
            }

            self::assertSame('', $span->getStatus()->getDescription());
        }
    }

    public function testRecordsFailures(): void
    {
        $recorder = $this->recorder(captureContent: true);
        $error = new RuntimeException('Provider is down.');

        $recorder->record(new PromptingAgent('run', $this->prompt()));
        $recorder->record($this->startingStep('run', 1));
        $recorder->record(
            new StepFailed('run', 1, new SupportAgent(), $this->provider(), 'gpt-test', true, $error, 1.0),
        );
        $recorder->record(new AgentFailed('run', $this->prompt(), $error));

        foreach ([$this->span('chat gpt-test'), $this->span('invoke_agent SupportAgent')] as $span) {
            self::assertSame(StatusCode::STATUS_ERROR, $span->getStatus()->getCode());
            self::assertSame(RuntimeException::class, $span->getAttributes()->get('error.type'));
            self::assertSame('ERROR', $span->getAttributes()->get('langfuse.observation.level'));
            self::assertSame('Provider is down.', $span->getAttributes()->get('langfuse.observation.status_message'));
        }
    }

    public function testRecordsStreamedRuns(): void
    {
        $recorder = $this->recorder(captureContent: true);
        $response = new StreamedAgentResponse('run', collect(), new Meta('test', 'gpt-test'));
        $response->text = 'Streamed.';

        $recorder->record(new StreamingAgent('run', $this->prompt()));
        $recorder->record(new AgentStreamed('run', $this->prompt(), $response));

        self::assertSame(
            'Streamed.',
            $this->span('invoke_agent SupportAgent')->getAttributes()->get('langfuse.observation.output'),
        );
    }
}
