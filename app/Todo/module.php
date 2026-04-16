<?php

declare(strict_types=1);

use App\Todo\Domain\TodoRepositoryInterface;
use App\Todo\Infrastructure\FileTodoRepository;

return [
    'bindings' => [
        TodoRepositoryInterface::class => FileTodoRepository::class,
    ],
];
