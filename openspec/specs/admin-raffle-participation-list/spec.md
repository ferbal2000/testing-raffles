# Admin Raffle Participation List Specification

## Purpose

Define admin-only per-raffle visibility into stored guest registrations without introducing operational participation management.

## Requirements

### Requirement: Protected per-raffle registration visibility

The system MUST expose an `admin-host` `GET /raffles/{raffle}/registrations` page only to authenticated admins, listing the canonical page of stored registrations for that raffle newest-first with `name`, normalized `email`, `created_at`, linked-user signal, and status. The page MUST show the current raffle's persisted title as its primary visible identity and numeric ID as a separate, visible secondary reference. The title MUST render as text so authored markup is escaped rather than interpreted, and title plus ID MUST remain visible for a backfilled `Sorteo #<ID>` title. Active rows MAY expose only flag/cancel actions. Flagged rows MUST expose only a bounded restore-to-active action that clears review. Cancelled rows MUST NOT expose mutation. Identity presentation MUST NOT change registration ordering, pagination, counts, actions, or the existing registration JSON contract. The page MUST NOT imply ticket, payment, draw, export, notification, generic restore, or workflow semantics.

(Previously: the protected registration page did not require the persisted title as primary identity or the numeric ID as a separate visible reference.)

#### Scenario: Authenticated admin opens a raffle registration list

- GIVEN an authenticated admin session and a raffle with stored registrations
- WHEN the admin requests `GET /raffles/{raffle}/registrations`
- THEN the page shows the raffle title as primary identity, its numeric ID separately, and allowed rows newest-first
- AND existing status actions, pagination, and counts remain unchanged

#### Scenario: Guest requests a raffle registration list

- GIVEN the request targets the admin host registrations page
- WHEN the requester is not authenticated as an admin
- THEN the system follows the existing admin authentication behavior

#### Scenario: Current raffle title is escaped

- GIVEN the current raffle title contains HTML or script-like text
- WHEN an authenticated admin opens its registrations page
- THEN the title is visibly rendered as text and no authored markup is interpreted

#### Scenario: Backfilled identity keeps both values visible

- GIVEN raffle ID `42` has the persisted title `Sorteo #42`
- WHEN an authenticated admin opens its registrations page
- THEN `Sorteo #42` and a separate numeric reference `42` are both visible

#### Scenario: Registration JSON remains unchanged

- GIVEN an existing registration snapshot or mutation response is requested
- WHEN the title-plus-ID heading is available on the HTML page
- THEN the registration JSON retains its existing fields and semantics
- AND no JSON field is added or removed solely for the heading identity

### Requirement: Explicit empty and sparse registration states

The system MUST show an explicit empty state when a raffle has no stored registrations, and MUST show a distinct filtered-zero state when the selected status filter matches none while the raffle has stored registrations. The system MUST also render registrations that lack an existing linked-user signal without inventing account linkage. Active rows MAY show only flag/cancel actions, flagged rows MUST show only restore-to-active / clear-review, and cancelled rows MUST show no mutation.
(Previously: only eligible active registration status actions could be shown on sparse registration rows.)

#### Scenario: Raffle has no registrations

- GIVEN a persisted raffle has no stored registrations
- WHEN an authenticated admin opens its registrations page
- THEN the system shows an explicit empty state instead of an empty table

#### Scenario: Registration has no linked-user signal

- GIVEN a raffle registration exists without a linked user reference
- WHEN an authenticated admin opens the registrations page
- THEN the system still shows the registration row
- AND the page does not invent account linkage

#### Scenario: Filtered zero results stay distinct from a true empty list

- GIVEN a raffle has stored registrations but none match the selected status filter
- WHEN an authenticated admin opens or navigates to that filtered URL
- THEN the system shows the filtered-zero state rather than the no-registrations empty state
- AND the whole-raffle summary counts remain visible
- AND a raffle with no stored registrations still shows the no-registrations empty state

### Requirement: URL-backed status filter

The system MUST let authenticated admins filter the registration list by status: All, Active, Flagged, or Cancelled. The canonical query MUST use `status=active`, `status=flagged`, or `status=cancelled`, and MUST omit `status` for All. Missing, malformed, empty, array, unknown, or explicit non-canonical `status` values MUST canonicalize to All using the existing GET redirect style. Unrelated query parameters MUST NOT survive canonicalization. Filter state MUST be URL-backed and work through links without JavaScript, with Spanish copy. Selecting another filter MUST navigate to page 1 for that filter. Pagination links, browser history navigation, and status actions MUST preserve the selected filter, including when a row leaves the filtered results and the current page clamps to the last matching page. Whole-raffle summary counts MUST remain unchanged by filtering; only matching rows and filtered pagination totals change. Action permissions, error paths, and preexisting unfiltered behavior MUST NOT change. No search or other list redesign is included.

#### Scenario: Filter rows without changing whole-raffle totals

- GIVEN a raffle has active, flagged, and cancelled registrations
- WHEN the admin opens `?status=active`, `?status=flagged`, `?status=cancelled`, or the unfiltered URL
- THEN only matching rows render newest-first for a selected status, or all rows render unfiltered
- AND the summary still reports whole-raffle active, flagged, cancelled, and total counts

