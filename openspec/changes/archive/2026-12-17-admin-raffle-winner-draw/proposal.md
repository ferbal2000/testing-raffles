# Proposal: Draw One Winner from a Closed Raffle

## Intent

Deliver the first winner extraction described in [approved issue #84](https://github.com/ferbal2000/testing-raffles/issues/84). An authenticated administrator can confirm one draw for a closed raffle and see its persisted result. Closing the raffle stops intake; only executing the draw fixes the set of eligible registrations.

## Scope

### In Scope

- Preview eligible and excluded registration counts before a separate administrator-confirmed draw.
- Freeze the active registrations at execution and select one winner with equal probability per eligible registration.
- Persist one final result with the executing administrator, execution time, and eligible registration IDs. Keep the result and evidence on the admin surface.
- Preserve the original result on retries and concurrent requests. Leave no partial result or evidence if persistence fails.

### Out of Scope

- Public results, notifications, or public verification of the draw.
- Payments, tickets, weighting, or identity verification. A registration is the unit of chance, not a verified person.
- Alternates, winner replacement, redraws, or changes to registration moderation rules.
- A separate certification workflow or an automatic draw at closure.

## Capabilities

### New Capabilities

- `draw-control`: Define eligibility, selection, atomic recording, and private access for one final draw.

### Modified Capabilities

- `raffle-lifecycle`: Clarify that overall closure stops new registrations without freezing status-based eligibility or executing a draw.

## Affected Areas

| Area | Expected impact |
| --- | --- |
| Admin raffle management | Preview, confirm, and view the result of a draw. |
| Raffle lifecycle and registrations | Check committed closure and use the active registrations at execution, without changing moderation. |
| Persistence and audit evidence | Record the winner and eligible set together, and prevent a second result. |
| Tests | Cover access, lifecycle, eligibility, empty and single-entry pools, retries, concurrency, and persistence failure. |

## Design Boundary

The design phase will decide how to represent the result and serialize execution against concurrent draws and registration status changes. This proposal does not introduce a new raffle status, choose a storage schema, or change public routing.
