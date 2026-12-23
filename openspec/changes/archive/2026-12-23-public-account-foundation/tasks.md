# Tasks: Public Account Foundation

Approved issue: [#138](https://github.com/ferbal2000/testing-raffles/issues/138). Scope and acceptance are defined by `specs/public-account-foundation/spec.md`. Original implementation plan; archive was separately authorized after independent verification. This change does not authorize commit, push, PR, preview activation, or GitHub mutation; the parent owns local commit and delivery.

## Review Workload Forecast

| Field | Value |
|---|---|
| Estimated changed lines | ~1,550 authored lines including tests, docs, and OpenSpec artifacts |
| 400-line budget risk | High |
| Chained PRs recommended | Not decided; no one-PR or chain strategy chosen for this slice |
| Delivery strategy | ask-on-risk (applies only after user requests code publication) |
| Chain strategy | Not chosen; publication not authorized |

## Phase 1: OpenSpec Artifacts

- [x] 1.1 Write proposal, design, tasks, and new-capability spec for issue #138 before source changes.
- [x] 1.2 Preserve stable specifications; do not archive until parent verification.

## Phase 2: RED Coverage

- [x] 2.1 Create `tests/Feature/Auth/PublicAccountFoundationTest.php` covering S1-S4 public HTTP rules, normalization, validation, session lifecycle, redirects, fallback, isolation, escaping, unanswered verification/mail, and guest participation preservation.
- [x] 2.2 Run focused RED through `/tmp/raffles-accounts-138-run-tests` and preserve exit/log under `/tmp/raffles-accounts-138-red.log` before implementation.

## Phase 3: Implementation

- [x] 3.1 GREEN: add public signup/session controllers and minimal account controller using explicit `web` guard and existing `User` model.
- [x] 3.2 GREEN: register public account routes in configured-host and fallback branches; add explicit public redirects in bootstrap preserving admin/JSON behavior.
- [x] 3.3 GREEN: add Spanish `public-auth` translations and minimal Blade views with escaped identity and no password/remember old input.
- [x] 3.4 PRESERVE: run focused PublicAccountFoundationTest, focused auth/routing/participation regression, and one full suite; record hits/logs.

## Phase 4: Documentation and Checks

- [x] 4.1 Update README with public account behavior, immediate usability, preserved guest participation, and clearly labeled deferred verification/participation/credits-tickets work.
- [x] 4.2 Run `openspec validate public-account-foundation --strict`, `git diff --check`, and relevant PHP syntax/Pint check without dependency writes.
- [x] 4.3 Run temporary base-vs-candidate differential script outside the repo for admin guest HTML, admin JSON, valid/invalid admin login/logout, and public catalog behavior; preserve log and pin/fix any unintended change.
- [x] 4.4 Write truthful `verification.md` with exact RED/GREEN/regression/full/differential outcomes, files, risks, and remaining work; leave archive/commit/delivery pending for parent.

## Parent-Owned Closure Gates

- [x] 5.1 Independent verification passed S1-S5 without blockers/advisories; exact evidence recorded in verification.md.
- [x] 5.2 Archive verified change, update stable `public-account-foundation` spec, and revalidate/whitespace check (archive command succeeded; archived as `2026-12-23-public-account-foundation`).
- [x] 5.3 Parent performed local work-unit commit `c8bf255`; remote delivery remains out of scope and needs separate authorization.

## Explicitly Out of Scope (Separate Approval Required)

- Remote delivery/publication (push, PR, merge, preview activation, GitHub mutation) is not a pending automatic task for this closure; it requires separate explicit authorization after parent local commit.
