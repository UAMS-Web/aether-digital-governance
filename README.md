# Aether Digital Governance

Find published entries that contain a configured word or phrase. Editors can open each match in the Statamic Control Panel.

## Requirements

PHP 8.4 or later and Statamic 6.35 or later.

## Installation

For local development, [connect the checkout to a Statamic host](docs/DEVELOPMENT.md) and require its development version from that host:

```bash
composer require uams-web/aether-digital-governance:@dev
```

## Search for a phrase

1. Run `php artisan vendor:publish --tag=aether-digital-governance-config` in the host.
2. Set `'phrases' => ['contact the office', 'old department name']` in `config/aether-digital-governance.php`.
3. Build the site's local `default` index with `php please search:update default`. Its configured fields determine which text can match.
4. Grant editors the **Access Content policy search utility** permission. Open **Utilities > Content policy search**, select a phrase and choose **Search**.

The search matches literal text within an indexed value, ignoring capitalization. Results include only published entries the current editor can view. The utility shows up to 50 matches per page.

## Development

Run `composer install`, then `npm ci`. Run `composer ci` and `npm run test:scripts` to check the package. The [submission checklist](docs/SUBMISSION.md) covers release and publication.
