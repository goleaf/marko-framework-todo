# Marko Todo App Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a fresh Marko todo application with persistent file-backed storage, server-rendered CRUD flows, and all/active/completed filters.

**Architecture:** Scaffold the official Marko skeleton into a temporary directory, merge it into this workspace, install the official Marko view and session packages, then add a focused `app/Todo` module that owns HTTP actions, file-backed todo persistence, and list rendering. Keep the HTTP layer thin, put mutation logic in a dedicated service, and validate behavior with Pest feature tests before and after implementation changes.

**Tech Stack:** PHP 8.5, Marko framework, file-backed JSON persistence, Marko view, Marko session, Pest

---

## File Structure

### Scaffolded Project Files

- Create: `composer.json`
- Create: `public/index.php`
- Create: `config/`
- Create: `storage/`
- Create: `app/`
- Create: `modules/`
- Create: `.env`

### Todo Feature Files

- Create: `app/Todo/composer.json`
- Create: `app/Todo/module.php`
- Create: `app/Todo/src/Http/TodoController.php`
- Create: `app/Todo/src/Application/TodoService.php`
- Create: `app/Todo/src/Domain/Todo.php`
- Create: `app/Todo/src/Domain/TodoRepositoryInterface.php`
- Create: `app/Todo/src/Infrastructure/FileTodoRepository.php`
- Create: `app/Todo/src/View/home.php`
- Create: `storage/todos.json`
- Create: `tests/Feature/TodoPageTest.php`
- Create: `tests/Feature/TodoActionsTest.php`

### Likely Supporting Config Files

- Modify: `.env`
- Modify: `composer.json`
- Modify: `app/` bootstrap wiring only if the scaffold requires explicit module registration

### Responsibilities

- `app/Todo/composer.json`: mark the todo package as an application module
- `app/Todo/module.php`: declare dependency bindings
- `TodoController.php`: route handlers only
- `TodoService.php`: create/toggle/delete use cases
- `TodoRepositoryInterface.php`: read/write persistence contract
- `FileTodoRepository.php`: file-backed implementation
- `home.php`: all rendering for the list page
- `storage/todos.json`: persisted todo data
- tests: feature coverage for render, create, filter, toggle, delete

### Task 1: Scaffold The Base Application

**Files:**
- Create: `composer.json`
- Create: `public/index.php`
- Create: `app/`
- Create: `modules/`
- Create: `config/`
- Create: `storage/`
- Create: `.env`

- [ ] **Step 1: Scaffold the official skeleton into a temporary directory**

```bash
composer create-project marko/skeleton /tmp/marko-framework-todo-scaffold
```

- [ ] **Step 2: Verify the scaffolded tree exists**

Run: `find /tmp/marko-framework-todo-scaffold -maxdepth 2 -type f | sort`
Expected: includes `composer.json`, `public/index.php`, `.env.example`, and vendor-managed bootstrap files

- [ ] **Step 3: Copy the scaffold into this workspace without overwriting the planning docs**

```bash
rsync -a /tmp/marko-framework-todo-scaffold/ /Users/andrejprus/Herd/marko-framework-todo/ \
  --exclude docs
```

- [ ] **Step 4: Create the local environment file**

```bash
cp /Users/andrejprus/Herd/marko-framework-todo/.env.example /Users/andrejprus/Herd/marko-framework-todo/.env
```

- [ ] **Step 5: Verify the app boots at the CLI level**

Run: `php -r "require 'vendor/autoload.php'; echo (class_exists('Marko\\\\Core\\\\Application') ? 'ok' : 'missing');"`
Expected: `ok`

### Task 2: Install Required Marko Packages And Add The Todo Module Shell

**Files:**
- Modify: `composer.json`
- Create: `app/Todo/composer.json`
- Create: `app/Todo/module.php`
- Create: `app/Todo/src/Application/TodoService.php`
- Create: `app/Todo/src/Domain/Todo.php`
- Create: `app/Todo/src/Domain/TodoRepositoryInterface.php`
- Create: `app/Todo/src/Infrastructure/FileTodoRepository.php`
- Create: `storage/todos.json`

- [ ] **Step 1: Install Marko view, template driver, and session packages**

Run: `composer require marko/view marko/view-latte marko/session marko/session-file`
Expected: Composer installs the packages and updates the lock file without conflicts

- [ ] **Step 2: Create the empty persisted todo store**

```json
[]
```

