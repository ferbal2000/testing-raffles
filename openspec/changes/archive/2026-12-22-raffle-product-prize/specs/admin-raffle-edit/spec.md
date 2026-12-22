## MODIFIED Requirements

### Requirement: Successful update persists title and availability

The system MUST allow authenticated admins to PATCH title and nullable availability in every status, plus prize selection only in drafts. It MUST preserve existing title normalization and validation. Invalid input MUST return errors and old input without changing any field. Success MUST redirect to `admin.raffles.index`. Omitted prize input MUST preserve the selection and existing title/date-only behavior.

(Previously: successful update persisted only `starts_at` and `ends_at`.)

#### Scenario: Admin updates permitted fields for any current status

- GIVEN an existing raffle with status `draft`, `published`, or `closed`
- WHEN an authenticated admin submits a valid title and nullable availability values
- THEN the system persists only the normalized title, `starts_at`, and `ends_at`
- AND redirects to `admin.raffles.index`

#### Scenario: Edited title is normalized

- GIVEN an authenticated admin submits an edited title with surrounding whitespace
- WHEN the update request is processed
- THEN the persisted title contains no surrounding whitespace

#### Scenario: Invalid update is rejected atomically

- GIVEN an authenticated admin submits a missing, whitespace-only, non-string, or over-100-character title with changed availability values
- WHEN the update request is processed
- THEN no raffle field changes and the edit form returns with a title error
- AND any submitted title and availability values are retained as old input

#### Scenario: Duplicate edited title is accepted

- GIVEN another raffle already has the submitted normalized title
- WHEN an authenticated admin updates the current raffle with that title
- THEN the current raffle persists the same title and keeps its own numeric ID
