# 0008. Run checks in GitHub Actions

- Status: Accepted
- Date: 2026-12-17
- Supersedes: none
- Superseded by: none

## Context

Lint and tests ran only on a contributor's machine, so a pull request could be merged without them.

## Decision

Run `composer lint`, `composer fmt:check` and `composer test` in GitHub Actions on every pull request and on `main`, on PHP 8.5.

`composer.lock` isn't committed, so each run resolves the newest versions Composer allows. While the Craft betas need a library with security advisories, that is `craftcms/cms` `6.x-dev`.

## Consequences

- A pull request shows whether it passes before it is merged.
- A change upstream can fail a run that no commit here caused.

## Affects

- `.github/workflows/ci.yml`
