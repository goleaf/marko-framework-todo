<?php

declare(strict_types=1);

it('creates a todo from the form', function (): void {
    $response = $this->post('/todos', ['title' => 'Write docs']);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/');

    $page = $this->get('/');

    expect($page->body())->toContain('Write docs');
});

it('shows a validation error for an empty todo title', function (): void {
    $response = $this->post('/todos', ['title' => '   ']);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/');

    $page = $this->get('/');

    expect($page->body())->toContain('Title is required');
});

it('toggles a todo completion state', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'Ship app',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $response = $this->post('/todos/1/toggle', ['filter' => 'completed']);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/?filter=completed');

    $page = $this->get('/?filter=completed');

    expect($page->body())->toContain('Ship app');
    expect($page->body())->toContain('Done');
});

it('deletes a todo', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'Remove me',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $response = $this->post('/todos/1/delete', ['filter' => 'all']);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/?filter=all');

    $page = $this->get('/');

    expect($page->body())->not->toContain('Remove me');
    expect($page->body())->toContain('No todos found');
});
