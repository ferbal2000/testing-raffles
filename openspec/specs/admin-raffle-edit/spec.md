# Admin Raffle Edit Specification

## Purpose

Allow authenticated admins to edit raffle titles and availability in every lifecycle state, select a product prize while in draft, and inspect the frozen prize after publication.

## Requirements

### Requirement: Protected admin raffle edit form access

The system MUST expose `GET /raffles/{raffle}/edit` on the admin host for authenticated admins. The edit form MUST display the raffle's numeric ID and MUST provide its persisted title as an escaped, editable value alongside the `starts_at` and `ends_at` availability fields. Guests MUST follow existing admin authentication behavior.

(Previously: the edit form included only `starts_at` and `ends_at` availability fields.)

#### Scenario: Authenticated admin opens the edit form

- GIVEN an authenticated admin and an existing raffle
- WHEN the admin requests `GET /raffles/{raffle}/edit`
- THEN the system returns an edit form showing the raffle's numeric ID
- AND the persisted title is escaped and editable alongside `starts_at` and `ends_at`

#### Scenario: Guest requests the edit form

- GIVEN the request targets an admin raffle edit route
- WHEN the requester is not authenticated as an admin
- THEN the system redirects using the existing admin login behavior

### Requirement: Edit form accepts nullable availability inputs

The system MUST accept optional nullable `starts_at` and `ends_at` `datetime-local` inputs using `Y-m-d\TH:i`. Empty values MUST persist as `null`. Invalid values MUST return to edit with errors and old input.

#### Scenario: Admin submits blank availability values

- GIVEN an authenticated admin edits a raffle
- WHEN the admin submits empty `starts_at` and `ends_at` values
- THEN the system persists both availability fields as `null`

#### Scenario: Admin submits an invalid availability value

- GIVEN an authenticated admin edits a raffle
- WHEN the admin submits a value that does not match `Y-m-d\TH:i` for `starts_at` or `ends_at`
- THEN the system returns to the edit form with validation errors and old input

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
