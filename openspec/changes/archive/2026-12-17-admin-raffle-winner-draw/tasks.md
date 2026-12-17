# Tasks: Deliver One Final Draw per Raffle

Issue: [#84 — Draw one winner from a closed raffle](https://github.com/ferbal2000/testing-raffles/issues/84). Scope and acceptance are defined by the two specification deltas. This is an implementation plan, not authorization to apply or deliver it.

## Review Workload Forecast

| Work unit | Dependencies | Estimated authored code and test lines | Main risk |
| --- | --- | --- | --- |
| T1. Persist an immutable result | None | 110–180 | Durable result and database constraints |
| T2. Execute the draw atomically | T1 | 260–390 | Concurrency and irreversible winner selection |
| T3. Expose the draw to administrators | T2 | 150–240 | Private result and evidence access |

The code and test forecast is 520–810 lines before counting OpenSpec and planning files. Keep each unit with its tests and relevant documentation. Use the three units as candidate review boundaries; check actual line counts before choosing PR scope. No PR strategy or size exception is selected here.

## T1. Persist one immutable draw result

- [x] **T1.1 — Pin the database contract first.** Against isolated PostgreSQL, prove one result per raffle and rejection of a winner from another raffle, a missing winner in the snapshot, and an empty snapshot. Verify that rejected inserts do not leave or replace a draw record.
- [x] **T1.2 — Add the verified persistence boundary.** Add the `raffle_draws` record and the supporting scoped winner reference. Persist winner, executing admin, capture time, and eligible IDs together. Preserve references rather than cascading or nulling the evidence. Keep the raffle lifecycle and registration rows unchanged.
- [x] **T1.3 — Verify migration compatibility.** Apply the additive migration to an isolated schema with existing raffles and registrations; prove existing rows and moderation still work unchanged. Exercise the migration's reverse path only on disposable state. Do not use a destructive live rollback as a recovery plan for a recorded draw.

**Exit:** PostgreSQL enforces the persistence invariants before any selector or admin endpoint is introduced.

## T2. Select and commit a winner exactly once

- [x] **T2.1 — Pin fresh state and eligibility.** Test a draft or published raffle (including published with registration closed), zero and one eligible registration, and the 5-active/2-flagged/1-cancelled example. Cover a registration restored before extraction and exclude active registrations from a different raffle. Use a deterministic selector for membership assertions, not a statistical test.
- [x] **T2.2 — Pin retries, concurrent confirmation, and failure.** Test a repeated request returning the original evidence without invoking the selector again. Use two independent PostgreSQL connections, committed fixtures, and explicit bounded synchronization to prove the second confirmer waits and returns the first result. Exercise moderation committed before the eligibility read and after the read but before draw commit. Verify that an injected persistence failure returns no success and leaves no partial evidence.
- [x] **T2.3 — Implement and verify the ordered operation.** Use a top-level `READ COMMITTED` transaction on the primary connection: lock and reload the raffle, look up the draw in a new statement, validate closure, read eligible IDs in one statement, select uniformly, and insert once. Return only the committed result. Do not use an upsert, recalculate an existing pool, or change registration moderation. Preserve the tests from T2.1–T2.2 in the same unit.

**Exit:** The transaction and retry contract is green on PostgreSQL, including actual overlap between connections rather than two sequential requests labeled concurrent.

## T3. Add the admin-only HTTP workflow

- [x] **T3.1 — Pin the public interfaces.** Test that the authenticated admin can preview eligible/excluded counts without creating a result, `POST` confirmation opens the saved result, and a repeat shows the same winner. Prove an unauthenticated caller or public identity cannot execute the draw or read the winner or evidence, and that a `published` raffle cannot draw even when registrations are closed.
- [x] **T3.2 — Wire preview, confirmation, and result.** Add the admin entry point using the existing host, `auth:admin` guard, CSRF-protected form, and translated copy. Derive the actor and eligibility on the server. Do not add public routes, change public raffle availability, or publish a result automatically.
- [x] **T3.3 — Verify the end-to-end workflow.** Verify preview, confirmation, empty outcome and repeated confirmation through the admin surface. Run the full `bin/test` suite and a browser smoke of the authenticated flow. Confirm that existing closing, registration moderation, and public access behavior remains unchanged.

**Exit:** An administrator can discover and finish a draw from the panel; public and unauthenticated callers cannot access it.

## Verification and Closure

- [x] Observe RED before production behavior in each work unit, then run focused checks and applicable suite checks. Use the Dockerized `bin/test` wrapper and the dedicated test database; use a local host-port override only if needed by the environment.
- [x] Ensure the two-session tests operate on committed fixtures, identify the intended blocking point, have bounded waits, and clean up in isolation. Do not use sleeps as proof that requests overlapped.
- [x] For implementation, keep persistence, concurrency, and access changes in their own reviewable work units. Apply the project's required verification and RDD assessment to the actual candidates, without treating this plan as approval to commit, publish, or merge.
- [x] Check all 12 draw acceptance scenarios and retain all five closure regression scenarios before archival or delivery is considered.
