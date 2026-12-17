# Design: Shared Responsive Page Width

## Context

See [proposal.md](proposal.md) for the motivation and the [capability spec](specs/responsive-page-layout/spec.md) for the behavior contract. `resources/views/components/layouts/app.blade.php` currently puts its slot in a flex `main` capped by `max-w-4xl`, with `px-6`. Some slot roots rely on intrinsic sizing; others impose another cap. The raffle list already has a scroll wrapper. Registrations have a capped panel and a clipping wrapper in the Blade fallback, and `resources/js/app.js` replaces the fallback with a Vue table when its snapshot validates.

## Goals / Non-Goals

- Make the shared shell the only owner of page gutters. Keep intrinsic sizing problems local to the view, table, or form that needs to handle them.
- Preserve the existing rendering paths, component hierarchy where practical, and visual treatment except where width or overflow requires a change. No route, data, interaction, or navigation work; the separate public-page link is not a prerequisite or deliverable.

## Decisions

1. **Use the existing Blade shell and mobile-first Tailwind utilities.** Tailwind v4 is imported by `resources/css/app.css`, which does not override the default breakpoints. Use `lg` (default `64rem`, normally 1024 CSS px) as the desktop threshold and `px-5 lg:px-10` for the 20/40 CSS px gutters with the current root settings. Remove the global width cap and size the shell to the available viewport, not `100vw` (which can include a scrollbar). Retain the existing vertical layout and alignment where possible. Per-view gutters or a second shell would duplicate the width contract; a Tailwind `container` would reintroduce caps.
2. **Let slot roots and table panels shrink and stretch.** Check the public catalog/detail and authenticated admin views, including home and draw, for intrinsic flex sizing and full-page nested caps that would negate the shell. Give page-width sections room to fill the shell and use `min-w-0` where flex sizing would otherwise propagate a table's min-content width. Remove the registrations panel cap and avoid retaining any draw cap on the whole page; bounded inner content remains possible. Keep card padding distinct from shell gutters. For raffle and registration tables, bound each wrapper to its panel, use local `overflow-x-auto`, and let the table fill the wrapper while allowing its columns to exceed it when necessary. Apply equivalent sizing to the Blade fallback and Vue registrations table without touching mount or snapshot behavior; leave summaries and pagination outside the table scroller. Global `overflow-x-hidden` or clipping columns would hide the problem rather than make the table usable.
3. **Constrain form internals, not page sections.** Retain the current readable width scales for sign-in (`max-w-md`) and create/edit (`max-w-2xl`) on an inner form group rather than a page-width cap. Use a local limit in the same `max-w-2xl` scale for the two-column public registration area, not for raffle details. Allow the groups and controls to shrink below their maxima. Preserve current form alignment, fields, responsive field layout, and feedback except for what is necessary to fit. Capping the entire page would defeat the shared shell; letting inputs grow with a wide monitor would defeat readability.

## Risks / Trade-offs

- **A wide column can still stretch a flex ancestor** → Check the shell, slot root, table panel, and scroll wrapper with populated tables. Measure document overflow separately from table overflow and check that the far columns can actually be reached.
- **The enhanced registrations table can pass or fail independently of Blade** → Confirm the Vue table has mounted before measuring the normal path; repeat with JavaScript disabled while retaining the built stylesheet. Check the default and no-JavaScript paths without changing their behavior.
- **The form may look bounded only because the entire page is still capped** → Verify the actual form group and controls independently of the shell and non-form content at narrow and wide widths. Keep the existing card styling rather than redesigning pages.

## Migration Plan

No data or configuration migration. Build and ship the frontend assets with the Blade changes so both registration renders receive the intended sizing. Roll back the presentation changes and corresponding assets together if needed.
