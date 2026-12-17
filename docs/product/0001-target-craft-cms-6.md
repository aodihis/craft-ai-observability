# 0001. Build AI observability for Craft CMS 6

- Status: Accepted
- Date: 2026-12-17
- Supersedes: none
- Superseded by: none

## Context

The product is AI observability delivered as a Craft CMS plugin.

## Decision

Support Craft CMS `^6.0.0-beta.1`. Don't support Craft 5 or earlier.

## Consequences

- The plugin follows Craft 6 APIs, with no compatibility layer for older versions.
- While Craft 6 is in beta, its APIs may change under us.

## Affects

- `composer.json`: `require.craftcms/cms`, `minimum-stability`
- `README.md`: requirements
- [Engineering 0001](../decision/0001-require-php-8-5.md)
