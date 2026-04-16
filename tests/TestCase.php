<?php

declare(strict_types=1);

namespace Tests;

use Marko\Core\Application;
use Marko\Routing\Http\Request;
use Marko\Routing\Http\Response;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected Application $app;

    private string $originalTodosJson = '[]';

    protected function setUp(): void
    {
        parent::setUp();

        chdir(dirname(__DIR__));

        $this->backupStorage();
        $this->resetStorage();
        $this->app = Application::boot(dirname(__DIR__));
    }

    protected function tearDown(): void
    {
        restore_error_handler();
        restore_exception_handler();
        $this->restoreStorage();

        parent::tearDown();
    }

    protected function get(string $uri): Response
    {
        return $this->request('GET', $uri);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function post(string $uri, array $data = []): Response
    {
        return $this->request('POST', $uri, $data);
    }

    /**
     * @param array<string, mixed> $post
     */
    protected function request(
        string $method,
        string $uri,
        array $post = [],
    ): Response {
        $parts = parse_url($uri);
        parse_str($parts['query'] ?? '', $query);

        $server = [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $uri,
            'HTTPS' => 'off',
        ];

        if ($method === 'POST') {
            $server['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
        }

        return $this->app->router->handle(new Request(
            server: $server,
            query: $query,
            post: $post,
        ));
    }

    private function resetStorage(): void
    {
        if (!is_dir('storage')) {
            mkdir('storage', 0755, true);
        }

        if (!is_dir('storage/sessions')) {
            mkdir('storage/sessions', 0755, true);
        }

        foreach (glob('storage/sessions/sess_*') ?: [] as $sessionFile) {
            @unlink($sessionFile);
        }

        file_put_contents('storage/todos.json', json_encode([], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }

    private function backupStorage(): void
    {
        if (is_file('storage/todos.json')) {
            $contents = file_get_contents('storage/todos.json');
            $this->originalTodosJson = is_string($contents) ? $contents : '[]';
            return;
        }

        $this->originalTodosJson = '[]';
    }

    private function restoreStorage(): void
    {
        if (!is_dir('storage')) {
            mkdir('storage', 0755, true);
        }

        file_put_contents('storage/todos.json', $this->originalTodosJson);
    }
}
