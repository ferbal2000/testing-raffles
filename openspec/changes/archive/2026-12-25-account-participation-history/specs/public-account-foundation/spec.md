# Delta for Public Account Foundation

## ADDED Requirements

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
