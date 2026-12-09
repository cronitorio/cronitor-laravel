<?php

namespace Cronitor\Laravel\Tests\Unit;

use Cronitor\Client;
use Cronitor\Laravel\Console\SyncCommand;
use Cronitor\Laravel\CronitorServiceProvider;
use Cronitor\Laravel\Queue\QueueTelemetrySubscriber;
use Cronitor\Laravel\Scheduler\ScheduledTaskTelemetrySubscriber;
use Cronitor\Laravel\Telemetry\TelemetryEmitter;
use Cronitor\Laravel\Tests\TestCase;
use Cronitor\Transport;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessing;
use RuntimeException;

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

    public function testClientIsBoundToSharedTelemetryClient(): void
    {
        $this->app['config']->set('cronitor.ingest_key', 'ing_shared');

        $client = $this->app->make(Client::class);
        $emitter = $this->app->make(TelemetryEmitter::class);

        $this->assertSame($emitter->client(), $client);
        $this->assertSame('ing_shared', $client->ingestKey);
    }

    public function testProviderRegistersOnceAndFailedQueuedJobProducesSingleEvent(): void
    {
        $root = dirname(__DIR__, 2);
        $composer = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertEmpty($composer['extra']['laravel']['providers'] ?? []);

        $manifestPath = sys_get_temp_dir() . '/cronitor-laravel-packages-' . uniqid('', true) . '.php';

        try {
            $manifest = new PackageManifest(new Filesystem(), $root, $manifestPath);
            $manifest->build();

            $discovered = array_values(array_filter(
                $manifest->providers(),
                static fn (string $provider): bool => $provider === CronitorServiceProvider::class
            ));
            $this->assertSame([CronitorServiceProvider::class], $discovered);
        } finally {
            @unlink($manifestPath);
        }

        $this->app->register(CronitorServiceProvider::class);
        $this->assertCount(1, $this->app->getProviders(CronitorServiceProvider::class));

        $sent = [];
        $this->app['config']->set('cronitor.api_key', null);
        $this->app['config']->set('cronitor.ingest_key', 'ing_compat_once');
        $this->app['config']->set('cronitor.capture_exceptions', true);

        $this->app->make(Client::class)->setTransport(new Transport(
            static function (string $url, string $body, array $headers, float $timeout) use (&$sent): array {
                $sent[] = ['url' => $url, 'body' => $body];

                return ['code' => 200, 'headers' => []];
            }
        ));

        $job = $this->createStub(Job::class);
        $job->method('resolveName')->willReturn('App\\Jobs\\SendInvoice');
        $job->method('getJobId')->willReturn('job-compat-1');
        $job->method('attempts')->willReturn(1);

        $this->app['events']->dispatch(new JobProcessing('redis', $job));
        $this->app['events']->dispatch(new JobFailed('redis', $job, new RuntimeException('boom')));

        $this->assertCount(1, $sent);
    }
}
