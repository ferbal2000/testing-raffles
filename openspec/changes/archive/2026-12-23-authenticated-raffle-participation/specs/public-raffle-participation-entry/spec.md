# Delta for Public Raffle Participation Entry

## REMOVED Requirements

### Requirement: Guest participation entry submission

Guest participation is replaced by account-only participation in this change.

## ADDED Requirements

### Requirement: Authenticated participation entry submission

A new public participation submission MUST require a public `User` authenticated on the `web` guard and `Raffle::canAcceptParticipants()` true. Anonymous visitors MUST retain public browsing, and an admin session alone MUST NOT authorize participation. Existing hidden, non-numeric, not-open, closed, and stale responses MUST resolve before authentication when applicable. New records MUST use existing schema and default active status and MUST NOT represent tickets, chances, numbers, or quantities.

#### Scenario: Authenticated eligible submission is accepted

- GIVEN a published raffle returns true from `canAcceptParticipants()`
- AND a public `User` is authenticated on the `web` guard
- WHEN that user submits the participation POST
- THEN one participation entry is stored for that raffle linked to that account
- AND the stored status defaults to `active`
- AND the response redirects with the existing participation-success feedback

#### Scenario: Guest browsing remains public

- GIVEN a raffle is published
- WHEN an anonymous visitor opens the public catalog, raffle detail, or prize image
- THEN the public browsing response remains available without authentication

#### Scenario: Available guest HTML submission is redirected without mutation

- GIVEN a published raffle returns true from `canAcceptParticipants()`
- WHEN an anonymous visitor sends an HTML POST to participation with any submitted name/email
- THEN the response redirects to the public login route
- AND the session intended URL is the public raffle detail GET URL
- AND no registration is created and the registration count is unchanged

#### Scenario: Available guest JSON submission returns 401 without mutation

- GIVEN a published raffle returns true from `canAcceptParticipants()`
- WHEN an anonymous visitor sends a JSON POST to participation
- THEN the response status is `401`
- AND no registration is created and the registration count is unchanged

#### Scenario: Admin session alone is not authorized

- GIVEN an admin is authenticated on the admin guard on the admin boundary
- AND no public `web` user is authenticated
- WHEN the request posts participation on the public host
- THEN the response treats the requester as a guest
- AND no registration is created and the registration count is unchanged

#### Scenario: Existing unavailable and hidden resolution precedes guest authentication

- GIVEN a hidden or non-numeric raffle is posted
- OR a published not-open or closed raffle is posted
- OR a stale previously viewed raffle became closed or hidden
- WHEN an anonymous visitor posts participation
- THEN the existing `404` or unavailable redirect/feedback response is returned before authentication is required
- AND no registration is created and the registration count is unchanged

### Requirement: Server-derived account identity

For an authenticated submission, the system MUST derive stored `name`, normalized lowercase trimmed `email`, and `user_id` from the authenticated public `User` account, ignoring any submitted identity fields. The request and UI MUST NOT require editable guest identity fields.

#### Scenario: Stored identity comes from the authenticated account

- GIVEN a public `User` has an account name and mixed-case email
- WHEN that user submits participation with different or forged submitted `name`, `email`, `user_id`, or status values
- THEN the stored registration uses the account's name, normalized account email, account ID, and default active status
- AND submitted identity and status values are ignored

#### Scenario: Existing active default and transaction path are reused

- GIVEN an eligible open raffle is posted by an authenticated public user
- WHEN the submission transaction persists the registration
- THEN it reuses the existing raffle row lock, eligibility revalidation, and duplicate-safe create-or-first behavior
- AND no schema migration or new dependency is introduced

## MODIFIED Requirements

### Requirement: Per-raffle email uniqueness

The system MUST allow at most one participation entry per raffle per normalized email. Duplicate attempts MUST NOT create another entry, MUST NOT modify or link an existing historical row (including guest rows), and MUST return the friendly non-technical duplicate feedback. Historical guest entries MUST NOT be claimed, rewritten, or deleted.

#### Scenario: Duplicate email is handled safely

- GIVEN a raffle already has a participation entry for a normalized email
- WHEN an authenticated public user with that normalized account email submits participation for that raffle
- THEN the system does not create another participation entry
- AND the response shows the existing duplicate feedback

#### Scenario: Historical guest duplicate remains unmodified

- GIVEN a raffle already has a guest participation entry for a normalized email with stored name, status, timestamps, and null `user_id`
- WHEN an authenticated public user with the same normalized email submits participation for that raffle
- THEN no new registration is created and the registration count is unchanged
- AND the historical guest row keeps its exact name, email, null `user_id`, status, created timestamp, and updated timestamp
