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
4. Captures unhandled exceptions from failed queue jobs and scheduled tasks to Cronitor Error Tracking when an ingest key is configured.

## Settings reference

```php
// config/cronitor.php
return [
    'enabled' => env('CRONITOR_ENABLED', true),
    'api_key' => env('CRONITOR_API_KEY'),
    'api_version' => env('CRONITOR_API_VERSION'),
    'environment' => env('CRONITOR_ENVIRONMENT'),
    'ingest_key' => env('CRONITOR_INGEST_KEY'),
    'ingest_url' => env('CRONITOR_INGEST_URL'),
    'release' => env('CRONITOR_RELEASE'),
    'capture_exceptions' => env('CRONITOR_CAPTURE_EXCEPTIONS', true),

    'monitor_defaults' => [],
    'ignored_jobs' => [],
    'ignored_tasks' => [],
];
```

`enabled`
- Type: `bool`
- Default: `true` (`CRONITOR_ENABLED`)
- Global on/off switch for the package.

`api_key`
- Type: `string`
- Default: `null` (`CRONITOR_API_KEY`)
- Required for `cronitor:sync` and runtime telemetry pings.

`api_version`
- Type: `string|null`
- Default: `null` (`CRONITOR_API_VERSION`)
- Optional API version passed to the Cronitor client.

`environment`
- Type: `string|null`
- Default: `null` (`CRONITOR_ENVIRONMENT`)
- Optional environment tag passed to the Cronitor client.

`ingest_key`
- Type: `string|null`
- Default: `null` (`CRONITOR_INGEST_KEY`)
- Error App ingest key. When set, failed queue jobs and scheduled tasks send error events with full stack traces linked to the monitor and run series.

`ingest_url`
- Type: `string|null`
- Default: `null` (`CRONITOR_INGEST_URL`)
- Optional ingest host for pings and error events (defaults to `https://cronitor.link`; EU accounts use `https://eu.cronitor.link`).

`release`
- Type: `string|null`
- Default: `null` (`CRONITOR_RELEASE`)
- Optional application release version attached to captured error events.

`capture_exceptions`
- Type: `bool`
- Default: `true` (`CRONITOR_CAPTURE_EXCEPTIONS`)
- Automatically capture unhandled exceptions on `JobFailed` and `ScheduledTaskFailed`. Does nothing unless `ingest_key` is set.

`monitor_defaults`
- Type: `array`
- Default: `[]`
- Default fields merged into every monitor created by `cronitor:sync`.
- Common fields:
  - `notify` (`string[]`) notification list keys.
  - `group` (`string`) Cronitor group key.
- Reserved fields are ignored from this block: `key`, `type`, `name`, `schedule`.

`ignored_jobs`
- Type: `string[]`
- Default: `[]`
- Skip queue telemetry for matching queue raw names or resolved keys.

`ignored_tasks`
- Type: `string[]`
- Default: `[]`
- Skip scheduler sync and scheduler telemetry for matching task summary or key.

Example:

```php
'monitor_defaults' => [
    'notify' => ['devops-alerts'],
    'group' => 'platform-jobs',
],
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

## Runtime telemetry behavior

### Scheduler events

- `ScheduledTaskStarting` -> `run`
- `ScheduledTaskFinished` -> `complete`
- `ScheduledTaskFailed` -> `fail` (+ error event when `ingest_key` is set)

### Queue events

- `JobProcessing` -> `run`
- `JobProcessed` -> `complete`
- `JobFailed` -> `fail` (+ error event when `ingest_key` is set)

### Manual error capture

You can inject `Cronitor\Client` from the Laravel service container to capture exceptions or messages manually. Exceptions captured manually on the shared client are not sent a second time if the job subsequently fails.

```php
use Cronitor\Client;

$cronitor = app(Client::class);
$cronitor->captureException($exception);
$cronitor->captureMessage('Payment gateway degraded', ['level' => 'warning']);
```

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
- `docs/rollout-checklist.md`
