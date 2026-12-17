# Release Notes for AI Observability

## 1.0.0-beta.1 - 2026-12-17

### Added

- Traces for `laravel/ai` agent runs, including the Craft Assistant: model calls, tool calls, sub-agents and errors, with token counts, the conversation ID and the Craft user ID.
- Export over OpenTelemetry (OTLP/HTTP) to Langfuse or Anvia Lens.
- Sending from a queue worker on its own `ai-observability` queue.
- Content capture for prompts, responses, system instructions, tool arguments and results, and error messages. Off by default.
