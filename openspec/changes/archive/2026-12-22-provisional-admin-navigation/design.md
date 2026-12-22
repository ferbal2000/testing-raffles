# Design

## Context

The shared app shell renders public pages, admin login and authenticated admin screens. Existing dashboard buttons must remain intact. Issue #132 is approved.

## Decisions

- Introduce a dedicated admin wrapper around the unchanged app shell. Switch only the nine authenticated admin templates to it; leave public/login templates byte-identical.
- Render a semantic labelled navigation landmark with three named-route links. Match admin.home exactly, admin.raffles.* and admin.products.* for section state; expose one aria-current="page".
- Use existing Tailwind slate styling with visible keyboard focus, bounded fixed positioning at the top right, wrapping links and content clearance. No JavaScript or final design system is needed for this temporary control.
- Omit Premios rather than add a dead link, new listing or disabled destination. Product/prize/raffle relationship analysis stays separate.

## Verification

Observe a failing HTTP navigation test before implementation. Check all nine admin screens, three link destinations, active state, and public/login exclusion, plus existing dashboard links. Run the full PHP suite against an isolated test database, asset build and narrow/desktop browser checks when available. Never modify the running preview or its database.

## Risks

A fixed control can overlap narrow-screen content; reserve clearance in the admin wrapper and inspect at narrow width. Do not modify the shared app shell or auth logic. Appearance is deliberately provisional.
