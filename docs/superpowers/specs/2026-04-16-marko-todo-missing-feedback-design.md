# Marko Todo Missing Todo Feedback Design

## Summary

Fix the app's silent failure path when a write request targets a todo id that no longer exists.

## Goals

- Stop `toggle`, `delete`, and `update` from silently succeeding for missing ids.
- Show a visible error message on the list page instead of a silent no-op.
- Preserve the current filter after the failed action.
- Keep the app fully server-rendered and one-page.

## Non-Goals

- Per-row inline recovery flows for deleted items
- Audit logging
- Custom error pages
- JavaScript error handling

## Recommended Approach

Raise a small domain-level "todo not found" exception from the repository/service boundary and catch it in the controller.

That gives three reasonable options:

1. Throw a domain exception and flash a page-level error message. Recommended.
2. Return booleans from every mutating repository method and branch in the controller.
3. Convert missing ids into framework 404 responses.

The first option is the best fit because it keeps repository details out of the controller while matching the current flash-message UX. A missing todo is recoverable in this app, so a visible page message is a better fit than a hard 404.

## HTTP And UX Flow

- `POST /todos/{id}/toggle`, `POST /todos/{id}/delete`, and `POST /todos/{id}/update` catch the not-found case.
- On not-found, redirect back to `/?filter={filter}`.
- The page renders a message such as `Todo not found`.
- Existing validation for empty titles stays unchanged.

## Rendering Rules

- Keep the current top-of-page error area.
- Reuse that area for not-found feedback.
- Do not keep edit mode open for a missing todo.

## Data And Persistence

- Add a focused exception type for missing ids.
- Repository mutation methods throw it when they cannot find the target record.
- File storage format does not change.

## Testing

Add coverage for:

- toggling a missing todo shows `Todo not found`
- deleting a missing todo shows `Todo not found`
- updating a missing todo shows `Todo not found` and redirects back to the current filter without edit mode
