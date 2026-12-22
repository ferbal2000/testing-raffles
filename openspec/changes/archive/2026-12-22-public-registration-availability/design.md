# Design: Public registration availability copy

Approved issue: [#134](https://github.com/ferbal2000/testing-raffles/issues/134). This design implements the `public-raffle-detail` and `public-raffle-catalog` deltas in this change.

## Context and Decisions

- The public controller already computes one availability message for catalog cards and the detail summary through private `availabilityMessageFor(Raffle $raffle)`. Extend that single method's `match`/conditional choice instead of adding state helpers or view properties.
- Mapping is fixed by the existing model predicates:
  - `canAcceptParticipants()` true → `public-raffles.availability.open` (`Las inscripciones están abiertas`).
  - Otherwise `canOpenParticipation()` true → `public-raffles.availability.not_open` (`Las inscripciones todavía no abrieron`).
  - Otherwise → `public-raffles.availability.closed` (`Las inscripciones están cerradas`).
- The detail unavailable panel currently shows separate `participation.closed` copy. Reuse the existing `$availabilityMessage` there so not-open and closed states are accurate without another helper. Remove `participation.closed` only after confirming no remaining consumers.
- Add a Spanish translation key for the informational note `Las fechas informadas no abren ni cierran las inscripciones automáticamente.` and render it near the date metadata block on the detail page regardless of whether dates are present. No JS or new CSS classes are needed.
- Dates remain metadata only; no wall-clock comparison or automatic availability transition is introduced.

## Preserved Boundaries

- The participation form remains gated by `Raffle::canAcceptParticipants()`.
- Public visibility, numeric routing, host separation, 404 behavior, POST eligibility checks, duplicate registration handling, session flash keys, redirects, and stored data remain unchanged.
- No schema, model, route, auth, dependency, or JavaScript changes.
- README documents current copy/behavior and future analysis items explicitly as planned and not implemented, including the requested next user-panel/login/signup/participation/communications priority.

## Testing Strategy

- RED: one parameterized catalog rule asserting exact card-scoped copy for all three states, and one detail/date rule covering the exact strings, positive/negative form assertions, and date independence for future, past, and absent dates without wall-clock dependence. Update translation-injection coverage for the not-open state and informational note.
- GREEN: implement the minimal controller, translation, and Blade changes, then rerun focused and full PHP suites through the authorized isolated runner.
- PRESERVE: keep existing visibility, participation POST/session, duplicate, closed rejection, and ordering tests passing, updating only assertions whose expected copy intentionally changed.

## Risks

- Copy-only shared controller method is used by both catalog and detail; both surfaces are covered directly.
- Missing `.env` in the isolated worktree may emit bootstrap warnings; record them honestly without suppressing checks.

## Verification Environment

Run through the parent-provided `/tmp/raffles-public-availability.fk86bcNB-run-tests` wrapper against its disposable PostgreSQL service and private vendor directory. Do not access existing databases or services, read `.env*` files, or create/remove containers or networks. Leave the change active with verification evidence; archive remains parent-owned.
