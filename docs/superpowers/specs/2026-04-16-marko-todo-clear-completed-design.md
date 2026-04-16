# Marko Todo Clear Completed Design

## Summary

Add lightweight list hygiene to the existing Marko todo app by showing summary counts and letting the user clear all completed todos with one server-rendered action.

## Goals

- Show how many todos are still open and how many are completed.
- Let the user remove all completed todos in one action.
- Preserve the current filter after clearing completed items.
- Keep the app fully server-rendered and one-page.

## Non-Goals

- Undo support
- Archived todos
- JavaScript confirmation dialogs
- Pagination or search

## Recommended Approach

Keep the change on the existing `/` page.

- `GET /` computes summary counts from the repository and renders them near the filter controls.
- `POST /todos/clear-completed` deletes all completed todos.
- The clear action redirects back to the current filter.

This is the smallest improvement with real user value because it keeps completed items from accumulating without expanding the data model or adding a new screen.

## Rendering Rules

- Show a short summary such as `2 left · 1 done`.
- Render the `Clear completed` button only when the completed count is greater than zero.
- Keep the existing create form, filters, row actions, and edit mode unchanged.

## Data And Persistence

Add repository support for:

- todo counts
- bulk deletion of completed todos

No storage format change is required.

## Testing

Add coverage for:

- rendering the summary counts
- hiding the bulk action when nothing is completed
- clearing completed todos while keeping active todos and preserving the filter redirect
