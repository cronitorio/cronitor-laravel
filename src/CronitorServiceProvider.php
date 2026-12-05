<?php

namespace Cronitor\Laravel;

use Cronitor\Client;
use Cronitor\Laravel\Console\SyncCommand;
use Cronitor\Laravel\Queue\QueueTelemetrySubscriber;
use Cronitor\Laravel\Scheduler\ScheduleProvisioner;
use Cronitor\Laravel\Scheduler\ScheduledTaskResolver;
use Cronitor\Laravel\Scheduler\ScheduledTaskTelemetrySubscriber;
use Cronitor\Laravel\Telemetry\TelemetryEmitter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

class CronitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/cronitor.php', 'cronitor');

        $this->app->singleton(TelemetryEmitter::class, function ($app) {
            $logger = $app->bound('log') ? $app->make('log') : null;

            return new TelemetryEmitter($app['config'], $logger);
        });

        $this->app->singleton(Client::class, function ($app) {
            return $app->make(TelemetryEmitter::class)->client();
        });

        $this->app->singleton(ScheduledTaskResolver::class, function ($app) {
            return new ScheduledTaskResolver($app['config']);
        });

        $this->app->singleton(ScheduleProvisioner::class, function ($app) {
            return new ScheduleProvisioner($app['config'], $app->make(ScheduledTaskResolver::class));
        });

        $this->app->singleton(QueueTelemetrySubscriber::class, function ($app) {
            return new QueueTelemetrySubscriber(
                $app['config'],
                $app->make(TelemetryEmitter::class)
            );
        });

        $this->app->singleton(ScheduledTaskTelemetrySubscriber::class, function ($app) {
            return new ScheduledTaskTelemetrySubscriber(
                $app->make(ScheduledTaskResolver::class),
                $app->make(TelemetryEmitter::class)
            );
        });
    }

    public function boot(): void
    {
        if (function_exists('config_path')) {
            $this->publishes([
                __DIR__ . '/../config/cronitor.php' => config_path('cronitor.php'),
            ], 'cronitor-config');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncCommand::class,
            ]);
        }

        if (!config('cronitor.enabled', true)) {
            return;
        }

        /** @var Dispatcher $events */
        $events = $this->app['events'];
        $events->subscribe(QueueTelemetrySubscriber::class);
        $events->subscribe(ScheduledTaskTelemetrySubscriber::class);
    }
}