- [ ] **Step 3: Create the todo module composer definition**

```json
{
    "name": "app/todo",
    "description": "Todo module for the Marko todo app",
    "type": "library",
    "autoload": {
        "psr-4": {
            "App\\Todo\\": "src/"
        }
    },
    "extra": {
        "marko": {
            "module": true
        }
    }
}
```

- [ ] **Step 4: Create the initial module bindings**

```php
<?php

declare(strict_types=1);

use App\Todo\Domain\TodoRepositoryInterface;
use App\Todo\Infrastructure\FileTodoRepository;

return [
    'bindings' => [
        TodoRepositoryInterface::class => FileTodoRepository::class,
    ],
];
```

- [ ] **Step 5: Define the repository contract and service shell**

```php
<?php

declare(strict_types=1);

namespace App\Todo\Domain;

final class Todo
{
    protected array $fillable = [
        'title',
        'is_completed',
    ];
}
```

```php
<?php

declare(strict_types=1);

namespace App\Todo\Domain;

interface TodoRepositoryInterface
{
    public function all(string $filter = 'all'): array;

    public function create(string $title): void;

    public function toggle(int $id): void;

    public function delete(int $id): void;
}
```

```php
<?php

declare(strict_types=1);

namespace App\Todo\Application;

use App\Todo\Domain\TodoRepositoryInterface;

final class TodoService
{
    public function __construct(
        private readonly TodoRepositoryInterface $repository,
    ) {}

    public function list(string $filter = 'all'): array
    {
        return $this->repository->all($filter);
    }

    public function create(string $title): void
    {
        $title = trim($title);

        if ($title === '' || mb_strlen($title) > 255) {
            throw new \InvalidArgumentException('Title is required and must be 255 characters or fewer.');
        }

        $this->repository->create($title);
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
```

- [ ] **Step 6: Rebuild Composer autoloading**

Run: `composer dump-autoload`
Expected: autoload generation succeeds without parse errors

### Task 3: Write Failing Feature Tests For The Read Path

**Files:**
- Test: `tests/Feature/TodoPageTest.php`

- [ ] **Step 1: Write the failing page render and filter tests**

```php
<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;

it('renders the todo homepage', function (): void {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('Todo');
    $response->assertSee('Add todo');
});

it('shows the empty state when no todos exist', function (): void {
    $response = $this->get('/?filter=active');

    $response->assertOk();
    $response->assertSee('No todos found');
});

it('filters active and completed todos', function (): void {
    $repository = app(\App\Todo\Domain\TodoRepositoryInterface::class);
    $repository->create('First task');
    $repository->create('Second task');
    $repository->toggle(2);

    $this->get('/?filter=active')
        ->assertOk()
        ->assertSee('First task')
        ->assertDontSee('Second task');

    $this->get('/?filter=completed')
        ->assertOk()
        ->assertSee('Second task')
        ->assertDontSee('First task');
});
```

- [ ] **Step 2: Run only the page test file**

Run: `./vendor/bin/pest tests/Feature/TodoPageTest.php`
Expected: FAIL because routes, repository implementation, and rendering do not exist yet

### Task 4: Implement The File Repository, Controller, And View For The Read/Create Flow

**Files:**
- Modify: `app/Todo/src/Infrastructure/FileTodoRepository.php`
- Create: `app/Todo/src/Http/TodoController.php`
- Create: `app/Todo/src/View/home.php`

- [ ] **Step 1: Implement the file-backed repository**

```php
<?php

declare(strict_types=1);

namespace App\Todo\Infrastructure;

use App\Todo\Domain\TodoRepositoryInterface;
use DateTimeImmutable;

final class FileTodoRepository implements TodoRepositoryInterface
{
    public function __construct(
        private readonly string $storagePath = __DIR__ . '/../../../../storage/todos.json',
    ) {}

    public function all(string $filter = 'all'): array
    {
        $items = $this->read();

        $items = array_values(array_filter($items, function (array $item) use ($filter): bool {
            return match ($filter) {
                'active' => $item['is_completed'] === false,
                'completed' => $item['is_completed'] === true,
                default => true,
            };
        }));

        usort($items, fn (array $left, array $right): int => [$right['created_at'], $right['id']] <=> [$left['created_at'], $left['id']]);

        return $items;
    }

    public function create(string $title): void
    {
        $items = $this->read();
        $nextId = empty($items) ? 1 : (max(array_column($items, 'id')) + 1);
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

    public function toggle(int $id): void
    {
        $items = $this->read();

        foreach ($items as &$item) {
            if ($item['id'] === $id) {
                $item['is_completed'] = ! $item['is_completed'];
                $item['updated_at'] = (new DateTimeImmutable())->format(DATE_ATOM);
            }
        }

        $this->write($items);
    }

    public function delete(int $id): void
    {
        $items = array_values(array_filter(
            $this->read(),
            fn (array $item): bool => $item['id'] !== $id,
        ));

        $this->write($items);
    }

    private function read(): array
    {
        $raw = file_get_contents($this->storagePath);

        return is_string($raw) && $raw !== ''
            ? json_decode($raw, true, flags: JSON_THROW_ON_ERROR)
            : [];
    }

    private function write(array $items): void
    {
        file_put_contents(
            $this->storagePath,
            json_encode($items, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
        );
    }
}
```

