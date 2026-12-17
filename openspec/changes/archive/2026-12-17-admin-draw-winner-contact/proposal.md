# Proposal: Show the Winner’s Contact Details in the Private Draw Result

## Why

An administrator can reopen a saved draw, but the result shows only a registration ID and the registration list does not display those IDs. [Approved issue #92](https://github.com/ferbal2000/testing-raffles/issues/92) lets the organizer identify and contact the winner outside the app without a separate lookup.

## What Changes

- On the saved admin draw result, show the recorded winner’s name and email from their existing registration, even if its status changes after the draw.
- Keep the original winner ID and audit evidence unchanged. Do not copy name or email into the draw record.
- Do not show contact details for any other entrant, in the draw preview, on the public surface, or to callers without administrator access.

Out of scope: public results, notifications or email sending, exports, registration-list changes, winner replacement or redraws, and deployment changes.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `draw-control`: The saved result shows the recorded winner’s contact details to authorized administrators while preserving the private access boundary and reference-only draw record.

## Impact

- Admin draw result: adds name and email to the existing result view; no new public route or workflow.
- Draw persistence: no change to winner selection, audit evidence, or schema.
- HTTP feature coverage: verify winner-only contact display on a saved result, continued display after a registration status change, and no disclosure outside the authorized result.
