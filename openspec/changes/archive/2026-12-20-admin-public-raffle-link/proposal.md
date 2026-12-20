## Why

Admins need to open the visitor-facing page from a published raffle row. Approved issue: https://github.com/ferbal2000/testing-raffles/issues/102.

## What Changes

- Add “Ver página pública” to published raffle rows regardless of registration state.
- Link to that raffle’s existing public detail using the configured public origin, including its port.
- Leave draft and closed rows, visibility rules, and registration behavior unchanged.

## Capabilities

### Modified Capabilities

- `admin-raffle-list`: add a public detail entry point for published raffles.

## Impact

Admin raffle index view, Spanish action string, and feature tests. No route or data changes.
