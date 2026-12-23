# Public Raffle Detail Specification

## Purpose

Define the first direct public raffle detail page for published raffles only.

## Requirements

### Requirement: Published raffle detail route

The system MUST expose a public-host `GET /raffles/{id}` detail route for raffles in `published` status only. Public resolution MUST exclude non-published raffles at query, routing, or model-binding time rather than loading them and hiding them in the view. The route contract is ID-first; a future-compatible `GET /raffles/{id}/{slug?}` shape MAY be added later, but the leading segment MUST remain numeric.

#### Scenario: Published raffle detail resolves

- GIVEN a raffle has status `published`
- WHEN a public user requests `/raffles/{id}` on the public host
- THEN the raffle detail page is returned

#### Scenario: Non-published raffle detail is not found

- GIVEN a raffle has status `draft` or `closed`
- WHEN a public user requests `/raffles/{id}` on the public host
- THEN the system returns `404`

### Requirement: Friendly public raffle detail content

The system MUST display an escaped persisted title as primary identity, a separate visible numeric ID, and separate friendly lifecycle copy from Spanish translation keys, never raw enum/status values. Both title and ID MUST stay visible for `Sorteo #<ID>` titles. `starts_at` and `ends_at` MAY appear only as informational metadata. Identity presentation MUST NOT change numeric routing, lifecycle, visibility, or participation eligibility.

#### Scenario: Friendly status copy is shown separately

- GIVEN a published raffle detail page is rendered
- WHEN lifecycle information is displayed
- THEN visible status text uses friendly public copy
- AND it remains separate from the primary title and secondary numeric ID

#### Scenario: Availability dates remain informational

- GIVEN a published raffle has `starts_at` or `ends_at` values
- WHEN the public detail page is rendered
- THEN those values do not change lifecycle or participation messaging

#### Scenario: Authored markup is not interpreted

- GIVEN a published raffle title contains HTML or script-like text
- WHEN a public user opens its detail page
- THEN the title is visibly rendered as text and no authored markup is interpreted

#### Scenario: Backfilled identity preserves public behavior

- GIVEN published raffle ID `42` has title `Sorteo #42` and a determined participation eligibility
- WHEN a public user opens `/raffles/42`
- THEN `Sorteo #42`, a separate numeric reference `42`, and separate lifecycle status are visible
- AND route resolution, visibility, lifecycle, and participation eligibility remain unchanged

### Requirement: Participation availability is read-only

The system SHALL display participation availability from existing model predicates with no new actions or schema. The availability label and unavailable panel MUST use the scenario copy. When `Raffle::canAcceptParticipants()` is true, authenticated users MUST see read-only account identity and a CSRF POST while guests MUST see login/register links and no form. Otherwise participation actions MUST be omitted with existing rejection feedback. Ticket, number, and credits actions MUST NOT be added.

#### Scenario: Open participation shows guest entry action

- GIVEN a published raffle returns true from `canAcceptParticipants()`
- WHEN an anonymous visitor opens the public detail page
- THEN the availability label shows `Las inscripciones están abiertas`
- AND the page shows links to public login and registration for participation
- AND no participation form, editable `name` or `email` field, or submit action is shown
- AND the page does not describe the submission as a ticket or number

#### Scenario: Open participation shows account entry for authenticated user

- GIVEN a published raffle returns true from `canAcceptParticipants()`
- AND a public `User` with HTML-like characters in their name is authenticated on the `web` guard
- WHEN the public detail page is rendered
- THEN the escaped account name and email are visible as read-only text
- AND the page shows one participation POST to the participation route with CSRF protection and `Quiero participar`
- AND no editable `name` or `email` field, login link, or register link is shown

#### Scenario: Not-open participation shows not-open copy and no form

- GIVEN a published raffle returns false from `canAcceptParticipants()` and true from `canOpenParticipation()`
- WHEN the public detail page is rendered
- THEN the availability label and unavailable panel show `Las inscripciones todavía no abrieron`
- AND no participation form or account entry action is offered
- AND the page does not show open or closed availability copy

#### Scenario: Closed participation shows unavailable state

- GIVEN a published raffle returns false from `canAcceptParticipants()` and false from `canOpenParticipation()`
- WHEN the public detail page is rendered
- THEN the availability label and unavailable panel show `Las inscripciones están cerradas`
- AND no participation form or account entry action is offered
- AND the page does not show open or not-open availability copy

### Requirement: Open participation registration count visibility

The system MUST show a friendly persisted registration count on the public raffle detail page only when `Raffle::canAcceptParticipants()` is true. The copy MUST be neutral social-proof copy, including when the persisted count is zero, and MUST NOT imply capacity, odds, eligibility, ranking, ticket quantity, or guaranteed benefit. The surface MUST remain request-response rendered and MUST NOT introduce auto-refresh or realtime runtime behavior.

#### Scenario: Open participation shows friendly count

- GIVEN a published raffle can accept participants and has stored registrations
- WHEN the public detail page is rendered
- THEN the page shows a friendly persisted registration count
- AND the copy does not imply capacity, odds, eligibility, ranking, ticket quantity, or guaranteed benefit

#### Scenario: Open participation with zero registrations shows neutral count

- GIVEN a published raffle can accept participants and has zero stored registrations
- WHEN the public detail page is rendered
- THEN the page shows a friendly persisted zero-registration count
- AND the copy does not imply odds, capacity, eligibility, ranking, ticket quantity, or guaranteed benefit

#### Scenario: Closed participation hides count

- GIVEN a published raffle cannot accept participants
- WHEN the public detail page is rendered
- THEN no public registration count is shown
- AND the page still follows existing unavailable participation behavior

### Requirement: Discovery and alternate routes stay out of scope

The system MUST keep direct numeric detail access as the public raffle detail contract. The public home catalog MAY link to `/raffles/{id}` for discoverable published raffles. The system MUST NOT add slug-only public detail routing. Future optional slug decoration MAY be added only after the numeric ID segment.

#### Scenario: Home page catalog links use numeric detail routes

- GIVEN a public user opens the public home page
- WHEN published raffles are shown in the catalog
- THEN each raffle link targets `/raffles/{id}` for that raffle

#### Scenario: Slug route is unsupported in this slice

- GIVEN a public user attempts a slug-style raffle detail path
- WHEN the request is evaluated
- THEN this slice does not define a matching public raffle detail route
- AND a path like `/raffles/not-a-number` returns `404`

### Requirement: Informational dates do not control availability

The public detail page MUST show the exact note `Las fechas informadas no abren ni cierran las inscripciones automáticamente.` near its date metadata, including when no dates are informed. Populated dates MUST remain informational metadata and MUST NOT alter the availability label, form visibility, lifecycle messaging, or participation behavior.

#### Scenario: Note appears with informed dates

- GIVEN a published raffle has future or past informed dates
- WHEN the public detail page is rendered
- THEN the date metadata is displayed
- AND the informational date note is displayed near that metadata
- AND the availability state and form visibility remain determined only by the model predicates

#### Scenario: Note appears when dates are absent

- GIVEN a published raffle has no informed dates
- WHEN the public detail page is rendered
- THEN the empty-date metadata and informational date note are both displayed
- AND the availability state remains unchanged
