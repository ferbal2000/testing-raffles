# Delta for Public Raffle Detail

## MODIFIED Requirements

### Requirement: Participation availability is read-only

The system SHALL display participation availability from existing model predicates with no new actions or schema. The detail availability label and unavailable panel MUST use the exact state copy defined in the scenarios. When `Raffle::canAcceptParticipants()` is true the page MUST offer the guest `name` and `email` form; otherwise it MUST omit the form and preserve existing POST rejection and unavailable feedback. Ticket-intent, number allocation, and public-auth actions MUST NOT be added.

#### Scenario: Open participation shows guest entry action

- GIVEN a published raffle returns true from `canAcceptParticipants()`
- WHEN the public detail page is rendered
- THEN the availability label shows `Las inscripciones están abiertas`
- AND the page shows a guest participation form for `name` and `email`
- AND the page does not describe the submission as a ticket or number

#### Scenario: Not-open participation shows not-open copy and no form

- GIVEN a published raffle returns false from `canAcceptParticipants()` and true from `canOpenParticipation()`
- WHEN the public detail page is rendered
- THEN the availability label and unavailable panel show `Las inscripciones todavía no abrieron`
- AND no participation form is offered
- AND the page does not show open or closed availability copy

#### Scenario: Closed participation shows unavailable state

- GIVEN a published raffle returns false from `canAcceptParticipants()` and false from `canOpenParticipation()`
- WHEN the public detail page is rendered
- THEN the availability label and unavailable panel show `Las inscripciones están cerradas`
- AND no participation form is offered
- AND the page does not show open or not-open availability copy

## ADDED Requirements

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
