<?php

declare(strict_types=1);

namespace App\Todo\Domain;

use RuntimeException;

final class TodoNotFoundException extends RuntimeException
{
    public function __construct(int $id)
    {
        parent::__construct(sprintf('Todo with id %d was not found.', $id));
    }
}
