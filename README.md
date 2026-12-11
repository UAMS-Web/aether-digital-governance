# Aether Digital Governance

The planned Control Panel tool will help editors find published entries that match configured words, phrases or patterns using the existing search index. The current package registers with Statamic. The feature is tracked in [issue #1](https://github.com/UAMS-Web/aether-digital-governance/issues/1).

## Requirements

PHP 8.4 or later and Statamic 6.35 or later.

## Installation

For local development, [connect the checkout to a Statamic host](docs/DEVELOPMENT.md) and require its development version from that host:

```bash
composer require uams-web/aether-digital-governance:@dev
```

## Development

Run `composer install`, then `npm ci`. Run `composer ci` and `npm run test:scripts` to check the package. The [submission checklist](docs/SUBMISSION.md) covers release and publication.
