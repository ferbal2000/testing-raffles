# Proposal: Shared Responsive Page Width

## Why

The shared layout caps both sites at a fixed width, leaving usable space on wide screens and crowding admin tables. [Approved issue #100](https://github.com/ferbal2000/testing-raffles/issues/100) calls for using the available width while keeping forms comfortable to use and preventing wide tables from widening the page.

## What Changes

- Remove the shared layout's global max-width cap for the public catalog and raffle detail, authenticated admin pages, and admin sign-in.
- Leave 20 CSS pixels on each side of the shared layout on narrow viewports and 40 CSS pixels on each side on desktop.
- Let the admin raffle and registration tables use the available width. On narrow screens, wide tables scroll horizontally within their own containers instead of widening the page.
- Keep admin sign-in, raffle create/edit, and public registration forms at a comfortable width within the wider pages without changing how the forms behave.

This is a layout-only change. Navigation (including the public-page link), content, routes, permissions, visibility, and raffle and registration behavior are out of scope.

## Capabilities

### New Capabilities

- `responsive-page-layout`: Owns responsive width and gutters for the shared public/admin shell, horizontal overflow containment for wide tables, and readable form widths within that shell.

### Modified Capabilities

None. `platform-foundation` covers runtime, host separation, translations, and identity boundaries, not the responsive page shell. The catalog, detail, admin list and registration list, sign-in, and form capabilities retain their existing content and behavior requirements.

## Impact

- Affects the shared Blade layout (`resources/views/components/layouts/app.blade.php`) and the presentation of the in-scope views. No changes to routes, APIs, data, or dependencies.
- Acceptance for issue #100: verify representative narrow and wide viewports on both the public and admin sites. Check the uncapped shell and exact gutters, that the forms remain comfortably sized, and that both admin tables can use the wider space while overflowing only inside their own containers on narrow screens.
