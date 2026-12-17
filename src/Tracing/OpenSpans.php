<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\Context\Context;

/** Spans waiting for their closing event, keyed `{invocation}` or `{invocation}/...`. */
class OpenSpans
{
    /** @var array<string, SpanInterface> */
    private array $spans = [];

    /** @var array<string, array<string, string>> */
    private array $identities = [];

    public function __construct(
        private readonly TracerInterface $tracer,
    ) {}

    /** @return array<string, string> */
    public function identity(?string $invocationId): array
    {
        return $this->identities[$invocationId ?? ''] ?? [];
    }

    /** @param array<string, string> $identity Added to every span of the invocation. */
    public function identify(string $invocationId, array $identity): void
    {
        $this->identities[$invocationId] = $identity;
    }

    /** @param array<string, string> $attributes */
    public function start(string $key, string $name, array $attributes, ?string $parentKey): SpanInterface
    {
        $this->abandon($key);

        $builder = $this->tracer->spanBuilder($name);
        $parent = $parentKey === null ? null : $this->find($parentKey);

        $builder->setParent($parent === null ? false : $parent->storeInContext(Context::getCurrent()));

        [$invocationId] = explode('/', $key, limit: 2);
        $span = $builder->startSpan();
        $span->setAttributes([...$attributes, ...$this->identity($invocationId)]);

        return $this->spans[$key] = $span;
    }

    public function find(string $key): ?SpanInterface
    {
        return $this->spans[$key] ?? null;
    }

    public function end(string $key): void
    {
        $this->find($key)?->end();

        unset($this->spans[$key]);
    }

    /** Ends an agent span, and any of its children that never finished. */
    public function endInvocation(string $invocationId): void
    {
        foreach (array_keys($this->spans) as $key) {
            if (!str_starts_with($key, "{$invocationId}/")) {
                continue;
            }

            $this->abandon($key);
        }

        $this->end($invocationId);

        unset($this->identities[$invocationId]);
    }

    public function abandonAll(): void
    {
        foreach (array_reverse(array_keys($this->spans)) as $key) {
            $this->abandon($key);
        }

        $this->identities = [];
    }

    private function abandon(string $key): void
    {
        $this->find($key)?->setAttribute('ai_observability.incomplete', true);
        $this->end($key);
    }
}
