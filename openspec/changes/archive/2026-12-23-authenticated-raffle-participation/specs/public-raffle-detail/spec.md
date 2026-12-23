# Delta for Public Raffle Detail

## MODIFIED Requirements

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