#### Scenario: Canonical status query and linkable filters

- GIVEN the admin requests a supported, malformed, or unrelated-parameter filter query
- WHEN canonicalization runs for HTML or negotiated JSON
- THEN the canonical URL uses ordered `status` then `page` query parameters only, omitting `status` for All and omitting `page` for page 1
- AND filter links expose the canonical URLs for All, Active, Flagged, and Cancelled

#### Scenario: Filter persists through pagination, history, and status actions

- GIVEN the admin selected a status filter on a paginated list
- WHEN the admin pages, uses `popstate`, or performs an allowed status action through HTML or JSON
- THEN the authoritative response and canonical URL keep the selected filter
- AND a row that leaves the filtered results updates filtered pagination to clamp to the last matching page
- AND action permissions and error feedback behave exactly as before

### Requirement: Read-only current raffle registration summary

The system MUST show summary counts for the current raffle on `GET /raffles/{raffle}/registrations`. Counts MUST reflect persisted registrations for that raffle only and MUST visually separate active from cancelled totals so annulled registrations are not collapsed into one ambiguous total.

#### Scenario: Summary count appears with registrations

- GIVEN an authenticated admin opens a raffle registration list with active and cancelled registrations
- WHEN the page is rendered
- THEN active and cancelled totals are visually separated
- AND the registration list remains newest-first

#### Scenario: Summary count appears for empty list

- GIVEN an authenticated admin opens a raffle registration list with no stored registrations
- WHEN the page is rendered
- THEN the active and cancelled totals reflect zero persisted registrations
- AND the explicit empty state remains visible

### Requirement: Canonical registration pagination

Pages MUST contain 25 descending registration IDs without overlap, except sparse last pages. Counts MUST cover the raffle. When a status filter is selected, page rows and filtered pagination totals MUST cover only matching registrations while whole-raffle counts remain unchanged. Missing, malformed, zero, or negative `page` MUST canonicalize to page 1; over-last to the last page for the selected filter; empty raffles or filters to page 1.

#### Scenario: Canonical page matrix

- GIVEN empty raffles or explicit mixed-status IDs
- WHEN boundary/malformed/over-last pages are requested
- THEN identity, rows, ordering, non-overlap, filtered pagination, and whole-raffle counts MUST match this requirement without false emptiness

### Requirement: Authoritative snapshots and full fallback

HTML, page GET, mutation success, and stale conflict MUST share an authoritative snapshot that includes the selected status filter and additive filter metadata. Selected-filter rows MUST match the filter, filtered pagination totals MUST match the filter's whole-raffle count, and whole-raffle counts MUST remain unchanged. Only valid rows, counts, pagination, filter metadata, and actions MAY replace confirmed data. Without JavaScript, filter links, pagination, and flag/cancel/restore MUST work through links, forms, and reloads, preserving the selected filter through action forms and redirects.

#### Scenario: Snapshot and fallback matrix

- GIVEN confirmed data with/without JavaScript and an optional selected filter
- WHEN valid or malformed snapshot/action data arrives, or fallback controls are used
- THEN valid state/navigation MUST commit atomically; invalid data MUST preserve state and expose recovery
- AND filtered snapshots MUST reject mismatched filter metadata, row statuses, or filtered pagination totals

### Requirement: Deterministic navigation and accessibility

Navigation MUST commit data before history: success MUST push once, canonicalization replace once, and `popstate` never write. Superseded GETs MUST be ignored. Mutation/reconciliation MUST block links and defer latest `popstate`, consumed once. Success MUST focus the heading and announce the page; failure MUST retain focus and announce error.

#### Scenario: Request and history race matrix

- GIVEN GETs, mutation, reconciliation, or repeated `popstate` overlap
- WHEN responses resolve in any order
- THEN only the latest valid outcome MUST commit with exact history, deferral, focus, and live-region results

### Requirement: Non-optimistic mutation and bounded reconciliation

Consistency/recovery MUST outrank perceived speed; mutation MUST NOT be optimistic. One POST MUST commit valid success, or valid expected 409 stale state with feedback. Transport loss, malformed response, or unexpected failure MUST trigger one reconciliation GET and MUST NOT repeat POST. Failed reconciliation MUST preserve data, block mutation/navigation, and allow only another GET.

#### Scenario: Mutation outcome matrix

- GIVEN an action yields success, stale conflict, uncertainty, failed reconciliation, or retry
- WHEN handled
- THEN counts MUST be one POST; zero GET for valid 200/409, otherwise one automatic GET plus one per retry, committing only authoritative state

### Requirement: Terminal expiry and nested boundaries

Any page GET, POST, reconciliation, or retry 401/419 MUST preserve data, clear deferral, block interaction, expose login, and stop recovery. IDs MUST be numeric; nonexistent/cross-raffle registrations and malformed actions MUST fail without mutation or misleading state.

#### Scenario: Expiry and identity matrix

- GIVEN any asynchronous source or action route receives 401/419 or invalid nested identity
- WHEN processed
- THEN expiry MUST be terminal without later request/history writes; invalid identity MUST be rejected without mutation or misleading snapshot
