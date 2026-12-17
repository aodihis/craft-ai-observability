<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use Illuminate\Contracts\Auth\Factory as Auth;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Events\AgentFailed;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Models\Conversation;

/** One span per agent run. Sub-agents nest under the tool that called them. */
class AgentSpans
{
    public function __construct(
        private readonly OpenSpans $spans,
        private readonly SpanWriter $writer,
        private readonly Auth $auth,
    ) {}

    /** A failover retry repeats this event with the same invocation ID. */
    public function start(PromptingAgent $event): void
    {
        $id = $event->invocationId;

        if ($this->spans->find($id) !== null) {
            return;
        }

        $prompt = $event->prompt;
        $name = class_basename($prompt->agent);
        $parentKey = ToolSpans::key($prompt->parentInvocationId, $prompt->parentToolInvocationId);

        $attributes = [
            'langfuse.observation.type' => 'agent',
            'gen_ai.operation.name' => 'invoke_agent',
            'gen_ai.agent.name' => $name,
        ];

        if ($this->spans->find($parentKey) === null) {
            $attributes['langfuse.trace.name'] = $name;
        }

        $this->spans->identify($id, $this->identity(
            $prompt->agent,
            $this->spans->identity($prompt->parentInvocationId),
        ));
        $span = $this->spans->start($id, "invoke_agent {$name}", $attributes, $parentKey);
        $this->writer->content($span, 'input', static fn(): string => $prompt->prompt);
    }

    public function finish(AgentPrompted $event): void
    {
        $span = $this->spans->find($event->invocationId);

        if ($span === null) {
            return;
        }

        $span->setAttributes($this->session($event->response->conversationId));

        $this->writer->content($span, 'output', static fn(): string => $event->response->text);
        $this->spans->endInvocation($event->invocationId);
    }

    public function fail(AgentFailed $event): void
    {
        $span = $this->spans->find($event->invocationId);

        if ($span === null) {
            return;
        }

        $span->setAttributes($this->session($this->conversation($event->prompt->agent)));
        $this->writer->failure($span, $event->exception);
        $this->spans->endInvocation($event->invocationId);
    }

    /**
     * IDs only: names and email addresses are never sent. A sub-agent inherits from its caller.
     *
     * @param  array<string, string>  $inherited
     * @return array<string, string>
     */
    private function identity(Agent $agent, array $inherited): array
    {
        $identity = [...$inherited, ...$this->session($this->conversation($agent))];
        $user = $this->participant($agent) ?? $inherited['user.id'] ?? $this->auth->guard()->id();

        if ($user !== null) {
            $identity['user.id'] = (string) $user;
        }

        return $identity;
    }

    private function conversation(Agent $agent): ?string
    {
        return method_exists($agent, 'currentConversation') ? $agent->currentConversation() : null;
    }

    private function participant(Agent $agent): string|int|null
    {
        $participant = method_exists($agent, 'conversationParticipant') ? $agent->conversationParticipant() : null;

        return $participant === null ? null : Conversation::participantKey($participant);
    }

    /** @return array<string, string> */
    private function session(?string $conversationId): array
    {
        if ($conversationId === null) {
            return [];
        }

        return ['session.id' => $conversationId, 'gen_ai.conversation.id' => $conversationId];
    }
}
