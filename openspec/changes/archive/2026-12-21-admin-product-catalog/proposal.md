# Proposal: Admin Product Catalog

Approved issue: [#120](https://github.com/ferbal2000/testing-raffles/issues/120).

## Intent

Add the prerequisite administrative product catalog from approved issue #120. Authenticated administrators can list, create, and edit non-monetary products with a name, optional plain-text description, optional uploaded image, and a required positive USD reference price. This change does not connect products to raffles, draws, winners, or any public catalog.

## Scope

### In Scope

- Admin-only product list, create, and edit flows on the existing admin host.
- An admin navigation entry point to the product catalog while preserving the existing raffle entry point.
- Product fields: required name, optional plain-text description, required positive USD reference price, and optional uploaded image added in a separate image work unit.
- Exact USD reference-price storage and display without binary floating point.
- Optional JPG, PNG, or WebP product image upload, replacement, private storage, and admin-only retrieval by product identity.
- Server-rendered Blade forms following existing admin layout, Tailwind utility, Spanish-copy, and accessibility conventions.
- Existing admin/public identity and routing boundaries remain unchanged.

### Out of Scope

- Product deletion or an image-removal action.
- Any public product catalog, product detail, or public image exposure.
- Associating products with raffles, changing raffles, draws, winners, registrations, or prize assignment.
- Bundles or product sets, multiple prizes per raffle, stock, fulfillment, shipping, payments, checkout, cash redemption, or currency conversion.
- A dedicated visual redesign, new design system, or JavaScript-only behavior.
- Changing admin authentication, public authentication, or broad admin navigation structure.

## Approved Scope Traceability

| Spec | Delivered boundary |
| --- | --- |
| S1 | Products are non-monetary goods; this change delivers only the administrative product catalog prerequisite. |
| S2 | Fields are name, optional description, optional image, and a reference price in USD. |
| S3 | Only list, create, and edit are delivered, for administrators; deletion and publication are deferred. |
| S4 | Image upload is optional; admins can create a product without an image and add or replace it later. |
| S5 | The reference price is required, strictly positive, has at most two decimals, and is stored exactly in USD. |
| S6 | Raffle associations, bundles, stock, fulfillment, payments, and currency conversion remain deferred. |
| S7 | The interface is usable, accessible, and server-rendered now, inheriting existing Blade conventions without a visual redesign. |

## Technical Defaults and Safeguards

These are implementation defaults and safeguards, not additional user product requirements:

- Name is required and limited to 100 characters. Duplicate names are allowed.
- Description is optional plain text limited to 5000 characters; blank input is stored as absent.
- The price input accepts an unsigned decimal string with a dot separator and at most two decimal places, is stored as a positive integer amount of USD cents, and is capped at 99999999.99 USD.
- Images accept JPG, PNG, or WebP content up to 2 MiB and up to 4096×4096 pixels.
- Images use private storage and an admin-authenticated response addressed by product identity, never a user-controlled path and never a public storage link.
- Replacing an image keeps the old image until the database change commits; storage failures do not partially save product changes; text-only edits preserve the existing image.
- Admin product routes are added to the shared admin route registration alongside existing raffle routes and require regression checks.

## Capabilities

### New Capabilities

- `admin-product-catalog`: Admin-authenticated product list, create, and edit behavior, exact USD reference-price handling, and optional private product image handling.

### Modified Capabilities

- None. Existing admin authentication, host boundaries, raffle lifecycle, draw, registration, and public catalog behavior remain unchanged.

## Approach

Add a `Product` model and additive persistence in two coherent work units. T2 delivers the catalog, exact USD reference price, admin navigation, routes, views, translations, and tests without image upload. T3 adds optional image metadata, a dedicated private filesystem disk, upload/replacement handling, an admin-only image response, views, translations, and tests. Register product routes through the existing admin host and `auth:admin` group in both route registration branches, and add a product link on the admin home without changing the raffle link. Each work unit keeps its tests and relevant documentation together; the parent owns local commit and delivery decisions.

## Affected Areas

| Area | Expected impact |
| --- | --- |
| Admin product catalog | New product domain model, migrations, controller, Blade views, Spanish copy, and admin routes. |
| Admin navigation | Add a product catalog entry point while preserving the existing raffle entry point. |
| Shared admin routing | Register product routes beside existing raffle routes without changing existing route behavior. |
| Private image handling (T3) | Additive image metadata, private disk configuration, authenticated image response, and safe upload/replacement handling. |
| Tests and documentation | Feature coverage for admin boundaries, fields, USD validation, images, shared-route regression, and this change's documentation. |
| Unchanged boundaries | Public site, admin/public identity, raffle lifecycle, draws, winners, and registrations. |

## Risks

| Risk | Likelihood | Mitigation |
| --- | --- | --- |
| Risk item 2 — security: new admin mutations and uploaded-file handling | Medium | Keep all routes on the admin host behind `auth:admin`, validate fields and file content server-side, use private storage and product-identity retrieval, avoid user-controlled paths and public links, and verify safe replacement/failure ordering. |
| Risk item 3 — shared admin route registration with existing raffle routes | Medium | Add product routes additively in both admin route branches, preserve existing raffle registration behavior, and require focused and differential old-admin-route regression checks. |
| Price precision or validation mismatch | Medium | Pin one unsigned decimal-string contract, parse and format with integer cents only, and test rejection of zero, negative, scientific, comma, extra-decimal, non-numeric, and over-limit input. |
| Scope creep into raffles, winners, or public access | Medium | Enforce explicit scope exclusions in the specification and tasks, and verify that no public or raffle routes/data change. |

## Rollback Plan

Remove the product routes, controller, views, translations, model, and additive migrations in reverse work-unit order (T3 image handling first, then T2 catalog). Existing admin and public routes, raffle data, draws, winners, registrations, and identity boundaries are untouched by this change.

## Dependencies

- Approved issue #120 and the approved product decisions recorded in `odd/tasks/admin-product-catalog.md`.
- Existing admin host, `auth:admin` guard, and host-separated route registration.
- Existing Blade/Tailwind and Spanish translation conventions, plus the README's feature-development and future UX/UI guidance.
- Dedicated PostgreSQL test database through the Dockerized `bin/test` wrapper for implementation verification.

## Success Criteria

- [ ] Authenticated administrators can list, create, and edit products on the admin host; unauthenticated and public callers cannot manage products.
- [ ] Name, optional plain-text description, and required positive exact USD reference price are validated, persisted, and displayed as specified.
- [ ] Duplicate names are allowed; zero, negative, scientific, comma, extra-decimal, non-numeric, and over-limit prices are rejected without persisting changes.
- [ ] Image upload is optional, supports add-later and replacement, enforces file/dimension limits, uses private storage, and is served only to admins by product identity.
- [ ] Safe replacement and failure handling preserve the old image until commit, never partially save, and preserve images on text-only edits.
- [ ] Existing admin/public boundaries and shared admin raffle routes remain unchanged and are regression-checked.
- [ ] T2 catalog/USD and T3 image handling remain separate coherent commits with tests and documentation; independent high-risk verification runs at the end.
