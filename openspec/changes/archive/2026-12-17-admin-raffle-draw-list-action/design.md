# Design: Contextual Draw Actions in the Admin Raffle List

## Context

The admin list already limits the draw link to closed rows. Its destination already resolves the current raffle to either the preparation page or the saved result; the list does not yet know which one exists.

## Goals / Non-Goals

**Goal:** Distinguish the two states on the closed row, using only persisted draw existence.

**Non-goals:** Change routes, permissions, the draw page, eligibility, winner selection, storage, audit evidence, or the public surface.

## Decisions

- Add a `Raffle` relation for its one saved draw, using the existing `raffle_id` key, and project its existence with `withExists` in the admin index query. This needs no migration or extra query per row and does not load draw records or winner data. Keep the existing registration count and ordering.
- Keep the current closed-state check and route in the Blade view. Select one of two new Spanish translation keys from the existence flag; keep the existing draw-page title key unchanged.
- Verify the action label and existing target together in each closed row via the admin HTTP response. Preserve coverage for draft and published rows, normal closure, and the list's registration count. Update the README's draw step to name both actions.

## Risks / Trade-offs

The label reflects the list's read snapshot. If a draw is saved after the list renders, following the unchanged link still shows the current outcome; the index does not need refresh logic or a new write path.
