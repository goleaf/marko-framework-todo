<?php

declare(strict_types=1);

namespace App\Todo\Infrastructure;

use App\Todo\Domain\TodoRepositoryInterface;
use App\Todo\Domain\TodoNotFoundException;
use DateTimeImmutable;
use Marko\Core\Path\ProjectPaths;

final readonly class FileTodoRepository implements TodoRepositoryInterface
{
    public function __construct(
        private ProjectPaths $paths,
    ) {}

    public function all(string $filter = 'all'): array
    {
        $items = array_values(array_filter(
            $this->read(),
            static fn (array $item): bool => match ($filter) {
                'active' => $item['is_completed'] === false,
                'completed' => $item['is_completed'] === true,
                default => true,
            },
        ));

        usort(
            $items,
            static fn (array $left, array $right): int => [$right['created_at'], $right['id']] <=> [$left['created_at'], $left['id']],
        );

        return $items;
    }

    public function counts(): array
    {
        $items = $this->read();
        $completed = count(array_filter(
            $items,
            static fn (array $item): bool => $item['is_completed'] === true,
        ));

        return [
            'active' => count($items) - $completed,
            'completed' => $completed,
            'total' => count($items),
        ];
    }

    public function create(string $title): void
    {
        $items = $this->read();
        $nextId = $items === [] ? 1 : (max(array_column($items, 'id')) + 1);
        $timestamp = (new DateTimeImmutable())->format(DATE_ATOM);

        $items[] = [
            'id' => $nextId,
            'title' => $title,
            'is_completed' => false,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];

        $this->write($items);
    }

    public function clearCompleted(): void
    {
        $items = array_values(array_filter(
            $this->read(),
            static fn (array $item): bool => $item['is_completed'] === false,
        ));

        $this->write($items);
    }

    public function updateTitle(int $id, string $title): void
    {
        $items = $this->read();
        $found = false;

        foreach ($items as &$item) {
            if ($item['id'] !== $id) {
                continue;
            }

            $found = true;
            $item['title'] = $title;
            $item['updated_at'] = (new DateTimeImmutable())->format(DATE_ATOM);
        }
        unset($item);

        if (!$found) {
            throw new TodoNotFoundException($id);
        }

        $this->write($items);
    }

    public function toggle(int $id): void
    {
        $items = $this->read();
        $found = false;

        foreach ($items as &$item) {
            if ($item['id'] !== $id) {
                continue;
            }

            $found = true;
            $item['is_completed'] = !$item['is_completed'];
            $item['updated_at'] = (new DateTimeImmutable())->format(DATE_ATOM);
        }
        unset($item);

        if (!$found) {
            throw new TodoNotFoundException($id);
        }

        $this->write($items);
    }

    public function delete(int $id): void
    {
        $items = $this->read();
        $remainingItems = array_values(array_filter(
            $items,
            static fn (array $item): bool => $item['id'] !== $id,
        ));

        if (count($remainingItems) === count($items)) {
            throw new TodoNotFoundException($id);
        }

        $this->write($remainingItems);
    }

    /**
     * @return array<int, array{id:int,title:string,is_completed:bool,created_at:string,updated_at:string}>
     */
    private function read(): array
    {
        $path = $this->paths->base . '/storage/todos.json';

        if (!is_file($path)) {
            return [];
        }

        $json = file_get_contents($path);

        if (!is_string($json) || trim($json) === '') {
            return [];
        }

        /** @var array<int, array{id:int,title:string,is_completed:bool,created_at:string,updated_at:string}> $items */
        $items = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return $items;
    }

    /**
     * @param array<int, array{id:int,title:string,is_completed:bool,created_at:string,updated_at:string}> $items
     */
    private function write(array $items): void
    {
        $path = $this->paths->base . '/storage/todos.json';
        $tempPath = $path . '.tmp';

        file_put_contents(
            $tempPath,
            json_encode($items, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
        );

        rename($tempPath, $path);
    }
}
