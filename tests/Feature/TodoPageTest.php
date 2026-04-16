<?php

declare(strict_types=1);

it('renders the todo homepage', function (): void {
    $response = $this->get('/');

    expect($response->statusCode())->toBe(200);
    expect($response->body())->toContain('Todo');
    expect($response->body())->toContain('Add todo');
});

it('shows the empty state when no todos exist', function (): void {
    $response = $this->get('/?filter=active');

    expect($response->statusCode())->toBe(200);
    expect($response->body())->toContain('No todos found');
});

it('filters active and completed todos', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'First task',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
        [
            'id' => 2,
            'title' => 'Second task',
            'is_completed' => true,
            'created_at' => '2026-04-16T11:00:00+00:00',
            'updated_at' => '2026-04-16T11:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $active = $this->get('/?filter=active');
    $completed = $this->get('/?filter=completed');

    expect($active->statusCode())->toBe(200);
    expect($active->body())->toContain('First task');
    expect($active->body())->not->toContain('Second task');

    expect($completed->statusCode())->toBe(200);
    expect($completed->body())->toContain('Second task');
    expect($completed->body())->not->toContain('First task');
});

it('shows summary counts for active and completed todos', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'Open task',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
        [
            'id' => 2,
            'title' => 'Done task',
            'is_completed' => true,
            'created_at' => '2026-04-16T11:00:00+00:00',
            'updated_at' => '2026-04-16T11:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $response = $this->get('/');

    expect($response->statusCode())->toBe(200);
    expect($response->body())->toContain('1 left');
    expect($response->body())->toContain('1 done');
    expect($response->body())->toContain('Clear completed');
});

it('hides the clear completed action when nothing is completed', function (): void {
    file_put_contents('storage/todos.json', json_encode([
        [
            'id' => 1,
            'title' => 'Only active',
            'is_completed' => false,
            'created_at' => '2026-04-16T10:00:00+00:00',
            'updated_at' => '2026-04-16T10:00:00+00:00',
        ],
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    $response = $this->get('/');

    expect($response->statusCode())->toBe(200);
    expect($response->body())->toContain('1 left');
    expect($response->body())->toContain('0 done');
    expect($response->body())->not->toContain('Clear completed');
});
