# Delta for Public Raffle Catalog

## ADDED Requirements

### Requirement: Catalog availability distinguishes not open, open, and closed

Each public catalog card MUST display its own participation availability using the exact state copy defined in the scenarios, derived from `Raffle::canAcceptParticipants()` and `Raffle::canOpenParticipation()`. Availability MUST NOT be inferred from informed dates. Existing catalog visibility, card content, descending-ID ordering, lean-card behavior, and numeric detail links MUST remain unchanged.

#### Scenario: Catalog card shows not-open availability

- GIVEN a visible published raffle returns false from `canAcceptParticipants()` and true from `canOpenParticipation()`
- WHEN the public catalog is rendered
- THEN that raffle card shows `Las inscripciones todavía no abrieron`
- AND it does not show open or closed availability copy

#### Scenario: Catalog card shows open availability

- GIVEN a visible published raffle returns true from `canAcceptParticipants()`
- WHEN the public catalog is rendered
- THEN that raffle card shows `Las inscripciones están abiertas`
- AND it does not show not-open or closed availability copy

#### Scenario: Catalog card shows closed availability

- GIVEN a visible published raffle returns false from `canAcceptParticipants()` and false from `canOpenParticipation()`
- WHEN the public catalog is rendered
- THEN that raffle card shows `Las inscripciones están cerradas`
- AND it does not show open or not-open availability copy
