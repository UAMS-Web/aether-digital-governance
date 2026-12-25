# Aether Digital Governance

Find published entries that contain a configured word or phrase. Editors can open each match in the Statamic Control Panel.

## Requirements

PHP 8.4 or later and Statamic 6.43.2 or later.

## Installation

Install the add-on from your Statamic project:

```bash
composer require uams-web/aether-digital-governance
```

For local development, [connect the checkout to a Statamic host](docs/DEVELOPMENT.md) and require its development version from that host:

```bash
composer require uams-web/aether-digital-governance:@dev
```

## Search for a phrase

1. Run `php artisan vendor:publish --tag=aether-digital-governance-config` in the host.
2. Set `'phrases' => ['contact the office', 'old department name']` in `config/aether-digital-governance.php`.
3. Build the dedicated policy index with `php please search:update aether_policy`. The add-on registers this index when phrases are configured. It works with any driver for the site's public search.
4. Grant editors the **Access Content Policy Search utility** permission. Open **Utilities > Content Policy Search**, select a phrase and choose **Search**.

The policy index covers titles, page blocks, article text, intros and excerpts, descriptions, and profile biographies. The `search_fields` list in the add-on configuration controls which entry fields are searched. Rebuild the policy index after changing that list.

The search matches literal text within an indexed value, ignoring capitalization. Results include only published entries the current editor can view. The utility shows up to 50 matches per page.

## Development

Run `composer install`, then `npm ci`. Run `composer ci` and `npm run test:scripts` to check the package. The [submission checklist](docs/SUBMISSION.md) covers release and publication.
