# Review lenses

Each lens is a separate pass over the diff. Report only what the changed code actually does. A checklist item is a prompt to look, not a finding.

## Security

- Untrusted input reaching a query, shell command, file path, URL, template or `eval`-like sink without validation or parameter binding.
- Missing or wrong authentication and authorization on routes and controllers, including permission checks and IDs supplied by the client.
- Secrets, tokens or personal data in code, logs, error messages, responses, URLs or exported telemetry.
- Unescaped output in Twig or Blade, missing CSRF protection, unsafe `unserialize`, open redirects, SSRF and path traversal.
- Prompts that include untrusted content with tool access, and model output used as a command or query without validation.
- New dependencies or version changes with known problems.

## Correctness

- Logic that does not match the stated intent, the types, or the product docs in `docs/product/`.
- Off-by-one errors, wrong operators, inverted conditions, loose comparisons, and unhandled `null`, empty or duplicate values.
- Events that arrive out of order, twice or never, and state that survives from one request or queue job to the next.
- Changed behavior that callers or tests still assume. Search for callers.
- Error paths that swallow errors, return success after a failure, or leave partial state.
- Tests that do not assert the behavior they claim to cover, and changed behavior without a test.

## Performance

- Queries or calls inside loops (N+1), missing indexes for new query patterns, and unbounded result sets.
- Work added to every request or boot of the host site, and network calls made before the response is sent.
- Unbounded memory growth, especially in long-running queue workers.

Report a performance finding only when the cost scales with input size or traffic. Do not micro-optimize.

## Maintainability

- Violations of `docs/rules/` and accepted decisions in `docs/decision/`.
- Code placed in the wrong folder or layer, or that wraps or copies what Craft or Laravel already provides.
- Names that mislead, duplicated logic that should share one implementation, and methods that do several unrelated things.
- Comments that break the house rules: inline comments, comments that narrate changes, or comments that restate the code.
- Behavior that changed without the matching update in `docs/` or `README.md`.

## Reliability and resilience

- External calls without a timeout, and retries without backoff, a limit or idempotency.
- A failure in the plugin that can break the host site's request, queue job or agent run.
- Missing cleanup of handles and listeners, and shutdown that drops buffered data.
- Errors that are not logged with enough context.
- Migrations that `Install.php` does not mirror, or that lock large tables.
- Configuration that has no safe default, or a missing setting that fails late or loudly.

## Simplification pass

Behavior-preserving cleanups on the changed code only.

- **Reuse:** Craft, Laravel or an installed package already does this.
- **Dead code:** unused methods, parameters, branches, flags and imports introduced or exposed by the change.
- **Needless abstraction:** a wrapper, option, generic or layer with a single use.
- **Redundant state:** state that can be derived from other state, and duplicated sources of truth.
- **Control flow:** deep nesting that early returns would flatten, and conditions that can be merged.
- **Efficiency:** adjacent passes over the same array that can be one pass, subject to the lint rules.

Do not simplify in a way that changes behavior, widens the diff beyond the changed code, or conflicts with a lint rule in `mago.toml` or `tools/mago-rules/`.
