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

it('renders an inline edit form for the selected todo', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'Rename me',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $page = $this->get('/?filter=all&editing=1');

    expect($page->body())->toContain('action="/todos/1/update"');
    expect($page->body())->toContain('value="Rename me"');
    expect($page->body())->toContain('Save');
    expect($page->body())->toContain('Cancel');
});

it('updates a todo title and preserves the active filter redirect', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'Before',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $response = $this->post('/todos/1/update', [
        'title' => 'After',
        'filter' => 'active',
    ]);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/?filter=active');

    $page = $this->get('/?filter=active');

    expect($page->body())->toContain('After');
    expect($page->body())->not->toContain('Before');
});

it('returns to edit mode with a validation error when an updated title is empty', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'Keep me',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $response = $this->post('/todos/1/update', [
        'title' => '   ',
        'filter' => 'all',
    ]);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/?filter=all&editing=1');

    $page = $this->get('/?filter=all&editing=1');

    expect($page->body())->toContain('Title is required');
    expect($page->body())->toContain('action="/todos/1/update"');
    expect($page->body())->toContain('value="   "');
});

it('clears completed todos and preserves the current filter redirect', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'Keep active',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
        [
            'id' => 2,
            'title' => 'Remove completed',
            'is_completed' => true,
            'created_at' => '2026-04-16T11:00:00+00:00',
            'updated_at' => '2026-04-16T11:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $response = $this->post('/todos/clear-completed', ['filter' => 'completed']);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/?filter=completed');

    $completedPage = $this->get('/?filter=completed');
    $allPage = $this->get('/?filter=all');

    expect($completedPage->body())->toContain('No todos found');
    expect($allPage->body())->toContain('Keep active');
    expect($allPage->body())->not->toContain('Remove completed');
});

it('shows feedback when toggling a missing todo', function (): void {
    $response = $this->post('/todos/99/toggle', ['filter' => 'completed']);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/?filter=completed');

    $page = $this->get('/?filter=completed');

    expect($page->body())->toContain('Todo not found');
});

it('shows feedback when deleting a missing todo', function (): void {
    $response = $this->post('/todos/99/delete', ['filter' => 'all']);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/?filter=all');

    $page = $this->get('/');

    expect($page->body())->toContain('Todo not found');
});

it('shows feedback when updating a missing todo', function (): void {
    $response = $this->post('/todos/99/update', [
        'title' => 'Ghost title',
        'filter' => 'active',
    ]);

    expect($response->statusCode())->toBe(302);
    expect($response->headers()['Location'] ?? null)->toBe('/?filter=active');

    $page = $this->get('/?filter=active');

    expect($page->body())->toContain('Todo not found');
    expect($page->body())->not->toContain('action="/todos/99/update"');
});
