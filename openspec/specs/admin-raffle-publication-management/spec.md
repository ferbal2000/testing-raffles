# Admin Raffle Publication Management Specification

## Purpose

Define the admin-only action that publishes draft raffles through the existing raffle lifecycle rule.

## Requirements

### Requirement: Admins publish draft raffles only

The system MUST restrict publication to admins and revalidate the fresh raffle under a row lock inside one transaction. New raffles MUST have a selected product, frozen atomically before publication as defined by raffle-product-prize. Pre-feature raffles MUST remain prize-optional. Non-draft submissions MUST retain existing rejection feedback without mutation or success feedback.

#### Scenario: Admin publishes a draft raffle

- GIVEN an authenticated admin and a raffle whose committed status is `draft`
- WHEN the admin confirms and submits the publish action
- THEN the locked fresh raffle transitions to `published`
- AND the admin is redirected to the raffle index with publish success feedback

#### Scenario: Guest cannot publish a raffle

- GIVEN a persisted raffle in `draft`
- WHEN an unauthenticated requester submits the publish action on the admin host
- THEN the system rejects the request using existing admin authentication behavior
- AND the raffle remains `draft`

#### Scenario: Non-draft publish submission is rejected

- GIVEN a persisted raffle's committed status is not `draft`
- WHEN an authenticated admin submits the publish action
- THEN the system rejects the lifecycle transition with existing invalid-publish feedback and no publish-success flash
- AND the raffle status and other business data are unchanged

#### Scenario: Stale draft-bound publish cannot reopen a closed raffle

- GIVEN the submitted route-bound model still says `draft` after the raffle was committed as `closed`
- WHEN an authenticated admin submits the publish action
- THEN fresh locked revalidation rejects publication with existing invalid-publish feedback and no publish-success flash
- AND status, availability fields, participation audit fields, and registrations remain unchanged
- AND the raffle remains unresolved by existing public published-only lookup

#### Scenario: Publish emits deterministic lock-before-update evidence

- GIVEN SQL statements for a successful publish command are recorded in execution order
- WHEN the recorded statements are inspected
- THEN a raffle-row `SELECT ... FOR UPDATE` appears before the raffle update
- AND this ordering is evidence of the command protocol, not proof of simultaneous-session lock waiting

### Requirement: Publishing changes public visibility only

The system SHALL treat successful publication as the existing `draft -> published` lifecycle transition. Publishing MUST NOT open participation, close participation, select winners, create tickets, moderate registrations, or create a reversible published-to-draft workflow.

#### Scenario: Published raffle becomes publicly resolvable

- GIVEN a draft raffle is not publicly resolvable
- WHEN an authenticated admin successfully publishes it
- THEN the raffle becomes publicly resolvable under existing published-only visibility rules

#### Scenario: Publishing does not open participation

- GIVEN a draft raffle has null participation open and close timestamps
- WHEN an authenticated admin successfully publishes it
- THEN participation timestamps remain unchanged
- AND participation acceptance is still governed by the existing participation rule
