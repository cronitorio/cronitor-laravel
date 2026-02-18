# Cronitor Laravel

Laravel integration for Cronitor scheduler provisioning and runtime telemetry.

## Installation

```bash
composer require cronitor/laravel
```

Publish config:

```bash
php artisan vendor:publish --tag=cronitor-config
```

## What it does

1. Provisions monitors from Laravel scheduler definitions at deploy time.
2. Sends runtime telemetry for scheduled tasks (`run`, `complete`, `fail`).
3. Sends runtime telemetry for queue jobs (`run`, `complete`, `fail`).

## Basic configuration

```php
// config/cronitor.php
return [
    'enabled' => true,
    'api_key' => env('CRONITOR_API_KEY'),

    'queue_telemetry' => [
        'enabled' => true,
        'key_prefix' => 'queue',
    ],

    'schedule' => [
        'provisioning_enabled' => true,
        'telemetry_enabled' => true,
        'key_prefix' => 'schedule',
        'monitor_defaults' => [
            'notify' => ['devops-alerts'],
        ],
    ],
];
```

## Sync behavior

Sync is a deploy-time operation. It creates/updates Cronitor monitors directly from `Schedule::events()` so they appear in the dashboard immediately, before first execution. The sync payload includes each task's monitor `key`, display `name`, and cron `schedule`.

Dry run:

```bash
php artisan cronitor:sync --dry-run
```

Apply sync:

```bash
php artisan cronitor:sync
```

Backward-compatible aliases:

```bash
php artisan cronitor:provision
php artisan cronitor:sync-schedule
```

## Runtime telemetry behavior

### Scheduler events

- `ScheduledTaskStarting` -> `run`
- `ScheduledTaskFinished` -> `complete`
- `ScheduledTaskFailed` -> `fail`

### Queue events

- `JobProcessing` -> `run`
- `JobProcessed` -> `complete`
- `JobFailed` -> `fail`

## Deploy flow (recommended)

1. Deploy code with `cronitor/laravel` installed.
2. Run `php artisan cronitor:sync` during deploy.
3. Start/continue scheduler and queue workers. Runtime telemetry updates provisioned monitors.

## Docker testing

Run the package tests fully in Docker:

```bash
docker build -t cronitor-laravel-test .
docker run --rm cronitor-laravel-test
```

## Custom queue key contract

If your queued object implements `Cronitor\Laravel\Contracts\DefinesCronitorKey`, that key is used.

```php
use Cronitor\Laravel\Contracts\DefinesCronitorKey;

class ShipOrder implements DefinesCronitorKey
{
    public function cronitorKey(): string
    {
        return 'ship-order';
    }
}
```

## Additional docs

- `docs/architecture.md`
- `docs/migration-from-thenpingme.md`
- `docs/rollout-checklist.md`
