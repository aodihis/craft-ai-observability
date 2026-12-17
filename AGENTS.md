# AGENTS.md

Constraints for agents working in this repo.

## Keep it dead simple

- Build only what the task asks for. No speculative features, options, abstractions or placeholders.
- Before writing something yourself, use the first of these that does the job:
  1. Craft or Laravel.
  2. A package already installed.
  3. A maintained third-party package.
  4. Your own code, as small as possible.
- Don't wrap a package or framework API unless the wrapper removes real duplication.
- If two solutions work, pick the one with less code.

## Work with the docs

Before changing code, read the rules that apply:

| Working on | Read |
| :--- | :--- |
| Anything | [`docs/rules/architecture.md`](docs/rules/architecture.md) |
| PHP | [`docs/rules/backend.md`](docs/rules/backend.md), [`docs/rules/code-style.md`](docs/rules/code-style.md) |
| Screens and assets | [`docs/rules/frontend.md`](docs/rules/frontend.md) |
| Dependencies and shipped files | [`docs/rules/packages.md`](docs/rules/packages.md) |

- Check [`docs/decision`](docs/decision) and [`docs/product`](docs/product) before proposing an approach. Don't reopen an `Accepted` or `Rejected` record without new facts.
- If the task conflicts with a rule or decision, say so and ask before going on.
- Record a new decision when you add a layer, storage engine, external service or frontend stack, or change an existing decision. Follow the format in [`docs/README.md`](docs/README.md).
- Never rewrite an accepted record. Supersede it.
- Update the affected docs in the same change as the code.
- Keep docs short. Say each thing in one place and link to it.

## Hard limits

- Don't edit `vendor/`, or `tools/mago-rules` (a copy of upstream).
- Don't silence or relax a lint rule to make a check pass.
- Don't commit `composer.lock`.
- Don't commit or push unless asked.

## Before you finish

```sh
composer lint
composer fmt:check
```

Both must pass. If you couldn't run them, say so.
