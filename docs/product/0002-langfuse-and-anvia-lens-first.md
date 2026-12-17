# 0002. Support Langfuse and Anvia Lens first

- Status: Accepted
- Date: 2026-12-17
- Supersedes: none
- Superseded by: none

## Context

Site owners want to see what their AI features do, in an observability tool of their choice.

## Decision

- Support Langfuse and Anvia Lens first, one destination per site.
- Send no prompt or response content unless the site turns it on.
- Configure through a config file. No control panel screen yet.

## Consequences

- Other OTLP vendors may work if they accept the same path and auth, but aren't supported.
- Sites without access to `config/` can't set the plugin up.

## Affects

- `README.md`
- [Engineering 0006](../decision/0006-export-traces-with-opentelemetry.md)
