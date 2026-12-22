# Tasks: Public registration availability copy

Approved issue: [#134](https://github.com/ferbal2000/testing-raffles/issues/134). Scope and acceptance are defined by the deltas under `specs/public-raffle-detail/spec.md` and `specs/public-raffle-catalog/spec.md`. This plan is not authorization to commit, push, open a PR, archive, or deploy; the parent owns those actions.

## T1 — Artifacts

- [x] 1.1 Write proposal, design, tasks, and spec deltas with issue #134 and explicit scope before source changes.
- [x] 1.2 Read required repository workflow/config instructions and confirm clean feature branch `feat/public-registration-availability`.

## T2 — Test-First Coverage

- [x] 2.1 **RED — catalog states.** Add one parameterized catalog rule asserting card-scoped exact copy for open, not-open, and closed states.
- [x] 2.2 **RED — detail states and date note.** Add detail coverage for exact three-state copy, unavailable panel reuse, form positive/negative assertions, informational note with future, past, and absent dates, and unchanged visibility/POST behavior.
- [x] 2.3 **RED — translation injection.** Update translation-key coverage for not-open availability and the informational date note.
- [x] 2.4 Capture focused RED failures before source implementation.

## T3 — Implementation

- [x] 3.1 **GREEN — controller mapping.** Update private `availabilityMessageFor` to choose the three translation keys according to `canAcceptParticipants()` and `canOpenParticipation()`; do not alter URL endpoints, visibility, POST, session, or stored-data logic.
- [x] 3.2 **GREEN — translations and views.** Add exact Spanish availability/note copy, render the note near date metadata including absent dates, reuse `$availabilityMessage` in the unavailable panel, and remove obsolete `participation.closed` only if unused.
- [x] 3.3 **PRESERVE — unchanged behavior.** Confirm existing form gate, 404 visibility, open POST success, duplicate handling, and closed rejection tests remain intact with only intentional copy assertion updates.

## T4 — Documentation

- [x] 4.1 Update README with current public availability behavior and a clearly labeled **Planned, not implemented** follow-up list covering conditions/email use/next steps; confirmation/ambiguous statuses without exposing status by submitted email; public count semantics; admin publish-vs-open clarity; and next analysis priority on user panel/login/signup/participation/communications. Preserve existing gallery/prize/relationship docs.

## T5 — Verification Handoff (parent-owned closure)

- [x] 5.1 Run the four focused test files GREEN, then the full PHP suite once sequentially, and record exact exit codes, counts, warnings, and logs under `/tmp`.
- [x] 5.2 Run `openspec validate public-registration-availability --strict` and whitespace checks; record evidence in this active change without archiving it.
- [x] 5.3 Report changed files, spec coverage, failed/pending checks, and remaining risks to the parent. Do not commit, push, PR, merge, deploy, or archive.

## Verification Evidence

See [`verification.md`](verification.md).