- [ ] **Step 2: Add the list/create controller**

```php
<?php

declare(strict_types=1);

namespace App\Todo\Http;

use App\Todo\Application\TodoService;
use Marko\Routing\Http\Request;
use Marko\Routing\Http\Response;
use Marko\Routing\Attributes\Get;
use Marko\Routing\Attributes\Post;
use Marko\Session\Contracts\SessionInterface;
use Marko\View\ViewInterface;

final class TodoController
{
    public function __construct(
        private readonly TodoService $service,
        private readonly ViewInterface $view,
        private readonly SessionInterface $session,
    ) {}

    #[Get('/')]
    public function index(Request $request): Response
    {
        $filter = (string) ($request->query('filter') ?? 'all');
        $filter = in_array($filter, ['all', 'active', 'completed'], true) ? $filter : 'all';

        $flash = $this->session->flash();
        $errors = $flash->get('errors', []);
        $oldTitle = $flash->get('old.title', '');

        return $this->view->render('todo::home', [
            'filter' => $filter,
            'todos' => $this->service->list($filter),
            'errors' => $errors,
            'oldTitle' => $oldTitle,
        ]);
    }

    #[Post('/todos')]
    public function store(Request $request): Response
    {
        $title = (string) ($request->input('title') ?? '');

        try {
            $this->service->create($title);

            return redirect('/');
        } catch (\InvalidArgumentException $exception) {
            $this->session->flash()->add('errors', ['title' => $exception->getMessage()]);
            $this->session->flash()->add('old.title', $title);
            $this->session->save();

            return redirect('/');
        }
    }
}
```

- [ ] **Step 3: Create the home page view**

```php
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Todo</title>
</head>
<body>
    <main>
        <h1>Todo</h1>
        <form method="post" action="/todos">
            <label for="title">New todo</label>
            <input id="title" name="title" value="<?= htmlspecialchars((string) $oldTitle, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Add todo</button>
            <?php if (!empty($errors['title'])): ?>
                <p><?= htmlspecialchars((string) $errors['title'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </form>

        <nav>
            <a href="/?filter=all">All</a>
            <a href="/?filter=active">Active</a>
            <a href="/?filter=completed">Completed</a>
        </nav>

        <?php if (count($todos) === 0): ?>
            <p>No todos found</p>
        <?php else: ?>
            <ul>
                <?php foreach ($todos as $todo): ?>
                    <li>
                        <span><?= htmlspecialchars((string) $todo['title'], ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</body>
</html>
```

- [ ] **Step 5: Run migrations and the page tests**

Run: `./vendor/bin/pest tests/Feature/TodoPageTest.php`
Expected: page tests move from route-not-found failures toward passing or narrower integration failures

### Task 5: Write Failing Mutation Tests

**Files:**
- Test: `tests/Feature/TodoActionsTest.php`

- [ ] **Step 1: Write create, validation, toggle, and delete tests**

```php
<?php

declare(strict_types=1);

it('creates a todo from the form', function (): void {
    $this->post('/todos', ['title' => 'Write docs'])
        ->assertRedirect('/');

    $this->get('/')
        ->assertSee('Write docs');
});

it('rejects an empty todo title', function (): void {
    $this->post('/todos', ['title' => '   '])
        ->assertRedirect('/');

    $this->get('/')
        ->assertSee('Title is required');
});

it('toggles a todo completion state', function (): void {
    $repository = app(\App\Todo\Domain\TodoRepositoryInterface::class);
    $repository->create('Ship app');

    $this->post('/todos/1/toggle')
        ->assertRedirect('/');

    $this->get('/?filter=completed')
        ->assertSee('Ship app');
});

it('deletes a todo', function (): void {
    $repository = app(\App\Todo\Domain\TodoRepositoryInterface::class);
    $repository->create('Remove me');

    $this->post('/todos/1/delete')
        ->assertRedirect('/');

    $this->get('/')
        ->assertDontSee('Remove me');
});
```

