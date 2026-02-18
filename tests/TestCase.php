<?php

namespace Cronitor\Laravel\Tests;

use Cronitor\Laravel\CronitorServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            CronitorServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('cronitor.enabled', true);
        $app['config']->set('cronitor.queue_telemetry.enabled', true);
        $app['config']->set('cronitor.schedule.provisioning_enabled', true);
        $app['config']->set('cronitor.schedule.telemetry_enabled', true);
    }
}
