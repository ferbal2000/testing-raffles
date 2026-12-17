## MODIFIED Requirements

### Requirement: Close from published only

The system MUST allow an authenticated admin to close a raffle only when its fresh committed lifecycle state is `published`, regardless of whether participation is active, already closed, or never opened. The confirmed close action SHALL serve as temporary manual certification without a separate certification record or workflow. A successful close MUST atomically set `closed`, remove public availability, stop further registrations, and close active participation. Closure MUST NOT freeze status-based draw eligibility, perform a draw, create a `ready_to_draw` or `drawn` state, or imply revenue automation. Any draw eligibility and execution MUST be determined separately under `draw-control`.

#### Scenario: Close a published raffle

- GIVEN a persisted raffle whose fresh committed status is `published`
- WHEN an authenticated admin submits the confirmed close action
- THEN the raffle becomes `closed`, leaves public availability, and stops accepting new registrations
- AND any active participation closes in the same atomic outcome

#### Scenario: Draft raffle cannot close directly

- GIVEN a persisted raffle in `draft`
- WHEN the close action is executed
- THEN the system rejects the transition

#### Scenario: Already-closed raffle cannot close again

- GIVEN a persisted raffle whose committed status is `closed`
- WHEN the close action is executed
- THEN the system rejects the transition and mutates no lifecycle or audit data

#### Scenario: Coupled closure cannot partially persist

- GIVEN a `published` raffle whose required active-participation closure cannot complete
- WHEN an authenticated admin attempts overall close
- THEN neither `closed` status nor any participation closure change persists

#### Scenario: Closure creates conceptual future draw eligibility only

- GIVEN a raffle has closed successfully
- WHEN its lifecycle meaning and persisted state are inspected
- THEN it is conceptually eligible for a separate draw but remains `closed` without `ready_to_draw` or `drawn` state
- AND closure has not fixed any draw candidate pool, selected a winner, or executed a draw
- AND no payment, advertising, or revenue automation is implied
