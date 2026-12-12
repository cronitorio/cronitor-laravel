# Cronitor Laravel (Deprecated)

> **Deprecated:** `cronitor/laravel` is deprecated and maintained only as a thin compatibility shim. All Laravel integration code now lives directly in [`cronitor/cronitor-php`](https://github.com/cronitorio/cronitor-php).

## Migrating to `cronitor/cronitor-php`

Install `cronitor/cronitor-php` directly and remove this package:

```bash
composer require cronitor/cronitor-php
composer remove cronitor/laravel
```

- `Cronitor\Laravel\CronitorServiceProvider` is auto-discovered by `cronitor/cronitor-php`.
- `Cronitor\Laravel\*` class names, `config/cronitor.php`, and the `cronitor-config` publish tag are unchanged, so no application code changes are needed.
- Requires `cronitor/cronitor-php` 1.6 or later, where the Laravel integration lives.
- **Queue and scheduler monitoring:** in `cronitor/cronitor-php` 1.6, monitoring pings and `cronitor:sync` are on by default only while `cronitor/laravel` is installed. If you remove this package, set `'monitoring' => true` in `config/cronitor.php` to keep them. Error capture is unaffected.
- **`dont-discover`:** if your `composer.json` has `"dont-discover": ["cronitor/laravel"]`, change it to `"dont-discover": ["cronitor/cronitor-php"]`. The provider is now discovered from `cronitor/cronitor-php`.
- Existing installs that upgrade to `cronitor/laravel` 0.3+ keep working with no duplicate provider registration or double-sent events, and keep their monitoring pings.

## Documentation

See the [`cronitor/cronitor-php` Laravel integration documentation](https://github.com/cronitorio/cronitor-php#laravel-integration), including:

- [Architecture](https://github.com/cronitorio/cronitor-php/blob/master/docs/laravel/architecture.md)
- [Rollout checklist](https://github.com/cronitorio/cronitor-php/blob/master/docs/laravel/rollout-checklist.md)

## Release note

Until `cronitor/cronitor-php` `1.6` is tagged, `composer.json` pins `"cronitor/cronitor-php": "dev-laravel-integration as 1.6.0"` using a VCS repository with `"minimum-stability": "dev"` and `"prefer-stable": true`. Once `cronitor/cronitor-php` `1.6` is released, this will be switched to `"^1.6"` and the VCS repository and `minimum-stability` entries removed.
