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
