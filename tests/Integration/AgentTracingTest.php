<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Integration;

use aodihis\craftaiobservability\Plugin;
use aodihis\craftaiobservability\Settings;
use aodihis\craftaiobservability\tests\Support\ManagerAgent;
use aodihis\craftaiobservability\tests\Support\SupportAgent;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Http;
use OpenTelemetry\SDK\Trace\TracerProvider;

final class AgentTracingTest extends IntegrationTestCase
{
    public function testReadsSettingsFromTheConfigFile(): void
    {
        $settings = Plugin::getInstance()->getSettings();

        self::assertInstanceOf(Settings::class, $settings);
        self::assertSame('https://lens.test', $settings->baseUrl);
        self::assertSame('pk-test', $settings->publicKey);
        self::assertTrue($settings->captureContent);
    }

    public function testKeepsItsTracerProviderOutOfTheContainer(): void
    {
        self::assertFalse($this->app->bound(TracerProvider::class));
    }

    public function testTracesARealAgentRunAndFlushesWhenTheAppTerminates(): void
    {
        Http::fake(['https://ai.test/*' => Http::sequence()
            ->push($this->completion($this->toolCall('lookup', '{"id":5}'), 'tool_calls'))
            ->push($this->completion(['content' => 'Order 5 shipped.'], 'stop'))]);

        new SupportAgent()->prompt('Where is order 5?', provider: 'test');
        $this->app->terminate();

        $spans = [];

        foreach ($this->exported as $span) {
            $spans[$span->getName()][] = $span;
        }

        self::assertCount(1, $spans['invoke_agent SupportAgent']);
        self::assertCount(2, $spans['chat gpt-test']);
        self::assertCount(1, $spans['execute_tool lookup']);

        $agent = $spans['invoke_agent SupportAgent'][0];

        foreach ([...$spans['chat gpt-test'], ...$spans['execute_tool lookup']] as $child) {
            self::assertSame($agent->getSpanId(), $child->getParentSpanId());
        }

        self::assertSame('Order 5 shipped.', $agent->getAttributes()->get('langfuse.observation.output'));
        self::assertSame(
            'Order 5 shipped.',
            $spans['execute_tool lookup'][0]->getAttributes()->get('langfuse.observation.output'),
        );
        self::assertSame(11, $spans['chat gpt-test'][0]->getAttributes()->get('gen_ai.usage.input_tokens'));
        self::assertSame(
            ['service.name', 'deployment.environment.name'],
            array_keys($agent->getResource()->getAttributes()->toArray()),
        );
    }

    public function testSendsRunsStartedAfterTheResponse(): void
    {
        Http::fake(['https://ai.test/*' => Http::response($this->completion(['content' => 'Hi.'], 'stop'))]);

        $this->app->terminating(static function (): void {
            new SupportAgent()->prompt('Hello', provider: 'test');
        });
        $this->app->terminate();

        self::assertCount(2, $this->exported);
    }

    public function testTracesAStreamedRun(): void
    {
        $chunk = [
            'id' => 'chunk',
            'model' => 'gpt-test',
            'choices' => [['index' => 0, 'delta' => ['content' => 'Shipped.'], 'finish_reason' => 'stop']],
        ];

        Http::fake(['https://ai.test/*' => Http::response('data: ' . json_encode($chunk) . "\n\ndata: [DONE]\n\n")]);

        foreach (new SupportAgent()->stream('Where is order 5?', provider: 'test') as $event) {
            self::assertNotNull($event);
        }

        $this->app->terminate();

        $names = array_map(static fn($span): string => $span->getName(), $this->exported->getArrayCopy());
        sort($names);

        self::assertSame(['chat gpt-test', 'invoke_agent SupportAgent'], $names);
    }

    public function testNestsARealSubAgentUnderItsToolSpan(): void
    {
        Http::fake(['https://ai.test/*' => Http::sequence()
            ->push($this->completion($this->toolCall('SupportAgent', '{"task":"Where is order 5?"}'), 'tool_calls'))
            ->push($this->completion(['content' => 'It shipped.'], 'stop'))
            ->push($this->completion(['content' => 'Your order shipped.'], 'stop'))]);

        new ManagerAgent()->prompt('Ask support about order 5.', provider: 'test');
        $this->app->terminate();

        $spans = [];

        foreach ($this->exported as $span) {
            $spans[$span->getName()] = $span;
        }

        $tool = $spans['execute_tool SupportAgent'];
        $child = $spans['invoke_agent SupportAgent'];

        self::assertSame($spans['invoke_agent ManagerAgent']->getSpanId(), $tool->getParentSpanId());
        self::assertSame($tool->getSpanId(), $child->getParentSpanId());
        self::assertSame($tool->getTraceId(), $child->getTraceId());
    }

    public function testFlushesAfterAQueuedJobButNotAfterASyncOne(): void
    {
        Http::fake(['https://ai.test/*' => Http::response($this->completion(['content' => 'Hi.'], 'stop'))]);

        new SupportAgent()->prompt('Hello', provider: 'test');

        event(new JobAttempted('sync', new SyncJob($this->app, '{}', 'sync', 'default')));
        self::assertCount(0, $this->exported);

        event(new JobAttempted('database', $this->createStub(Job::class)));
        self::assertCount(2, $this->exported);
    }

    /** @return array<string, mixed> */
    private function toolCall(string $name, string $arguments): array
    {
        return [
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_1',
                'type' => 'function',
                'function' => ['name' => $name, 'arguments' => $arguments],
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>
     */
    private function completion(array $message, string $finishReason): array
    {
        return [
            'id' => 'chatcmpl',
            'model' => 'gpt-test',
            'choices' => [[
                'index' => 0,
                'message' => ['role' => 'assistant', ...$message],
                'finish_reason' => $finishReason,
            ]],
            'usage' => ['prompt_tokens' => 11, 'completion_tokens' => 7],
        ];
    }
}
