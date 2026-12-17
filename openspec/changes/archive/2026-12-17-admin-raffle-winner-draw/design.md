# Design: Persist One Final Draw per Raffle

## Decision

Store the draw as a separate, write-once result for the raffle. A successful draw leaves the raffle `closed`; no lifecycle status is added. Serialize draw requests with the same PostgreSQL raffle-row lock already used by overall closure and public registration. Freeze eligibility in one database statement instead of changing how administrators moderate registrations.

This design implements the scope of [approved issue #84](https://github.com/ferbal2000/testing-raffles/issues/84) and the `draw-control` delta in this change.

## Persistence and audit evidence

Use a `raffle_draws` record keyed by `raffle_id`. Its primary key enforces at most one result per raffle, even if an unexpected writer fails to take the raffle lock. The record also stores:

| Field | Meaning |
| --- | --- |
| `winner_registration_id` | ID of the selected registration. |
| `drawn_by_admin_id` | ID of the administrator who committed the original result. |
| `drawn_at` | Timestamp of the statement that captured the eligible set. |
| `eligible_registration_ids` | A PostgreSQL `jsonb` array of registration IDs, ordered by ID in the eligibility query. |

Use non-null fields and foreign keys to the raffle and administrator. Use a composite foreign key from `(raffle_id, winner_registration_id)` to the same columns by meaning in `raffle_registrations` (`raffle_id`, `id`), backed by a unique constraint on the referenced pair. Add a database check that the snapshot is a non-empty JSON array containing the winner. The single eligibility query supplies distinct, raffle-scoped IDs directly from registration rows; neither requests nor subsequent queries may supply or alter the saved list.

A JSON snapshot keeps the evidence in the same insert as the winner and avoids a second table for individual candidates. It does not offer a per-candidate foreign key: those IDs are historical evidence, not live references that can be cascaded away. Use restrictive deletion behavior for the raffle, winner, and executing administrator rather than cascading the result or nulling evidence. There are no relevant hard-delete routes today; this slice adds none. A future deletion or anonymization policy needs its own design. Do not copy names, emails, or other participant details into the result record.

## Execution and ordering

Run the following sequence in a short, top-level PostgreSQL `READ COMMITTED` transaction on the primary connection. Pin that isolation for this operation before its first data statement rather than relying on a server override or changing the global default.

1. Lock and reload the raffle by ID with `SELECT ... FOR UPDATE`. This shares the ordering boundary used by closure and public registration: an intake that wins the lock commits before close, and an intake after close rechecks and is rejected.
2. In a **separate statement after acquiring the lock**, read the existing draw. If found, return it unchanged and do not invoke the selector. Under `READ COMMITTED`, a waiter sees the first request's committed result in this later statement. Do not combine the result lookup with the lock query.
3. Recheck that the freshly locked raffle is `closed`. In a single plain `SELECT`, read the `active` registration IDs for that raffle in ID order and capture the statement timestamp. This statement's committed view is the eligibility cut-off. Do not reconstruct the set using counts plus a separate query, pagination, or a locking read of the registrations.
4. If the set is empty, return the no-eligible outcome without an insert. If it contains one ID, select it directly. Otherwise pick an inclusive index from `0` to `count - 1` using PHP `random_int` and select that ID from the frozen array.
5. Insert the result and full snapshot together. Return a winner only after commit. If persistence fails, roll back the whole operation. Never resolve uniqueness with an upsert or replacement. If the specific one-result constraint catches an unexpected competing insert, read the committed winner on the primary connection after rollback; do not draw again or swallow unrelated database errors.

The preview is not a reservation. A moderation change committed before the eligibility statement can change the set; a change committed after it cannot, even if the draw has not committed yet. Moderation keeps its existing registration-row lock and need not take a raffle lock. The winner foreign key can briefly wait for a registration lock during the insert, but that wait does not change the snapshot. Any future path that needs both locks must acquire the raffle lock first.

Reference: [PostgreSQL transaction isolation: Read Committed](https://www.postgresql.org/docs/current/transaction-iso.html#XACT-READ-COMMITTED).

## Admin boundary

Use the existing admin host and `auth:admin` middleware for both GET and POST. A GET on the draw page for a closed raffle displays either current eligible/excluded counts or the existing result. A CSRF-protected POST is the explicit confirmation; it submits no winner, participant list, counts, or actor identity. A successful POST, including a repeat, directs the administrator to the same saved result. Add no public route or notification.

## Verification Plan

- Exercise the public HTTP behavior through the admin routes: authenticated preview, denied access without the admin guard, closed raffle versus closed registration, no eligible entries, one eligible entry, and mixed statuses.
- Use a deterministic selector in tests for the multi-entry path; check membership, not randomness by statistical sampling. Exercise zero, one, and repeat paths without calling the selector.
- Run concurrency tests on PostgreSQL using independent connections, committed fixtures, and explicit synchronization. Prove the second confirmer waits and returns the first result after commit. Commit moderation on either side of the eligibility read, including before draw commit but after the read, and verify the saved set does not drift.
- Verify rollback on failed persistence, one-result database enforcement, and preservation of the original evidence after later moderation or a retry.

## Trade-offs

The snapshot stores and reads a number of IDs proportional to the eligible pool. Read only IDs, not registration models or personal data. This avoids candidate-row writes and extra locks for the first release; if measured pool sizes make the snapshot too large or require querying individual candidates, revisit normalized draw entries separately. Using a separate result also avoids changing existing raffle-state comparisons and reporting.
