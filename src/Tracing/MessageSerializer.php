<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use JsonSerializable;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use Stringable;

/** Turns captured content into attribute strings. Attachments are left out. */
class MessageSerializer
{
    public function text(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if ($value instanceof Stringable && !$value instanceof JsonSerializable) {
            return (string) $value;
        }

        return $this->json($value);
    }

    private function json(mixed $value): string
    {
        return (string) json_encode(
            $value,
            JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
            | JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );
    }

    /** @param Message[] $messages */
    public function conversation(string $instructions, array $messages): string
    {
        $chat = $instructions === '' ? [] : [['role' => 'system', 'content' => $instructions]];

        foreach ($messages as $message) {
            array_push($chat, ...$this->entries($message));
        }

        return $this->text($chat);
    }

    /** @return list<array<string, mixed>> */
    private function entries(Message $message): array
    {
        if ($message instanceof ToolResultMessage) {
            return array_values(
                $message->toolResults->map(fn(ToolResult $result): array => [
                    'role' => 'tool',
                    'name' => $result->name,
                    'tool_call_id' => $result->id,
                    'content' => $this->text($result->result),
                ])->all(),
            );
        }

        $entry = ['role' => $message->role->value, 'content' => $message->content];

        if ($message instanceof AssistantMessage && $message->toolCalls->isNotEmpty()) {
            $entry['tool_calls'] = $this->toolCalls($message->toolCalls->all());
        }

        return [$entry];
    }

    /** @param ToolCall[] $toolCalls */
    public function reply(string $text, array $toolCalls): string
    {
        if ($toolCalls === []) {
            return $text;
        }

        return $this->text([
            'role' => 'assistant',
            'content' => $text,
            'tool_calls' => $this->toolCalls($toolCalls),
        ]);
    }

    /**
     * @param  ToolCall[]  $toolCalls
     * @return list<array{id: string, name: string, arguments: array<array-key, mixed>}>
     */
    private function toolCalls(array $toolCalls): array
    {
        return array_values(array_map(static fn(ToolCall $call): array => [
            'id' => $call->id,
            'name' => $call->name,
            'arguments' => $call->arguments,
        ], $toolCalls));
    }
}
