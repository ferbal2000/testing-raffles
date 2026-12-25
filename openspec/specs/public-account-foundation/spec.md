# public-account-foundation Specification

## Purpose

Define the bounded public account slice using the existing public `User` / `users` / `web` identity boundary, with admin isolation and account-only raffle participation.

## Requirements

### Requirement: Public account entry routes

The system MUST expose public-host routes `GET|POST /register`, `GET|POST /login`, `GET /account`, and `POST /logout` in both configured-host and existing fallback modes. The forms MUST use the `guest:web` middleware and the private landing/logout MUST use `auth:web`. The system MUST NOT add remember-me fields or change admin routes.

#### Scenario: Guest opens public account forms

- GIVEN a guest requests public signup or login on the public host
- WHEN the page is rendered
- THEN the Spanish public form is returned with the expected field names
- AND no admin copy or remember-me field is shown

#### Scenario: Fallback public account routes resolve

- GIVEN the public host configuration is unavailable
- WHEN public account routes are registered and a guest requests the private landing
- THEN the route exists without a domain and redirects to the public login route

### Requirement: Normalized account signup

The system MUST require a trimmed `name`, a trimmed and lowercased valid `email`, and a confirmed `password` of at least 8 characters. It MUST reject missing, malformed, short, unconfirmed, or duplicate normalized email input without creating a user or session and without flashing passwords.

#### Scenario: Valid signup creates and signs in an account

- GIVEN a guest submits a trimmed name, mixed-case spaced email, and matching 8+ character password
- WHEN the signup request is processed
- THEN one `User` is stored with trimmed name, normalized email, hashed password, and null `email_verified_at`
- AND the public `web` guard is authenticated, the admin guard remains guest, the session rotates, and the response redirects to `public.account`
- AND no Registered event, mail, or notification is dispatched

#### Scenario: Invalid signup input is rejected

- GIVEN a guest submits missing name or email, malformed email, short password, or mismatched confirmation
- WHEN the signup request is processed
- THEN no user or public session is created
- AND Spanish validation feedback returns with old name/email input and no flashed password fields

#### Scenario: Duplicate normalized email is rejected

- GIVEN a user already exists with a normalized email
- WHEN signup is submitted with different case or surrounding spaces for that email
- THEN no second user or public session is created
- AND Spanish duplicate-email feedback is returned

### Requirement: Public credential login

The system MUST normalize email for login, create a `web` session only for valid credentials, and return one generic Spanish invalid-credentials message for unknown email or wrong password. It MUST NOT honor remember-me, create users, or flash passwords.

#### Scenario: Valid login creates a public session

- GIVEN an existing public user with a valid password
- WHEN login is submitted with mixed-case spaced email and the correct password
- THEN the public `web` guard is authenticated and admin remains guest
- AND the session rotates and the response redirects to `public.account`
- AND no remember-me cookie is issued even if a remember field is posted

#### Scenario: Invalid login is rejected generically

- GIVEN login is submitted with an unknown email or wrong password
- WHEN the request is processed
- THEN the guest remains unauthenticated and no user is created
- AND the same generic Spanish invalid-credentials error returns without a flashed password

### Requirement: Guest and authenticated redirects

Guest HTML requests to the protected public landing MUST redirect to `public.login`, while JSON requests MUST remain `401`. Already-authenticated public visitors requesting guest-only public forms MUST redirect to `public.account`, never Laravel's default `/dashboard`. Admin and non-public redirect behavior MUST remain unchanged.

#### Scenario: Guest requests private landing

- GIVEN an unauthenticated request targets `GET /account`
- WHEN the request expects HTML
- THEN the response redirects to `public.login`
- AND when the request expects JSON, the response is `401`

#### Scenario: Authenticated public visitor opens guest form

- GIVEN the public `web` guard is authenticated
- WHEN the visitor requests public login or signup
- THEN the response redirects to `public.account`
- AND it does not redirect to `/dashboard`

### Requirement: Minimal private landing and logout

The system MUST show the authenticated public user's escaped name and email on `GET /account`, provide logout, and invalidate the public session on `POST /logout`. Logout MUST redirect to `public.login` and later protected requests MUST require login again without affecting admin authentication.

#### Scenario: Private landing displays escaped identity

- GIVEN an authenticated public user has HTML-like characters in their name
- WHEN `GET /account` is rendered
- THEN the name and email are visible as escaped text and the logout action is present

#### Scenario: Logout invalidates access

- GIVEN an authenticated public session
- WHEN logout is submitted
- THEN the public guard becomes guest, the session is invalidated, and the response redirects to `public.login`
- AND a later protected request redirects to `public.login`

### Requirement: Immediate usability and deferred verification

A new public account MUST be usable immediately while `email_verified_at` remains `null`. The system MUST NOT send verification mail or events, implement Google login, password reset, or communications, or mark the account verified in this slice.

#### Scenario: New account reaches private landing while unverified

- GIVEN a user was just created through public signup
- WHEN the authenticated user opens `GET /account`
- THEN the private landing is returned while `email_verified_at` remains `null`
- AND no verification mail or notification was sent

### Requirement: Public and admin identity isolation

Public account flows MUST use the existing public `User` / `users` / `web` guard and public session cookie. Admin sessions MUST NOT authenticate the public landing, and public sessions MUST NOT authenticate admin routes or admin guard probes.

#### Scenario: Admin session stays out of public account

- GIVEN an admin is authenticated on the admin host
- WHEN the admin session is used to request public `/account`
- THEN the request redirects to `public.login`
- AND the admin session remains authenticated on the admin boundary

