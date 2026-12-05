<?php

namespace Cronitor\Laravel\Telemetry;

use Cronitor\Client;
use Cronitor\Monitor;
use Illuminate\Config\Repository as Config;
use Psr\Log\LoggerInterface;
use Throwable;

class TelemetryEmitter
{
    public function __construct(
        private Config $config,
        private ?LoggerInterface $logger = null,
        private ?Client $client = null
    ) {
    }

    public function ping(
        string $key,
        string $state,
        string $series,
        array $metrics = [],
        ?string $message = null
    ): bool {
        if ($key === '' || !$this->config->get('cronitor.enabled', true)) {
            return false;
        }

        if ($this->apiKey() === '') {
            return false;
        }

        $params = [
            'state' => $state,
            'series' => $series,
            // Disable retries for worker safety; we do not want blocking backoff in app runtime.
            'retryCount' => Monitor::PING_RETRY_THRESHOLD,
        ];

        if (!empty($metrics)) {
            $params['metrics'] = $metrics;
        }

        if ($message !== null && $message !== '') {
            $params['message'] = $message;
        }

        try {
            return (bool) $this->client()->monitor($key)->ping($params);
        } catch (Throwable $e) {
            $this->logger?->warning('Cronitor telemetry ping failed', [
                'key' => $key,
                'state' => $state,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function captureException(
        Throwable $exception,
        string $key,
        string $series,
        string $mechanism = 'cronitor.laravel'
    ): ?string {
        if ($key === '' || !$this->config->get('cronitor.enabled', true)) {
            return null;
        }

        if (!$this->config->get('cronitor.capture_exceptions', true)) {
            return null;
        }

        try {
            $client = $this->client();
            if ($client->wasCaptured($exception) || $client->envelopeCredentials() === null) {
                return null;
            }

            return $client->captureException($exception, [
                'monitor' => $key,
                'series' => $series,
                'env' => $client->environment,
                'mechanism' => $mechanism,
                'handled' => false,
            ]);
        } catch (Throwable $e) {
            $this->logger?->warning('Cronitor error capture failed', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function client(): Client
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $options = [
            'apiVersion' => $this->config->get('cronitor.api_version') ?: null,
            'environment' => $this->config->get('cronitor.environment') ?: null,
            'ingestKey' => $this->config->get('cronitor.ingest_key') ?: null,
            'ingestUrl' => $this->config->get('cronitor.ingest_url') ?: null,
            'release' => $this->config->get('cronitor.release') ?: null,
            'captureExceptions' => (bool) $this->config->get('cronitor.capture_exceptions', true),
        ];

        $this->client = new Client($this->apiKey() ?: null, $options);

        return $this->client;
    }

    private function apiKey(): string
    {
        return (string) ($this->config->get('cronitor.api_key') ?: '');
    }
}
