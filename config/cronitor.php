<?php

return [
    'enabled' => env('CRONITOR_ENABLED', true),
    'api_key' => env('CRONITOR_API_KEY'),
    'api_version' => env('CRONITOR_API_VERSION'),
    'environment' => env('CRONITOR_ENVIRONMENT'),
    'ingest_key' => env('CRONITOR_INGEST_KEY'),
    'ingest_url' => env('CRONITOR_INGEST_URL'),
    'release' => env('CRONITOR_RELEASE'),
    'capture_exceptions' => env('CRONITOR_CAPTURE_EXCEPTIONS', true),

    // Applied to monitors created by `cronitor:sync`.
    'monitor_defaults' => [],

    // Ignore queue telemetry for matching raw names or resolved keys.
    'ignored_jobs' => [],

    // Ignore schedule sync + telemetry for matching task summaries or keys.
    'ignored_tasks' => [],
];
