# Tasks: Authenticated Raffle Participation

Approved issue: [#143](https://github.com/ferbal2000/testing-raffles/issues/143). Scope and acceptance are defined by the deltas under `specs/` in this change. Original implementation plan; archive was separately authorized after independent verification. This change does not authorize commit, push, PR, merge, preview activation, or remote operations; the parent owns local commit and delivery.

## Review Workload Forecast

| Field | Value |
|---|---|
| Estimated changed lines | ~600–900 authored lines including tests, docs, and OpenSpec artifacts |
| 400-line budget risk | Advisory only; cohesive behavior preserved |
| Delivery strategy | ask-on-risk (only after separate publication authorization) |
| Chained PRs recommended | No chain chosen; local isolated implementation only |

## Phase 1: OpenSpec Artifacts

- [x] 1.1 Write proposal, design, tasks, and affected spec deltas for `public-raffle-participation-entry`, `public-raffle-detail`, and `public-account-foundation` before source edits.
- [x] 1.2 Preserve stable and archived specs; do not archive until parent verification.

## Phase 2: Isolated Runtime and RED Coverage

- [x] 2.1 Prepare disposable PostgreSQL/network and `/tmp/raffles-authparticipation-143-run-tests` with read-only vendor mount and no development service access; parent later corrected the initial broad helper to a positive path list excluding environment files after readback found it had copied the tracked environment-example template (no template contents inspected in review).
- [x] 2.2 Add one behavior-level RED test per requested rule in `tests/Feature/Raffles/PublicRaffleParticipationEntryTest.php` and `tests/Feature/Raffles/PublicRaffleDetailTest.php`; update existing deliberate guest-entry assumptions without weakening other assertions.
- [x] 2.3 Run focused subset through isolated wrapper and capture observed RED exits/stdout/stderr/logs before runtime source edits.

## Phase 3: Implementation

- [x] 3.1 GREEN: add ordering-preserving guest auth gate, intended detail redirect, JSON `401`, and account-derived identity in `RaffleController`.
- [x] 3.2 GREEN: update detail Blade panel to guest login/register links vs authenticated escaped read-only account identity with CSRF one-click POST; no editable identity fields.
- [x] 3.3 GREEN: update Spanish participation copy/messages in `lang/es/public-raffles.php`.
- [x] 3.4 PRESERVE: keep hidden/non-numeric/not-open/closed/stale resolution before auth, duplicate behavior, count/date/prize/catalog/admin boundaries; update existing tests whose guest assumption intentionally changed.
- [x] 3.5 REFACTOR: improve clarity only while focused tests stay green.

## Phase 4: Documentation and Verification

- [x] 4.1 Update `README.md` with authenticated participation, historical guest duplicate preservation, and deferred scope.
- [x] 4.2 Run focused verification command (PublicRaffleParticipationEntryTest, PublicRaffleDetailTest, PublicAccountFoundationTest).
- [x] 4.3 Run full suite once at closure.
- [x] 4.4 Run PHP syntax checks and `vendor/bin/pint --test` on changed PHP files through own app runtime.
- [x] 4.5 Run `openspec validate authenticated-raffle-participation --strict` and `git diff --check`.
- [x] 4.6 Run one base-vs-candidate differential script for unrequested shared behavior (catalog, detail outside changed panel, hidden/non-numeric/not-open/closed/stale rejection, date/count/prize, auth/admin boundaries); retain log/probe.
- [x] 4.7 Leave change active with evidence for parent verification/archive during implementation; archive and commit remained parent-owned.

## Verification Evidence

See [`verification.md`](verification.md).

## Parent-Owned Closure Gates

- [x] 5.1 Independent verification passed S1-S5 without blockers/advisories; exact evidence recorded in verification.md.
- [x] 5.2 Archive verified change and merge the three deltas into stable specs (`2026-12-23-authenticated-raffle-participation`). Parent obtained explicit approval to reorganize the inherited long detail requirement without changing meaning; all three stable strict validations and whitespace now pass.
- [x] 5.3 Parent committed verified implementation/specs as `bd067ab`, removed only own disposable database/network with identity/absence checks, and confirmed the original preview/main state preserved. Remote delivery remains out of scope and needs separate authorization.

## Explicitly Out of Scope (Separate Approval Required)

- Worker commit/stage; code push, PR, merge, preview activation, further remote/GitHub mutation, schema/dependency changes, credentials, or development data/services. Parent local ODD work-unit commits are separate from remote delivery.
