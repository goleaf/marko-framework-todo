# Marko Todo App

Single-user todo application built on the Marko framework with server-rendered pages and persistent file-backed storage.

## Features

- create todos
- validate empty input
- toggle complete/incomplete
- delete todos
- filter by `all`, `active`, and `completed`

## Stack

- PHP 8.5
- Marko framework
- `marko/view` + `marko/view-latte`
- `marko/session` + `marko/session-file`
- Pest

## Local Setup

```bash
composer install
cp .env.example .env
php -S 127.0.0.1:9010 -t public
```

Open `http://127.0.0.1:9010`.

## Tests

```bash
./vendor/bin/pest -v
```

## Runtime Storage

- todos: `storage/todos.json`
- sessions: `storage/sessions`
- compiled views: `storage/views`

These are runtime artifacts and should stay out of version control.
