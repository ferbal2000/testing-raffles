# Delta for Public Account Foundation

## REMOVED Requirements

### Requirement: Guest participation and future ticket scope are preserved

Guest participation preservation is superseded by account-only participation in this change.

## ADDED Requirements

### Requirement: Account-only participation and future ticket scope

New public participation MUST require an authenticated public `web` account. Anonymous visitors retain browsing but cannot create registrations. Historical guest rows with `user_id` null MUST remain untouched, and duplicate rejection still applies. This slice MUST NOT add credits, tickets, multiple participations per user, draw changes, payments, verification, communications, historical account linking, or deletion; those remain documented future work only.

#### Scenario: Public account is required for new participation

- GIVEN a published raffle can accept participants and a public user exists with the same email as a historical guest registration
- WHEN a guest attempts to submit participation for that email
- THEN the guest is redirected or receives `401` according to request type without creating or changing any registration
- AND when the matching public user is authenticated and submits participation, duplicate rejection returns the existing feedback without linking or changing the historical guest row
- AND no ticket, credit, or multiple-participation behavior is introduced
