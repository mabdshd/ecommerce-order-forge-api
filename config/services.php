<?php

declare(strict_types=1);

return [
    'payment' => [
        'provider' => env('PAYMENT_PROVIDER', 'fake'),
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
        'webhook_tolerance' => (int) env('PAYMENT_WEBHOOK_TOLERANCE', 300),
    ],
    'orderforge' => [
        'idempotency_ttl' => (int) env('ORDER_IDEMPOTENCY_TTL', 86400),
        'outbox_batch_size' => (int) env('OUTBOX_BATCH_SIZE', 100),
    ],
];
