<?php

namespace Cronitor\Laravel\Telemetry;

use Cronitor\Client;
use Cronitor\Monitor;
use Illuminate\Config\Repository as Config;
use Psr\Log\LoggerInterface;
use Throwable;

class TelemetryEmitter
{
    private ?Client $client = null;

    public function __construct(
        private Config $config,
        private ?LoggerInterface $logger = null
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

    private function client(): Client
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $apiVersion = $this->config->get('cronitor.api_version') ?: null;
        $environment = $this->config->get('cronitor.environment') ?: null;

        $this->client = new Client($this->apiKey(), $apiVersion, $environment);

        return $this->client;
    }

    private function apiKey(): string
    {
        return (string) ($this->config->get('cronitor.api_key') ?: '');
    }
}
