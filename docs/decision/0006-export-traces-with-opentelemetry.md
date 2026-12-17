# 0006. Export traces with the OpenTelemetry SDK

- Status: Accepted
- Date: 2026-12-17
- Supersedes: none
- Superseded by: none

## Context

Craft's AI features run on `laravel/ai`, which fires events but records nothing. Traces must reach Langfuse and Anvia Lens ([product 0002](../product/0002-langfuse-and-anvia-lens-first.md)).

Two packages were considered. `anantrp/laravel-refract` leaves tool input and output blank in Lens and shows agent runs as model calls. `cristea-iulian/laravel-ai-otel` doesn't support the `laravel/ai` version in use.

## Decision

- Listen to `laravel/ai` events and create spans with `open-telemetry/sdk`.
- Send OTLP/HTTP JSON to `<baseUrl>/api/public/otel/v1/traces` with Basic auth. Both vendors accept it.
- Use `gen_ai.*` attributes, plus `langfuse.observation.*` for what Lens and Langfuse don't read from them.
- Use a private tracer provider. Don't register it globally.

## Consequences

- One exporter serves both vendors.
- We follow `laravel/ai` event changes and the unstable GenAI conventions ourselves.
- Sites get the OpenTelemetry packages. Composer may ask them to allow the `tbachert/spi` plugin; it isn't needed.

## Affects

- `composer.json`: `require`
- `src/Tracing/`, `src/Plugin.php`, `config/ai-observability.php`
