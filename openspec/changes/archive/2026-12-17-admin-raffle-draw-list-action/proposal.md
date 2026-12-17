# Proposal: Distinguish Draw Preparation from Saved Results in the Admin List

## Why

Every closed raffle currently shows the same draw link. [Approved issue #96](https://github.com/ferbal2000/testing-raffles/issues/96) lets organizers tell at a glance which raffles still need a draw and which have a saved result they can reopen.

## What Changes

- On the private admin raffle list, show **Preparar sorteo** for a closed raffle without a saved draw and **Ver resultado del sorteo** for a closed raffle with a saved draw.
- Keep the existing authenticated GET destination for both labels. Draft and published rows still have no draw action.
- Use only whether a draw exists; do not load winner contact or audit data onto the list or issue a query per row.

Out of scope: changes to permissions, the draw page, confirmation, eligibility, stored results, audit evidence, public results, notifications, or deployment.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `admin-raffle-list`: The existing draw action on closed rows distinguishes preparation from a saved result without changing its destination or visibility.

## Impact

- Admin raffle index: changes the Spanish row-action label based on whether a draw has been saved. No new route, permission, or database schema change.
- HTTP feature coverage: verify both closed states, the shared link destination, and the absence of the action on draft and published rows.
- README: update the browser walkthrough to use the two labels.
