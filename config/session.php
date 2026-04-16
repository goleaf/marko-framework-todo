<?php

declare(strict_types=1);

return [
    'path' => __DIR__ . '/../storage/sessions',
    'cookie' => [
        'secure' => (bool) env('SESSION_SECURE_COOKIE', false),
    ],
];
