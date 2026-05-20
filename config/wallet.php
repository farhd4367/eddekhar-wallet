<?php

return [
    'idempotency_key_ttl_hours' => (int) env('IDEMPOTENCY_KEY_TTL_HOURS', 24),

    'supported_currencies' => ['SAR', 'USD', 'EUR', 'GBP', 'AED'],

    'bank_provider' => [
        'url'     => env('BANK_PROVIDER_URL'),
        'api_key' => env('BANK_PROVIDER_API_KEY'),
        'timeout' => (int) env('BANK_PROVIDER_TIMEOUT', 30),
    ],

    'payroll_provider' => [
        'secret'              => env('PAYROLL_PROVIDER_SECRET'),
        'webhook_tolerance'   => (int) env('PAYROLL_WEBHOOK_TOLERANCE_SECONDS', 300),
    ],
];