#### Scenario: Public session stays out of admin routes

- GIVEN a public user is authenticated on the public host
- WHEN that session is sent to the admin host protected route
- THEN the admin route redirects to admin login
- AND the admin guard probe remains unauthenticated

### Requirement: Account-only participation and future ticket scope

New public participation MUST require an authenticated public `web` account. Anonymous visitors retain browsing but cannot create registrations. Historical guest rows with `user_id` null MUST remain untouched, and duplicate rejection still applies. This slice MUST NOT add credits, tickets, multiple participations per user, draw changes, payments, verification, communications, historical account linking, or deletion; those remain documented future work only.

#### Scenario: Public account is required for new participation

- GIVEN a published raffle can accept participants and a public user exists with the same email as a historical guest registration
- WHEN a guest attempts to submit participation for that email
- THEN the guest is redirected or receives `401` according to request type without creating or changing any registration
- AND when the matching public user is authenticated and submits participation, duplicate rejection returns the existing feedback without linking or changing the historical guest row
- AND no ticket, credit, or multiple-participation behavior is introduced

### Requirement: Account-scoped participation history

The system MUST show on the authenticated public `GET /account` page only raffle registrations linked by `user_id` to the current authenticated public account. The system MUST NOT associate, claim, or display historical guest registrations or other accounts' registrations by matching email. The system MUST include linked registrations regardless of registration status and MUST NOT expose administrative registration status.

#### Scenario: Account sees only its linked registrations

- GIVEN a public user has linked registrations, another public account has linked registrations, and a historical guest registration shares the first account's email with `user_id` null
- WHEN the first user requests public account history
- THEN only the first user's `user_id`-linked registrations are shown
- AND the other account's registrations and the same-email historical guest registration are absent
- AND no registration row is linked, changed, or deleted

#### Scenario: Guest and admin sessions cannot read account history

- GIVEN a guest or an admin-only session requests the public account page
- WHEN the request is evaluated through the public boundary
- THEN the guest HTML request redirects to public login, the guest JSON request returns `401`, and the admin session does not authenticate the public account
- AND no history is rendered

### Requirement: Read-only raffle state rows

The system MUST render published and closed raffle registrations, MUST exclude registrations whose raffle is a draft, MUST link published raffle titles to the existing public detail route, and MUST retain closed raffle rows without a link. The system MUST NOT change existing public raffle detail visibility.

#### Scenario: Published raffle is linked

- GIVEN a linked registration belongs to a published raffle
- WHEN the account history is rendered
- THEN the escaped raffle title is shown with a link to that raffle's public detail route

#### Scenario: Closed raffle is retained without a link

- GIVEN a linked registration belongs to a closed raffle
- WHEN the account history is rendered
- THEN the escaped raffle title is shown as a row without a link to that raffle's public detail route
- AND requesting that closed raffle's public detail still returns `404`

#### Scenario: Draft raffle is hidden

- GIVEN a linked registration belongs to a draft raffle
- WHEN the account history is rendered
- THEN that registration is not shown

#### Scenario: Linked registration statuses stay read-only and hidden

- GIVEN the authenticated account has linked registrations with active, flagged, and cancelled statuses
- WHEN the account history is rendered
- THEN all linked registration rows remain visible without administrative status labels, filters, or actions
- AND no ticket, number, eligibility, or guaranteed-benefit promise is shown

### Requirement: Ordered paginated history and empty state

The system MUST show each history row's escaped raffle title and registration date ordered by newest registration ID first, with 25 rows per page. Page handling MUST be account-local, deterministic for valid pages, and safe for malformed, zero, negative, or out-of-range page input without server errors. The system MUST show an explicit Spanish empty message when no visible participations exist. History requests MUST be read-only and MUST NOT mutate registrations, users, or schema/data.

#### Scenario: Newest registrations paginate at 25 rows

- GIVEN an account has 26 linked registrations for published or closed raffles
- WHEN the account requests the default history page and page 2
- THEN page 1 shows the 25 newest registration IDs in descending order and page 2 shows the remaining oldest row
- AND each row shows the raffle title and registration date

#### Scenario: Malformed or out-of-range pages are handled safely

- GIVEN an account has paginated history
- WHEN a request supplies a malformed scalar, malformed array, zero, negative, or above-last page value
- THEN the response remains successful and resolves deterministically to a valid page (the first page for malformed or non-positive input and the last page for above-last input)

#### Scenario: Escaped titles and dates are displayed

- GIVEN a linked raffle title contains HTML or script-like text
- WHEN the account history is rendered
- THEN the title is visibly shown as escaped text with its registration date and no authored markup is interpreted

#### Scenario: Empty history shows explicit copy

- GIVEN the authenticated account has no linked published or closed registrations
- WHEN the account history is rendered
- THEN an explicit Spanish empty-state message is shown

#### Scenario: Viewing history does not mutate data

- GIVEN linked registrations and users exist
- WHEN the account history page is requested
- THEN registration fields, statuses, timestamps, counts, and user records remain unchanged

### Requirement: Deferred closed-raffle public access boundary

The system MUST keep public closed-raffle detail access unavailable in this change. Future public access for closed raffles by any visitor, including guests and registered visitors, MUST remain documented as a separate future task only. This change MUST NOT introduce that future access, schema changes, migrations, or data changes.

#### Scenario: Closed raffle public detail remains unavailable

- GIVEN a closed raffle exists
- WHEN a guest or registered visitor requests its public detail route
- THEN the public detail response remains `404`
- AND the future closed-raffle access task remains documented but unimplemented
