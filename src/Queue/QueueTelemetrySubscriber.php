<?php

namespace Cronitor\Laravel\Queue;

use Cronitor\Laravel\Support\JobKeyResolver;
use Cronitor\Laravel\Telemetry\TelemetryEmitter;
use Illuminate\Config\Repository as Config;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;

class QueueTelemetrySubscriber
{
    private array $startedAt = [];

    public function __construct(
        private Config $config,
        private TelemetryEmitter $telemetry
    ) {
    }

    public function subscribe($events): void
    {
        if (!$this->config->get('cronitor.queue_telemetry.enabled', true)) {
            return;
        }

        $events->listen(JobProcessing::class, [$this, 'handleJobProcessing']);
        $events->listen(JobProcessed::class, [$this, 'handleJobProcessed']);
        $events->listen(JobFailed::class, [$this, 'handleJobFailed']);
    }

    public function handleJobProcessing(JobProcessing $event): void
    {
        $context = $this->context($event);
        if ($this->shouldIgnore($context)) {
            return;
        }

        $this->startedAt[$context['series']] = microtime(true);

        $this->telemetry->ping(
            $context['key'],
            'run',
            $context['series'],
            ['attempt' => $context['attempt']]
        );
    }

    public function handleJobProcessed(JobProcessed $event): void
    {
        $context = $this->context($event);
        if ($this->shouldIgnore($context)) {
            return;
        }

        $duration = $this->finishDuration($context['series']);
        $metrics = ['attempt' => $context['attempt']];

        if ($duration !== null) {
            $metrics['duration'] = $duration;
        }

        $this->telemetry->ping(
            $context['key'],
            'complete',
            $context['series'],
            $metrics
        );
    }

    public function handleJobFailed(JobFailed $event): void
    {
        $context = $this->context($event);
        if ($this->shouldIgnore($context)) {
            return;
        }

        $duration = $this->finishDuration($context['series']);
        $metrics = ['attempt' => $context['attempt']];

        if ($duration !== null) {
            $metrics['duration'] = $duration;
        }

        $exceptionMessage = $event->exception?->getMessage();
        $message = is_string($exceptionMessage) && $exceptionMessage !== ''
            ? $this->truncateMessage($exceptionMessage)
            : null;

        $this->telemetry->ping($context['key'], 'fail', $context['series'], $metrics, $message);
    }

    private function context(object $event): array
    {
        $resolved = JobKeyResolver::resolve(
            $event,
            (string) $this->config->get('cronitor.queue_telemetry.key_prefix', ''),
            (array) $this->config->get('cronitor.queue_telemetry.key_overrides', [])
        );

        $attempt = $this->extractAttempt($event);
        $jobId = $this->extractJobId($event);
        $series = hash('sha256', $resolved['key'] . '|' . $jobId . '|' . $attempt);

        return [
            'key' => $resolved['key'],
            'raw_name' => $resolved['raw_name'],
            'attempt' => $attempt,
            'series' => $series,
        ];
    }

    private function extractAttempt(object $event): int
    {
        if (!property_exists($event, 'job') || !is_object($event->job) || !method_exists($event->job, 'attempts')) {
            return 1;
        }

        try {
            $attempt = (int) $event->job->attempts();
            return $attempt > 0 ? $attempt : 1;
        } catch (\Throwable) {
            return 1;
        }
    }

    private function extractJobId(object $event): string
    {
        if (!property_exists($event, 'job') || !is_object($event->job)) {
            return 'unknown-id';
        }

        $job = $event->job;

        foreach (['getJobId', 'uuid'] as $method) {
            if (method_exists($job, $method)) {
                try {
                    $value = $job->{$method}();
                    if (is_scalar($value) && (string) $value !== '') {
                        return (string) $value;
                    }
                } catch (\Throwable) {
                    // continue
                }
            }
        }

        if (method_exists($job, 'payload')) {
            try {
                $payload = $job->payload();
                if (is_array($payload)) {
                    foreach (['uuid', 'id'] as $field) {
                        if (isset($payload[$field]) && (string) $payload[$field] !== '') {
                            return (string) $payload[$field];
                        }
                    }
                }
            } catch (\Throwable) {
                // ignore payload parsing errors
            }
        }

        return spl_object_hash($job);
    }

    private function finishDuration(string $series): ?float
    {
        if (!isset($this->startedAt[$series])) {
            return null;
        }

        $startedAt = $this->startedAt[$series];
        unset($this->startedAt[$series]);

        $duration = microtime(true) - $startedAt;

        return $duration >= 0 ? round($duration, 6) : null;
    }

    private function shouldIgnore(array $context): bool
    {
        $ignored = (array) $this->config->get('cronitor.queue_telemetry.ignored_jobs', []);

        return in_array($context['raw_name'], $ignored, true)
            || in_array($context['key'], $ignored, true);
    }

    private function truncateMessage(string $message): string
    {
        $limit = (int) $this->config->get('cronitor.queue_telemetry.message_max_length', 1600);

        if ($limit <= 0 || strlen($message) <= $limit) {
            return $message;
        }

        return substr($message, 0, $limit);
    }
}
