# Provisional admin navigation

## Why

Administrators need persistent links between existing sections before the dedicated UX/UI stage. Approved issue: https://github.com/ferbal2000/testing-raffles/issues/132.

## What Changes

Add temporary fixed upper-right navigation to authenticated admin HTML pages with Dashboard, Sorteos and Productos. Preserve existing page actions and isolate the component from public and login views. No independent prize list exists, so omit Premios.

## Capabilities

### New Capabilities
- `admin-section-navigation`: temporary accessible navigation between existing admin sections.

### Modified Capabilities
None; existing destinations and business rules remain unchanged.

## Impact

Admin-only Blade wrapper, navigation partial, Spanish copy, HTTP tests and README. No routes, authorization, data model, dependencies or JavaScript changes. Local implementation only; no push or PR authorized.
