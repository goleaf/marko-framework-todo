# Marko Todo Edit Title Design

## Summary

Add the missing edit step to the existing server-rendered todo app without changing its one-page structure.

## Goals

- Let the user rename an existing todo.
- Keep the interaction fully server-rendered.
- Preserve the current filter when entering edit mode and after submitting changes.
- Reuse the existing validation model: required, trimmed, max length 255.

## Non-Goals

- Multi-field editing
- JavaScript-driven inline editing
- Separate edit page

## Recommended Approach

Use an inline edit mode on the existing `/` page.

- `GET /?filter=...&editing={id}` switches a single visible row into an edit form.
- `POST /todos/{id}/update` applies the new title and redirects back to the current filter.
- Invalid updates redirect back to `/?filter=...&editing={id}` with flash error state and the submitted title preserved.

This keeps the app aligned with the current architecture:

- one page
- normal forms
- no client-side state
- no extra view/controller surface beyond one new write action

## HTTP Flow

- `GET /` accepts an optional `editing` query parameter.
- Invalid or non-numeric `editing` values are ignored.
- `POST /todos/{id}/update` validates `title`.
- Success redirects to `/?filter={filter}`.
- Validation failure redirects to `/?filter={filter}&editing={id}`.

## Rendering Rules

- Only one todo can be in edit mode at a time.
- The editing row renders a text input with the current title prefilled.
- The row shows `Save` and `Cancel` actions.
- The create form remains available at the top of the page.
- Edit-specific validation renders inline near the edited row.

## Data And Persistence

Add one repository method to rename a todo by id.

- `updateTitle(int $id, string $title): void`

No storage format change is required beyond updating the `title` and `updated_at` fields for the matching item.

## Testing

Add coverage for:

- rendering a row in edit mode
- successful title update with filter-preserving redirect
- invalid update showing edit validation feedback and preserving typed input
