# Admin Raffle Winner Draw
Approved issue: [#84](https://github.com/ferbal2000/testing-raffles/issues/84) · Branch: `feat/admin-raffle-winner-draw` · Base: `bf607f2`.
Current authorization: T1 verified; T2 authorized; T3 not authorized. OpenSpec proposal, design, and acceptance scenarios: `openspec/changes/admin-raffle-winner-draw/`.

## Specs

S1 — Issue #84, acceptance: “Save the winner, administrator, timestamp, and IDs of the eligible registrations together. A persistence failure leaves no partial result or evidence. Registration status changes after the draw do not change the recorded pool or winner.”

S2 — Issue #84, acceptance: “Resending the request or confirming concurrently does not run a second draw: successful requests see the same stored winner.”

S3 — Approved `design.md`, persistence: “Use a composite foreign key from `(raffle_id, winner_registration_id)` to the same columns by meaning in `raffle_registrations` (`raffle_id`, `id`), backed by a unique constraint on the referenced pair. Add a database check that the snapshot is a non-empty JSON array containing the winner.”

S4 — Issue #84, acceptance: “Before confirming, an administrator can see how many registrations are eligible and excluded. At execution, the draw freezes the active registrations only. Flagged and cancelled registrations do not participate. With five active, two flagged and one cancelled, only the five active registrations can win.”

S5 — Issue #84, acceptance: “Only an authenticated administrator can execute the draw or view its result. The raffle must be closed; closing registration alone is insufficient, and closing the raffle does not trigger a draw automatically.”

## Tasks

- [x] T1 — Persist one immutable draw result (S1–S3, persistence only); route: scoped implementation, PostgreSQL RED/GREEN, independent verification, native RDD review; commit: `968dbb3`. Risk: item 1 (durable evidence and migration constraints).
- [ ] T2 — Select and commit a winner exactly once (S1–S2, S4; closed-state gate from S5); route: scoped implementation, PostgreSQL RED/GREEN with two independent connections, independent verification and native RDD review; commit: pending. Risk: item 4 (transaction ordering and concurrent confirmations).
- [ ] T3 — Add the admin-only workflow (S4–S5); route: pending authorization and HTTP boundary verification; commit: pending.

## Log

L1 — User: “Arranquemos”.

L2 — T1 evidence: PostgreSQL RED exited 2 (`SQLSTATE[42P01]`, missing `raffle_draws`). The focused GREEN and parent spot check each passed 9 tests (56 assertions); the full isolated suite passed 255 tests (1,354 assertions). Committed as `689847d`; the config repair and OpenSpec drafts are not included. Native ASSESS classified this exact committed range as high.

L3 — The first independent setup ran zero tests because the parent Compose overlay still allowed cache writes in the primary checkout. A corrected `git archive` scratch checkout with read-only vendor and its own tmpfs PostgreSQL ran once and passed 9 tests (56 assertions), verifying S1–S3 within T1. The read-only vendor mount blocked a nonessential Pest result-cache write. Both isolated Docker projects were cleaned up.

L4 — Native RDD lineage `review-23c3eac61632c78a` reported `R1-001` and `R3-001`. The user authorized one local correction and an amend, and the provider accepted a 64-diff-line plan. Two focused tests first failed because direct UPDATE/DELETE did not throw; after the trigger, the focused suite passed 11 tests (62 assertions). The first full-suite attempt timed out with repeated PostgreSQL duplicate-function errors during `migrate:fresh`. On the same disposable database, after making the migration recreate its own function, the full suite passed 257 tests (1,360 assertions), exit 0. A read-only vendor cache warning remained non-blocking.

L5 — User: “se frenó porque se acabó el limite de 5 horas de codex. Continuemos”.

L6 — Amended the local T1 commit to `968dbb3` (40 inserted diff lines across only the authorized migration and its tests). The validated file bytes were confirmed before committing; no passed checks were replayed. The disposable PostgreSQL project was removed.

L7 — Native targeted validation approved `968dbb3`; acknowledgement closed and consumed lineage `review-23c3eac61632c78a` (`native-approved-acknowledgement-completed`). Informational R4-001 remains: building the supporting unique index takes an exclusive registration-table lock; production duration has not been measured. No delivery or T2 work occurred.

L8 — Independent verification also passed on the exact amended commit `968dbb3`: committed migration/test blobs matched the isolated archive; `git diff --check` exited 0. The focused migration suite passed 11 tests (62 assertions); a second Laravel process ran the two protection tests against the same PostgreSQL without a database reset and passed (6 assertions). UPDATE/DELETE returned `55000` and retained the original result. The only warning was Pest's blocked write to its read-only cache. The disposable PostgreSQL container and network were removed; no native review or full suite was replayed.

L9 — User: “continuemos” in response to the proposed T2 transaction and real concurrent confirmation tests. T2 only, starting from `968dbb3`; no HTTP/panel or delivery authorization.

L10 — T2 RED exited 2 (9 failures, missing draw action). The first GREEN attempt exited 1 at the timestamp assertion because the T1 PostgreSQL column rounds to whole seconds; test bounds were aligned to that declared precision, without changing T1. The focused GREEN and parent spot check each passed 9 tests (68 assertions). The isolated full suite passed 266 tests (1,428 assertions); `pg_blocking_pids` and `pg_stat_activity` showed one confirmer waiting for the other before both returned the same stored result. A narrow unexpected-writer primary-key recovery is implemented but not yet forced end-to-end. Independent verification and native assessment remain pending.
