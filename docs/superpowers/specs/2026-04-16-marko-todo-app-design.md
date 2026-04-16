# Marko Todo App Design

## Summary

Build a fresh Marko application that provides a single-user todo list with persistent storage, server-rendered pages, and normal form-based CRUD flows. The MVP includes creating todos, toggling completion, deleting todos, and filtering the list by all, active, and completed states.

## Context

- The workspace started empty with no existing application code.
- The user explicitly requested using Marko and the official docs at `https://marko.build/docs/`.
- The public `marko/skeleton` repository shows the baseline project structure:
  - `public/index.php`
  - `app/`
  - `modules/`
  - `config/`
  - `storage/`

## Goals

- Create a working Marko todo app in this directory.
- Keep the first version server-rendered and minimal.
- Use persistent storage so todos survive reloads.
- Follow Marko's module-first architecture rather than mixing framework assumptions from Laravel.

## Non-Goals

- Authentication or multi-user support
- Due dates, priorities, search, tags, or nested todos
- JSON API endpoints
- Client-side SPA behavior

## Product Scope

### User Capabilities

The app supports one user on one installation.

The user can:

- view all todos
- create a todo with a title only
- mark a todo complete or incomplete
- delete a todo
- filter the list by all, active, and completed

### UX Constraints

- The app is fully server-rendered.
- Every write action uses a standard HTML form submission.
- Every write action redirects back to the list page after success or validation failure.
- No JavaScript is required for the MVP.

## Architecture

### Application Shape

Scaffold the app from `marko/skeleton`, then add one focused todo feature module under `app/`.

Use a thin HTTP layer and keep todo behavior in dedicated domain/application classes.

### Recommended Module Boundary

The first-pass structure should be:

- `app/Todo/composer.json`
- `app/Todo/module.php`
- `app/Todo/src/Http/TodoController.php`
- `app/Todo/src/Domain/Todo.php`
- `app/Todo/src/Domain/TodoRepositoryInterface.php`
- `app/Todo/src/Application/TodoService.php`
- `app/Todo/src/Infrastructure/DatabaseTodoRepository.php`
- `app/Todo/src/View/...` or the equivalent template location exposed by the scaffold

This preserves clear boundaries:

- controller: HTTP orchestration only
- service: use-case logic
- repository: persistence abstraction
- model/entity: todo state
- view: rendering only

## Routing And HTTP Flow

Use attribute-based routes consistent with Marko documentation.

Recommended endpoints:

- `GET /` — render todo list with current filter
- `POST /todos` — create a todo
- `POST /todos/{id}/toggle` — flip completion state
- `POST /todos/{id}/delete` — delete a todo

### Request/Response Rules

- `GET /` reads an optional filter query parameter with allowed values `all`, `active`, `completed`.
- Invalid filter values fall back to `all`.
- Successful writes redirect to `/` while preserving the current filter when possible.
- Validation failures redirect back with visible feedback and preserve submitted values.

## Data Model

### Todo Record

The MVP todo record includes:

- `id`
- `title`
- `is_completed`
- `created_at`
- `updated_at`

### Validation

- `title` is required
- `title` is trimmed before persistence
- `title` cannot be empty after trimming
- `title` maximum length is 255 characters

## Persistence Strategy

### Database Choice

Use file-backed persistence for the initial build because the current Marko 0.3 package ecosystem exposes published database drivers for MySQL and PostgreSQL, but not SQLite. File storage preserves single-user persistence without adding infrastructure requirements to an otherwise empty workspace.

The implementation should keep persistence behind a repository interface so a future Marko database-backed repository can replace it without controller or service changes.

### Storage Format

Persist todos in a file under `storage/` using a simple serialized structure keyed by todo id. The repository owns reading, writing, ordering, and atomic file replacement so the rest of the app treats persistence as opaque.

### Query Behavior

- default ordering: newest first
- filters:
  - `all`: no completion filter
  - `active`: `is_completed = false`
  - `completed`: `is_completed = true`

## Rendering Design

### List Page Layout

The home page contains:

1. a compact page title/header
2. a create-todo form
3. filter controls for all, active, completed
4. the todo list
5. an empty state when no todos match the current filter

### Todo Row Behavior

Each row shows:

- title
- completion state
- toggle action
- delete action

Completed rows should render with visually subdued styling and a strike-through or equivalent completed affordance.

## Error Handling

The app should fail loudly and visibly.

- Create validation errors render inline on the page after redirect.
- Toggle or delete failures should not silently fail.
- Missing records for toggle/delete should produce a clear user-visible error or a framework-standard not-found response, depending on Marko conventions exposed by the scaffold.

## Testing Strategy

Add an automated test suite that covers:

- homepage renders successfully
- valid todo creation persists a record
- invalid creation returns visible validation feedback
- active filter shows only incomplete todos
- completed filter shows only completed todos
- toggle changes completion state
- delete removes the todo
- empty state renders when a filter has no results

Use the skeleton's existing Pest setup if available after scaffolding.

## Delivery Order

1. Scaffold the Marko skeleton in this directory.
2. Inspect the generated structure and adapt exact file placement to the scaffold's conventions.
3. Add database configuration and the todo persistence layer.
4. Add HTTP routes/controller/actions.
5. Add templates and styling for the list page.
6. Add automated tests.
7. Run tests and a local smoke check.

## Risks And Mitigations

### Risk: Marko package names and APIs are still early-stage

Mitigation:

- inspect the generated skeleton before placing files
- rely on official docs and scaffolded conventions
- keep the first version small

### Risk: Unknown view/database conventions before scaffold

Mitigation:

- treat the agreed module boundary as the target architecture
- adapt concrete file names only after the real project files exist

## Implementation Adjustment

The original design recommendation was SQLite. After scaffolding and inspecting the currently published Marko packages, the implementation target shifts to file-backed persistence because no SQLite driver is currently available in the Marko ecosystem. This keeps the product scope intact while staying within supported Marko modules.

## Open Decisions Resolved

- single-user only: yes
- title-only todos: yes
- server-rendered CRUD: yes
- file persistence first: yes
