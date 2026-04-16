<?php

declare(strict_types=1);

namespace App\Todo\Domain;

interface TodoRepositoryInterface
{
    /**
     * @return array<int, array{id:int,title:string,is_completed:bool,created_at:string,updated_at:string}>
     */
    public function all(string $filter = 'all'): array;

    /**
     * @return array{active:int,completed:int,total:int}
     */
    public function counts(): array;

    public function create(string $title): void;

    public function clearCompleted(): void;

    public function updateTitle(int $id, string $title): void;

    public function toggle(int $id): void;

    public function delete(int $id): void;
}
