<?php

return [
    'enabled' => env('CRONITOR_ENABLED', true),
    'api_key' => env('CRONITOR_API_KEY'),
    'api_version' => env('CRONITOR_API_VERSION'),
    'environment' => env('CRONITOR_ENVIRONMENT'),

    'queue_telemetry' => [
        'enabled' => env('CRONITOR_QUEUE_TELEMETRY_ENABLED', true),
        'key_prefix' => env('CRONITOR_QUEUE_KEY_PREFIX', ''),
        'key_overrides' => [],
        'ignored_jobs' => [],
        'message_max_length' => 1600,
    ],

    'schedule' => [
        'provisioning_enabled' => env('CRONITOR_SCHEDULE_PROVISIONING_ENABLED', true),
        'telemetry_enabled' => env('CRONITOR_SCHEDULE_TELEMETRY_ENABLED', true),
        'key_prefix' => env('CRONITOR_SCHEDULE_KEY_PREFIX', 'schedule'),
        'key_overrides' => [],
        'ignored_tasks' => [],
        'message_max_length' => 1600,
        'monitor_defaults' => [],
    ],
];
