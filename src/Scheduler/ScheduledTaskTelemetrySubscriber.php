<?php

namespace Cronitor\Laravel\Scheduler;

use Cronitor\Laravel\Telemetry\TelemetryEmitter;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;

class ScheduledTaskTelemetrySubscriber
{
    private const FAILURE_MESSAGE_LIMIT = 1600;

    private array $seriesByToken = [];
    private array $startedAtByToken = [];

    public function __construct(
        private ScheduledTaskResolver $resolver,
        private TelemetryEmitter $telemetry
    ) {
    }

    public function subscribe($events): void
    {
        $events->listen(ScheduledTaskStarting::class, [$this, 'handleStarting']);
        $events->listen(ScheduledTaskFinished::class, [$this, 'handleFinished']);
        $events->listen(ScheduledTaskFailed::class, [$this, 'handleFailed']);
    }

    public function handleStarting(ScheduledTaskStarting $event): void
    {
        $resolved = $this->resolver->resolve($event->task);
        if ($this->resolver->isIgnored($resolved)) {
            return;
        }

        $token = $this->token($event->task);
        $series = hash('sha256', $resolved['key'] . '|' . $token . '|' . microtime(true));

        $this->seriesByToken[$token] = $series;
        $this->startedAtByToken[$token] = microtime(true);

        $this->telemetry->ping(
            $resolved['key'],
            'run',
            $series,
            []
        );
    }

    public function handleFinished(ScheduledTaskFinished $event): void
    {
        $resolved = $this->resolver->resolve($event->task);
        if ($this->resolver->isIgnored($resolved)) {
            return;
        }

        $token = $this->token($event->task);
        $series = $this->seriesByToken[$token] ?? hash('sha256', $resolved['key'] . '|' . $token);

        $metrics = ['duration' => round($event->runtime, 6)];
        $this->telemetry->ping(
            $resolved['key'],
            'complete',
            $series,
            $metrics
        );

        unset($this->seriesByToken[$token], $this->startedAtByToken[$token]);
    }

    public function handleFailed(ScheduledTaskFailed $event): void
    {
        $resolved = $this->resolver->resolve($event->task);
        if ($this->resolver->isIgnored($resolved)) {
            return;
        }

        $token = $this->token($event->task);
        $series = $this->seriesByToken[$token] ?? hash('sha256', $resolved['key'] . '|' . $token);

        $metrics = [];
        if (isset($this->startedAtByToken[$token])) {
            $metrics['duration'] = round(microtime(true) - $this->startedAtByToken[$token], 6);
        }

        $exceptionMessage = $event->exception->getMessage();
        $message = $exceptionMessage !== ''
            ? $this->truncateMessage($exceptionMessage)
            : null;
        $this->telemetry->ping($resolved['key'], 'fail', $series, $metrics, $message);

        if ($event->exception instanceof \Throwable) {
            $this->telemetry->captureException(
                $event->exception,
                $resolved['key'],
                $series,
                'cronitor.laravel.scheduler'
            );
        }

        unset($this->seriesByToken[$token], $this->startedAtByToken[$token]);
    }

    private function token(object $task): string
    {
        return spl_object_hash($task);
    }

    private function truncateMessage(string $message): string
    {
        $limit = self::FAILURE_MESSAGE_LIMIT;

        if ($limit <= 0 || strlen($message) <= $limit) {
            return $message;
        }

        return substr($message, 0, $limit);
    }
}
