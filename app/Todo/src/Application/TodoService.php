<?php

declare(strict_types=1);

namespace App\Todo\Application;

use App\Todo\Domain\TodoRepositoryInterface;

final readonly class TodoService
{
    public function __construct(
        private TodoRepositoryInterface $repository,
    ) {}

    /**
     * @return array<int, array{id:int,title:string,is_completed:bool,created_at:string,updated_at:string}>
     */
    public function list(string $filter = 'all'): array
    {
        return $this->repository->all($filter);
    }

    /**
     * @return array{active:int,completed:int,total:int}
     */
    public function counts(): array
    {
        return $this->repository->counts();
    }

    public function create(string $title): void
    {
        $this->repository->create(trim($title));
    }

    public function clearCompleted(): void
    {
        $this->repository->clearCompleted();
    }

    public function updateTitle(int $id, string $title): void
    {
        $this->repository->updateTitle($id, trim($title));
    }

    public function toggle(int $id): void
    {
        $this->repository->toggle($id);
    }

    public function delete(int $id): void
    {
        $this->repository->delete($id);
    }
}
