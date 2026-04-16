# Marko Todo Edit Title Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add server-rendered title editing to the existing Marko todo app.

**Architecture:** Keep the app on a single page by using an `editing` query parameter for inline row editing and one new POST action for updates. Extend the repository/service/controller flow rather than introducing a second page or any JavaScript behavior.

**Tech Stack:** PHP 8.5, Marko framework, Latte views, file-backed JSON persistence, Pest

---

## File Structure

- Modify: `app/Todo/src/Http/TodoController.php`
- Modify: `app/Todo/src/Application/TodoService.php`
- Modify: `app/Todo/src/Domain/TodoRepositoryInterface.php`
- Modify: `app/Todo/src/Infrastructure/FileTodoRepository.php`
- Modify: `app/Todo/resources/views/home.latte`
- Modify: `tests/Feature/TodoActionsTest.php`

### Task 1: Add Failing Edit Tests

- [ ] Add a test that `GET /?editing=1` renders an inline form for the matching todo.
- [ ] Add a test that `POST /todos/1/update` changes the stored title and preserves the filter redirect.
- [ ] Add a test that an empty update redirects back into edit mode and shows the validation error.
- [ ] Run `./vendor/bin/pest tests/Feature/TodoActionsTest.php -v` and confirm the new tests fail for the expected missing-route/missing-behavior reason.

### Task 2: Implement Edit Flow

- [ ] Extend the controller to parse `editing`, surface edit flash state, and handle `POST /todos/{id}/update`.
- [ ] Extend the service and repository contract with `updateTitle(int $id, string $title): void`.
- [ ] Implement title updates in the file repository by mutating the matching record and refreshing `updated_at`.
- [ ] Update the Latte template to render an inline edit form, cancel link, and row-level validation message.

### Task 3: Verify And Ship

- [ ] Run `./vendor/bin/pest tests/Feature/TodoActionsTest.php -v` and confirm the new tests pass.
- [ ] Run `./vendor/bin/pest -v` and confirm the full suite stays green.
- [ ] Commit the change with a feature-specific message.
- [ ] Push the branch to `origin/feat/edit-todo-title`.