- [ ] **Step 2: Run the mutation test file**

Run: `./vendor/bin/pest tests/Feature/TodoActionsTest.php`
Expected: FAIL because toggle and delete routes are not implemented yet

### Task 6: Implement Toggle/Delete, Preserve Filter State, And Polish The UI

**Files:**
- Modify: `app/Todo/src/Http/TodoController.php`
- Modify: `app/Todo/src/View/home.php`
- Modify: `app/Todo/src/Infrastructure/DatabaseTodoRepository.php`

- [ ] **Step 1: Add toggle and delete handlers to the controller**

```php
#[Post('/todos/{id}/toggle')]
public function toggle(int $id, Request $request): Response
{
    $this->service->toggle($id);

    $filter = (string) ($request->input('filter') ?? 'all');

    return redirect('/?filter=' . urlencode($filter));
}

#[Post('/todos/{id}/delete')]
public function destroy(int $id, Request $request): Response
{
    $this->service->delete($id);

    $filter = (string) ($request->input('filter') ?? 'all');

    return redirect('/?filter=' . urlencode($filter));
}
```

- [ ] **Step 2: Render per-row action forms and completion styling**

```php
<ul>
    <?php foreach ($todos as $todo): ?>
        <li>
            <span style="<?= (int) $todo['is_completed'] === 1 ? 'text-decoration: line-through; opacity: 0.65;' : '' ?>">
                <?= htmlspecialchars((string) $todo['title'], ENT_QUOTES, 'UTF-8') ?>
            </span>

            <form method="post" action="/todos/<?= (int) $todo['id'] ?>/toggle" style="display:inline">
                <input type="hidden" name="filter" value="<?= htmlspecialchars((string) $filter, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">
                    <?= (int) $todo['is_completed'] === 1 ? 'Mark active' : 'Mark complete' ?>
                </button>
            </form>

            <form method="post" action="/todos/<?= (int) $todo['id'] ?>/delete" style="display:inline">
                <input type="hidden" name="filter" value="<?= htmlspecialchars((string) $filter, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">Delete</button>
            </form>
        </li>
    <?php endforeach; ?>
</ul>
```

- [ ] **Step 3: Run the mutation tests again**

Run: `./vendor/bin/pest tests/Feature/TodoActionsTest.php`
Expected: PASS

### Task 7: Verify The Full Application End To End

**Files:**
- Test: `tests/Feature/TodoPageTest.php`
- Test: `tests/Feature/TodoActionsTest.php`

- [ ] **Step 1: Run the full test suite**

Run: `./vendor/bin/pest`
Expected: all todo feature tests pass

- [ ] **Step 2: Start the development server and perform a manual smoke check**

Run: `php -S 127.0.0.1:8000 -t public`
Expected: homepage loads and manual create/toggle/delete actions work in the browser

- [ ] **Step 3: Record any framework-convention adjustments discovered during implementation**

```md
- If Marko uses a different view helper, replace `view('todo::home', ...)` with the framework-native renderer.
- If Marko uses a different migration command or helper, update the migration wiring while keeping the table shape and tests unchanged.
- If Marko exposes a request validator or redirect helper, adopt it without changing the product behavior.
```

## Self-Review

### Spec Coverage

- server-rendered CRUD: covered by Tasks 4 and 6
- single-user title-only scope: covered by Tasks 2, 4, and 5
- SQLite persistence: covered by Tasks 2 and 4
- filters: covered by Tasks 3 and 4
- validation and loud failures: covered by Tasks 2, 4, and 5
- automated testing: covered by Tasks 3, 5, and 7

### Placeholder Scan

The only planned adaptation points are framework helper names discovered after scaffolding. Core behavior, files, tests, routes, and schema are specified.

### Type Consistency

- controller uses `TodoService`
- service depends on `TodoRepositoryInterface`
- repository implementation is `DatabaseTodoRepository`
- routes align with the agreed CRUD surface
