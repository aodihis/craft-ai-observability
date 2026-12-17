# 0007. Send traces from a queue worker

- Status: Accepted
- Date: 2026-12-17
- Supersedes: none
- Superseded by: none

## Context

The exporter from [0006](0006-export-traces-with-opentelemetry.md) posted to the vendor after the response. The visitor didn't wait, but the PHP worker stayed busy, for seconds when the vendor was slow.

Queueing the `laravel/ai` listeners instead was turned down: the events hold live objects, and span order and timing would be lost.

## Decision

- Spans are built in the process that runs the agent, as before.
- The exporter's transport dispatches the encoded OTLP payload as a job. The job sends it over HTTP.
- Jobs go to their own `ai-observability` queue on the site's queue connection, run by a command-line worker.

## Consequences

- The model call costs one queue write per batch, after the response.
- Sites must run a worker for this queue, or nothing is sent.
- Failed sends are retried and kept in the failed jobs.
- Captured content is stored in the queue.
- A vendor's partial rejection of a batch is no longer logged.

## Affects

- `src/Tracing/`, `src/Plugin.php`, `src/Settings.php`, `config/ai-observability.php`
- `docs/rules/architecture.md`
