# Marko Todo Missing Todo Feedback Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add visible not-found feedback for missing todo mutations.

**Architecture:** Introduce a small domain exception for missing todo ids, throw it from repository mutations, and catch it in the controller to flash a page-level error. Keep the app on one page and preserve the current filter on redirect.

**Tech Stack:** PHP 8.5, Marko framework, Latte views, file-backed JSON persistence, Pest

---

## File Structure

- Create: `app/Todo/src/Domain/TodoNotFoundException.php`
- Modify: `app/Todo/src/Application/TodoService.php`
- Modify: `app/Todo/src/Infrastructure/FileTodoRepository.php`
- Modify: `app/Todo/src/Http/TodoController.php`
- Modify: `tests/Feature/TodoActionsTest.php`

### Task 1: Add Failing Tests

- [ ] Add a test for missing-id toggle feedback.
- [ ] Add a test for missing-id delete feedback.
- [ ] Add a test for missing-id update feedback.
- [ ] Run `./vendor/bin/pest tests/Feature/TodoActionsTest.php -v` and confirm the new tests fail because missing ids currently no-op.

### Task 2: Implement Not-Found Handling

- [ ] Add a domain exception type for missing todo ids.
- [ ] Throw that exception from `updateTitle`, `toggle`, and `delete` when no record matches the id.
- [ ] Catch the exception in the controller and flash `Todo not found` before redirecting back to the current filter.

### Task 3: Verify And Ship

- [ ] Run `./vendor/bin/pest tests/Feature/TodoActionsTest.php -v` and confirm the new tests pass.
- [ ] Run `./vendor/bin/pest -v` and confirm the full suite stays green.
- [ ] Commit the change with a focused message.
- [ ] Push the branch and open a PR against `main`.
