# Migration from thenpingme-laravel

`thenpingme-laravel` was scheduler-task focused. `cronitor/laravel` uses a sync-first scheduler model plus runtime telemetry.

## 1. Remove legacy integration

- Remove `thenpingme/laravel` from `composer.json`.
- Remove legacy task ping wrappers from `App\Console\Kernel`.

## 2. Install and configure

```bash
composer require cronitor/laravel
php artisan vendor:publish --tag=cronitor-config
```

Set `.env` values:

```dotenv
CRONITOR_API_KEY=...
CRONITOR_ENABLED=true
CRONITOR_SCHEDULE_PROVISIONING_ENABLED=true
CRONITOR_SCHEDULE_TELEMETRY_ENABLED=true
CRONITOR_QUEUE_TELEMETRY_ENABLED=true
```

## 3. Validate sync output

```bash
php artisan cronitor:sync --dry-run
```

## 4. Apply sync

```bash
php artisan cronitor:sync
```

## 5. Add deploy hook

Run `php artisan cronitor:sync` in your deployment pipeline so new/updated scheduled tasks appear immediately in Cronitor.

## Notes

- Sync and telemetry are intentionally separate.
- Queue jobs continue to send runtime telemetry through queue lifecycle events.
- Aliases `cronitor:provision` and `cronitor:sync-schedule` remain available.
