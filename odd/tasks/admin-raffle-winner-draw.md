# Admin Raffle Winner Draw
Approved issue: [#84](https://github.com/ferbal2000/testing-raffles/issues/84) · Branch: `feat/admin-raffle-winner-draw` · Base: `bf607f2`.
Current status: T1–T3 and final acceptance verified; local OpenSpec archive authorized and complete. The user authorized a local archive work-unit commit only. External delivery and migration of development or production data are not authorized. Archived OpenSpec proposal, design, and acceptance scenarios: `openspec/changes/archive/2026-12-17-admin-raffle-winner-draw/`.

## Specs

S1 — Issue #84, acceptance: “Save the winner, administrator, timestamp, and IDs of the eligible registrations together. A persistence failure leaves no partial result or evidence. Registration status changes after the draw do not change the recorded pool or winner.”

S2 — Issue #84, acceptance: “Resending the request or confirming concurrently does not run a second draw: successful requests see the same stored winner.”

S3 — Approved `design.md`, persistence: “Use a composite foreign key from `(raffle_id, winner_registration_id)` to the same columns by meaning in `raffle_registrations` (`raffle_id`, `id`), backed by a unique constraint on the referenced pair. Add a database check that the snapshot is a non-empty JSON array containing the winner.”

S4 — Issue #84, acceptance: “Before confirming, an administrator can see how many registrations are eligible and excluded. At execution, the draw freezes the active registrations only. Flagged and cancelled registrations do not participate. With five active, two flagged and one cancelled, only the five active registrations can win.”

S5 — Issue #84, acceptance: “Only an authenticated administrator can execute the draw or view its result. The raffle must be closed; closing registration alone is insufficient, and closing the raffle does not trigger a draw automatically.”

## Tasks

- [x] T1 — Persist one immutable draw result (S1–S3, persistence only); route: scoped implementation, PostgreSQL RED/GREEN, independent verification, native RDD review; commit: `968dbb3`. Risk: item 1 (durable evidence and migration constraints).
- [x] T2 — Select and commit a winner exactly once (S1–S2, S4; closed-state gate from S5); route: scoped implementation, PostgreSQL RED/GREEN with two independent connections, independent verification and native RDD review; commit: `3cac7db`. Risk: item 4 (transaction ordering and concurrent confirmations).
- [x] T3 — Add the admin-only workflow (S1 result, S4–S5); route: scoped implementation with HTTP RED/GREEN, isolated end-to-end smoke, independent verification and native RDD review; commit: `841e7f5`. Risk: item 2 (admin-only result, evidence and state-changing endpoint).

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

L10 — T2 RED exited 2 (9 failures, missing draw action). The first GREEN attempt exited 1 at the timestamp assertion because the T1 PostgreSQL column rounds to whole seconds; test bounds were aligned to that declared precision, without changing T1. The focused GREEN and parent spot check each passed 9 tests (68 assertions). The isolated full suite passed 266 tests (1,428 assertions); `pg_blocking_pids` and `pg_stat_activity` showed one confirmer waiting for the other before both returned the same stored result. A narrow unexpected-writer primary-key recovery is implemented but not yet forced end-to-end.

L11 — T2 committed as `3cac7db` on base `968dbb3`; all five source/test files match the isolated tested bytes. This review boundary is 441 additions and four deletions (445 diff lines incl. tracking), over the roughly 400-line advisory budget. No PR shape or over-budget exception was chosen. RDD ASSESS marked the exact committed T2 range high, risk item 4, review due.

L12 — Independent verification on the isolated exact `3cac7db` archive passed 9 tests (68 assertions); committed diff check exited 0, and implementation/test bytes matched. S1, S2, S4 execution and the S5 closed-state gate passed. It observed the blocked backend and the same persisted result from both connections. The defensive primary-key recovery was inspected, not exercised by forcing an out-of-band writer; the production RNG and replica routing were inspected rather than separately exercised. The isolated Docker projects were removed.

L13 — Native RDD approved exact T2 commit `3cac7db`; acknowledgement closed and consumed lineage `review-fabcd757f0416cd2`. The provider left only two informational follow-ups: R3-001 (force the out-of-band unique-key fallback end-to-end) and R3-002 (test cutoff-versus-insert timestamp across an elapsed second at storage precision). Neither is a correction or delivery permission. No T3 work or publishing occurred in T2.

L14 — User: “continuemos” in response to connecting preview, confirmation and the result to the admin panel. T3 only, starting from `3cac7db`; no archive, push, PR or deployment authorization.

L15 — T3 RED initially exited 1 on a fixture comparison that depended on array key order; the corrected RED exited 2 (8 missing route/link failures, one existing public-host denial passed, 30 assertions). Focused GREEN and parent spot check each passed 9 tests (116 assertions), including genuine missing-CSRF denial and no write. Full PHP suite passed 275 tests (1,544 assertions). The source files match the isolated tested bytes.

L16 — Committed T3 as `841e7f5` on base `3cac7db` (389 diff lines with the tracker); this is its own review boundary, not a delivery decision. Global Chromium was unavailable; a pinned headless Chromium installed in scratch could not start until its missing libraries were extracted from Ubuntu archives in scratch. The preliminary checksum checker expected SHA-256, while the published archive manifest provided SHA-512; verified the actual SHA-512 and sizes before using the libraries, without system writes. Real Chromium smoke on an exact commit archive passed at a 390 px viewport against a loopback-only app and synthetic PostgreSQL: admin sign-in, closed raffle link, 1 eligible/1 excluded preview, real 419 without CSRF, valid 303 with immutable evidence, replay, public 404, and zero eligible without a confirm action. DB readback showed one result and none for the empty raffle. The browser Compose project was removed. RDD assessed the exact T3 range high (item 2).

L17 — Independent verification passed on exact `841e7f5` (9 tests, 116 assertions, `git diff --check` exit 0). All six archived application/test blobs matched. S1 result, S4 preview/empty and S5 configured-host/guard/CSRF/closure passed. Focused verification did not separately drive public-host POST or moderation endpoints; it inspected both route boundaries and confirmed no change to moderation or public routing. The pre-existing hostless fallback retains the admin guard but is not a host-separation mode. The isolated verifier database and network were removed.

L18 — Native RDD approved exact T3 commit `841e7f5`; acknowledgement closed and consumed lineage `review-230170c4360e9a49`. Non-blocking follow-ups only: R2-001 (display the full stored pool in a two-member result/replay test), R3-001 (assert public-host POST gives 404 and no new row), and R4-001 (use the primary for the GET closed-state guard if read replicas are introduced). T1–T3 were verified locally. Archive, publication and deployment were still outside authorization at that point.

L19 — Final acceptance on exact `841e7f5`: 12 draw and five retained closure scenarios traced; strict active OpenSpec validation and 57 integrated PostgreSQL tests (386 assertions) passed. Two HTTP probes in a disposable archive also passed (26 assertions): rejected coupled closure was unchanged on a second database connection; moderation after the preview was included at confirmation, and both saved eligible IDs were displayed. Probes and test database were removed, with no source/delivery changes or RDD replay.

L20 — User selected “Archivar solo en la rama local (recomendado)”. All 13 OpenSpec checklist entries were complete. The validated sync created `openspec/specs/draw-control/spec.md` and changed only the matching closure requirement in `openspec/specs/raffle-lifecycle/spec.md`, retaining its five scenarios and surrounding bytes. All 16 canonical specs passed standard validation; the new canonical spec passed strict validation in the matching preview. All five active artifacts moved intact to `openspec/changes/archive/2026-12-17-admin-raffle-winner-draw/`. `841e7f5` was not rewritten; no archive commit, push, PR, merge, or deployment was made at that point.

L21 — The user chose a feature-branch PR chain (`chain_strategy=feature-branch-chain`): T1 persistence, T2 execution and concurrency, T3 admin UI, then the OpenSpec closeout and verification record. Keep the config repair separate and the reviewed T1–T3 commits unchanged. Only the local closeout commit is authorized; remote delivery is a separate decision.
