# Admin Raffle Winner Draw
Approved issue: [#84](https://github.com/ferbal2000/testing-raffles/issues/84) · Branch: `feat/admin-raffle-winner-draw` · Base: `bf607f2`.
Current authorization: T1 only. OpenSpec proposal, design, and acceptance scenarios: `openspec/changes/admin-raffle-winner-draw/`.

## Specs

S1 — Issue #84, acceptance: “Save the winner, administrator, timestamp, and IDs of the eligible registrations together. A persistence failure leaves no partial result or evidence. Registration status changes after the draw do not change the recorded pool or winner.”

S2 — Issue #84, acceptance: “Resending the request or confirming concurrently does not run a second draw: successful requests see the same stored winner.”

S3 — Approved `design.md`, persistence: “Use a composite foreign key from `(raffle_id, winner_registration_id)` to the same columns by meaning in `raffle_registrations` (`raffle_id`, `id`), backed by a unique constraint on the referenced pair. Add a database check that the snapshot is a non-empty JSON array containing the winner.”

S4 — Issue #84, acceptance: “Before confirming, an administrator can see how many registrations are eligible and excluded. At execution, the draw freezes the active registrations only. Flagged and cancelled registrations do not participate. With five active, two flagged and one cancelled, only the five active registrations can win.”

S5 — Issue #84, acceptance: “Only an authenticated administrator can execute the draw or view its result. The raffle must be closed; closing registration alone is insufficient, and closing the raffle does not trigger a draw automatically.”

## Tasks

- [ ] T1 — Persist one immutable draw result (S1–S3, persistence only); route: scoped implementation, PostgreSQL RED/GREEN, independent verification, native RDD assessment; commit: pending. Risk: item 1 (durable evidence and migration constraints).
- [ ] T2 — Select and commit a winner exactly once (S1–S2, S4); route: pending authorization, verification, and PostgreSQL two-connection proof; commit: pending.
- [ ] T3 — Add the admin-only workflow (S4–S5); route: pending authorization and HTTP boundary verification; commit: pending.

## Log

L1 — User: “Arranquemos”.

L2 — T1 evidence: PostgreSQL RED exited 2 (`SQLSTATE[42P01]`, missing `raffle_draws`). The focused GREEN and parent spot check each passed 9 tests (56 assertions); the full isolated suite passed 255 tests (1,354 assertions). Independent verification and RDD remain pending.
