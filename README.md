# AI Observability

AI observability for Craft CMS 6.

## Requirements

- PHP 8.5+
- Craft CMS 6.0.0-beta.1+

## Local installation

From your Craft project, point Composer at this folder:

```sh
composer config repositories.ai-observability path ../craft-ai-observability
composer require aodihis/craft-ai-observability:@dev
php artisan craft:plugin:install ai-observability
```

## Development

Lint and format with [Mago](https://mago.carthage.software), using the house rules from [aodihis/lint-rules](https://github.com/aodihis/lint-rules) (submodule in `tools/lint-rules`).

```sh
git submodule update --init
composer install
composer lint       # default Mago rules plus aodihis/* rules
composer fmt        # format
composer fmt:check  # check formatting only
```
