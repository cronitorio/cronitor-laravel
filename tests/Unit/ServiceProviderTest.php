<?php

namespace Cronitor\Laravel\Tests\Unit;

use Cronitor\Laravel\Console\SyncCommand;
use Cronitor\Laravel\Queue\QueueTelemetrySubscriber;
use Cronitor\Laravel\Scheduler\ScheduledTaskTelemetrySubscriber;
use Cronitor\Laravel\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function testQueueSubscriberIsRegistered(): void
    {
        $subscriber = $this->app->make(QueueTelemetrySubscriber::class);

        $this->assertInstanceOf(QueueTelemetrySubscriber::class, $subscriber);
    }

    public function testScheduledTaskSubscriberIsRegistered(): void
    {
        $subscriber = $this->app->make(ScheduledTaskTelemetrySubscriber::class);

        $this->assertInstanceOf(ScheduledTaskTelemetrySubscriber::class, $subscriber);
    }

    public function testSyncCommandIsResolvable(): void
    {
        $command = $this->app->make(SyncCommand::class);

        $this->assertInstanceOf(SyncCommand::class, $command);
    }
}
