<?php

return [
    'enabled' => env('CRONITOR_ENABLED', true),
    'api_key' => env('CRONITOR_API_KEY'),
    'api_version' => env('CRONITOR_API_VERSION'),
    'environment' => env('CRONITOR_ENVIRONMENT'),

    'queue_telemetry' => [
        'key_overrides' => [],
        'ignored_jobs' => [],
        'message_max_length' => 1600,
    ],

    // Applied to monitors created by `cronitor:sync`.
    'monitor_defaults' => [],

    'schedule' => [
        'key_overrides' => [],
        'ignored_tasks' => [],
        'message_max_length' => 1600,
    ],
];
