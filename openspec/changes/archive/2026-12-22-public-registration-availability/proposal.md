# Public registration availability copy

## Why

Visitors cannot distinguish a raffle whose registrations have not opened yet from one whose registrations are already closed because the public catalog and detail only render open/closed wording. Approved issue: https://github.com/ferbal2000/testing-raffles/issues/134.

## What Changes

- Distinguish three public participation-availability states with exact Spanish copy: not open yet, open, and closed.
- Derive the state only from the existing `Raffle::canAcceptParticipants()` and `Raffle::canOpenParticipation()` model methods; true participation eligibility maps to open, otherwise openable participation maps to not open, otherwise closed.
- Show the informational date note `Las fechas informadas no abren ni cierran las inscripciones automáticamente.` near date metadata on the public detail page, including when no dates are informed.
- Document current behavior and deferred follow-ups in README without implementing them.
- Keep every existing participation form gate, visibility rule, POST behavior, session feedback, and stored-data rule unchanged.

## Capabilities

### Modified Capabilities

- `public-raffle-detail`: three-state availability copy, reuse of the availability message in the unavailable panel, and informational date note.
- `public-raffle-catalog`: three-state availability copy scoped to each catalog card.

## Impact

Controller copy selection, Blade copy rendering, Spanish translation file, feature/translation tests, README, and OpenSpec artifacts. No schema, model, route, auth, JavaScript, CSS class, or dependency changes. Local implementation only; no commit, push, PR, merge, deployment, archive, or live activation authorized.
