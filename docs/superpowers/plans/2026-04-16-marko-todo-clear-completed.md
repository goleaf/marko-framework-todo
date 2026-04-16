# Marko Todo Clear Completed Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add summary counts and a bulk clear-completed action to the Marko todo app.

**Architecture:** Extend the current repository/service/controller chain with count and bulk-delete capabilities, then render the summary and action on the existing list page. Keep everything server-rendered with normal POST redirects and no new page.

**Tech Stack:** PHP 8.5, Marko framework, Latte views, file-backed JSON persistence, Pest

---

## File Structure

- Modify: `app/Todo/src/Domain/TodoRepositoryInterface.php`
- Modify: `app/Todo/src/Application/TodoService.php`
- Modify: `app/Todo/src/Http/TodoController.php`
- Modify: `app/Todo/src/Infrastructure/FileTodoRepository.php`
- Modify: `app/Todo/resources/views/home.latte`
- Modify: `tests/Feature/TodoPageTest.php`
- Modify: `tests/Feature/TodoActionsTest.php`

### Task 1: Add Failing Tests

- [ ] Add a page test that summary counts render for mixed active/completed data.
- [ ] Add a page test that the `Clear completed` action is hidden when there are no completed todos.
- [ ] Add an action test that `POST /todos/clear-completed` removes only completed items and preserves the filter redirect.
- [ ] Run `./vendor/bin/pest tests/Feature/TodoPageTest.php tests/Feature/TodoActionsTest.php -v` and confirm the new tests fail for missing behavior.

### Task 2: Implement Counts And Bulk Clear

- [ ] Extend the repository contract with `counts(): array` and `clearCompleted(): void`.
- [ ] Implement counts and completed-item removal in the file repository.
- [ ] Extend the service/controller so `GET /` passes summary data to the view and `POST /todos/clear-completed` performs the bulk action.
- [ ] Update the home template to render the summary and the conditional bulk-clear button.

### Task 3: Verify And Ship

- [ ] Run `./vendor/bin/pest tests/Feature/TodoPageTest.php tests/Feature/TodoActionsTest.php -v` and confirm the new tests pass.
- [ ] Run `./vendor/bin/pest -v` and confirm the full suite stays green.
- [ ] Commit the change with a focused message.
- [ ] Push the branch and open a PR against `main`.
