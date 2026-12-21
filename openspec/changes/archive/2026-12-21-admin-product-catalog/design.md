# Design: Admin Product Catalog

Approved issue: [#120](https://github.com/ferbal2000/testing-raffles/issues/120). This design implements the `admin-product-catalog` delta specification.

## Context and Decision

The repository already has host-separated admin/public surfaces, an `auth:admin` guard, Blade/Tailwind admin views, Spanish translations, inline controller validation, and PostgreSQL-backed domain models. Deliver the product catalog by extending that admin surface rather than introducing a module boundary or changing existing raffle, draw, registration, or public behavior.

Split delivery into two coherent work units:

- **T2 — catalog and exact USD price:** admin list, create, edit, navigation, exact cents persistence, and tests/docs. No image upload yet.
- **T3 — optional image handling:** additive image metadata, private disk, upload/replacement, admin-only image response, and tests/docs.

## Architecture and Boundaries

- Add `App\Models\Product` and `App\Http\Controllers\Admin\ProductController` with conventional `index`, `create`, `store`, `edit`, and `update` actions; T3 adds `image`.
- Keep validation inline in the controller, matching existing admin controllers. Use one shared value helper for exact USD parsing/formatting so create, edit, and display cannot diverge.
- Register product routes in `routes/admin.php` through a dedicated authenticated route-registration closure called beside `$registerAuthenticatedRaffleRoutes()` in both admin host branches. Do not change the raffle closure or existing guard/middleware groups.
- Add the admin home product link without removing or changing the existing raffle link.
- Do not add public routes, product deletion routes, image-removal routes, or any raffle/draw/winner/registration integration.
- Reuse server-rendered Blade, existing layout markup, Tailwind utility styling, accessible labels, validation errors, old input, CSRF, and Spanish application copy. Do not add JavaScript or visual redesign work.

## Persistence

### T2: `products`

| Column | Contract |
| --- | --- |
| `id` | Bigint primary key. |
| `name` | Required string column, maximum 100 characters. No unique constraint; duplicate names are valid. |
| `description` | Nullable text column, maximum 5000 characters; absent or blank input stores `null`. |
| `price_cents` | Required bigint USD cents, with a database check that it is greater than 0 and at most `9999999999` (`99999999.99` USD). |
| timestamps | Standard created/updated timestamps. |

Use an integer column, never a floating-point or native decimal column, for price storage. Do not add publication, status, stock, or raffle columns. Keep model fillable attributes restricted to approved fields.

### T3: additive image metadata

Add nullable image columns to `products` in a separate additive migration: an application-generated internal `image_path` key and the validated `image_mime` value. Enforce that both are null or both are populated. Do not store the client original filename as a storage or content contract. Existing T2 rows remain valid with null image fields.

## Routes and Shared Admin Registration

| Method | Path | Name | Unit |
| --- | --- | --- | --- |
| GET | `/products` | `admin.products.index` | T2 |
| GET | `/products/create` | `admin.products.create` | T2 |
| POST | `/products` | `admin.products.store` | T2 |
| GET | `/products/{product}/edit` | `admin.products.edit` | T2 |
| PATCH | `/products/{product}` | `admin.products.update` | T2 |
| GET | `/products/{product}/image` | `admin.products.image.show` | T3 |

All routes live only in the existing admin host/`auth:admin` registration and use numeric product binding (`whereNumber('product')`), consistent with existing raffle routes. There is no `DELETE` route. Route bindings resolve a persisted `Product`; missing products return not found.

Register the same product closure in both the configured-admin-host branch and the fallback branch of `routes/admin.php`. Preserve route ordering and names. Because this shares registration code with existing raffle routes, T2/T4 require focused regression coverage and a differential old-admin-route check against base commit `a52cbdeaadeba8b8bf1462d0a8fc45664c701d55`.

## Input and Money Contract

- **Name:** required string, maximum 100 characters; no uniqueness validation or unique index.
- **Description:** nullable string, maximum 5000 characters; blank/absent becomes `null`. Render with escaped Blade output as plain text only.
- **Price input:** required unsigned decimal string using digits and an optional dot with one or two fractional digits; no sign, exponent notation, comma/thousands separator, currency symbol, or other non-numeric characters. Reject zero, negative values, and values above `99999999.99` after exact conversion.
- **Parsing:** convert the validated string to integer cents using string parts and integer arithmetic only; do not cast to float, use floating rounding, or rely on binary floating-point formatting. Verify the parsed cents fit `1..9999999999`.
- **Display:** format stored cents as a USD reference value with exactly two decimal places using integer division/modulo and string padding. Keep this as reference-price display only; no payment or conversion behavior.
- **Rejected requests:** redirect back with validation errors and old input. Create/update performs no write when validation fails, so stored products/prices remain unchanged.
- **Update whitelist:** persist only name, description, price cents, and (T3) image metadata through the validated path. Ignore/reject unapproved request fields such as publication, visibility, or raffle association.

## Admin Interface

- `GET /products` lists persisted products with name, formatted USD reference price, optional description presentation, and an edit link; use the existing empty-state pattern when none exist. No delete control.
- Create and edit pages use server-rendered Blade forms with CSRF, associated labels, old input precedence, inline validation errors, and submit/cancel actions. Use a text-style price input with decimal input mode rather than a browser number control so scientific notation is not invited by the control; server validation is authoritative.
- Add a product link on the admin home next to the existing raffle link using the existing anchor styling and Spanish copy convention (`lang/es/admin-products.php`, plus the home translation entry). Keep all existing home assertions/behavior intact.
- T3 adds the optional image input, an image preview via the admin image route when present, and translation entries for image labels/errors. No image-removal control is added.

## Image Handling (T3)

### Private disk and validation

Add a dedicated private filesystem disk (for example `products_private`) rooted under `storage_path('app/product-images-private')`, outside the baseline `local` and `public` disk roots, with no public URL, no public visibility, and no local serving/temporary-URL exposure. Do not use the `public` disk, do not add or rely on a `storage:link` symlink, and do not use the existing `local` disk with its `serve` option for product images. All retrieval goes through the authenticated controller.

Validate image content server-side with Laravel image/file rules: actual content must be JPG, PNG, or WebP; size must be at most 2 MiB (2048 KiB); width and height must each be at most 4096 pixels. Do not trust client extension, client MIME, or original filename. Reject unsupported types (including SVG/GIF) and oversized/over-dimension files with validation errors before any write.

### Generated keys and retrieval

The application generates an opaque random key plus an extension derived from the validated image type. The request never supplies a disk, path, or destination filename; never use the uploaded original filename as a path. Store the generated relative key and validated MIME type on the product row.

`GET /products/{product}/image` binds the numeric product ID, requires the existing admin host/guard, looks up that product's stored image metadata, returns not found when absent or unreadable, and streams the private file through the controller with the stored validated content type and an anti-sniffing header. Views and HTML expose only this product-identity route, never an internal storage path or URL.

### Safe write and replacement ordering

Use one shared image write/replace routine for create and update:

1. Validate all fields and the uploaded file. For an edit without a new file, update only text/price fields and do not touch image columns or storage.
2. Generate a new opaque key and write the file to the private disk **before** the database commit. If the write fails or throws, return a failure/validation response without success feedback; do not update fields, do not create a product, and leave any existing image untouched.
3. In a database transaction, insert the new product or lock the existing product row for update (`FOR UPDATE`), read the current old image key from the locked row, update the approved fields and image pointer, and commit. If the transaction or commit fails, roll back, keep the previous product fields/image reference and old file intact, and attempt best-effort cleanup of only the newly written key; report no success.
4. Only after a successful commit, delete the old image key on a best-effort basis. Never delete the old file before commit. Cleanup failure leaves an unreferenced private file but must not corrupt the committed new image or make a success response false.

This ordering satisfies the requirement that the old image remains available until commit, storage failures never partially save, and text-only edits preserve the image.

## File Changes

| File | Action | Description |
| --- | --- | --- |
| `routes/admin.php` | Modify | Add product route closure and register it in both admin host branches beside raffle routes. |
| `app/Models/Product.php` | Create | Product model with approved fillable fields/casts and cents reveal. |
| `database/migrations/*_create_products_table.php` | Create | T2 additive products table and price check constraint. |
| `database/factories/ProductFactory.php` | Create | Test factory for persisted products. |
| `app/Support/UsdReferencePrice.php` | Create | Exact decimal-string to integer-cents parsing and USD formatting helper. |
| `app/Http/Controllers/Admin/ProductController.php` | Create | T2 list/create/edit/update; T3 image handling and image response. |
| `resources/views/admin/products/{index,create,edit}.blade.php` | Create | Server-rendered admin product list and forms; T3 adds image input/preview. |
| `resources/views/admin/home.blade.php` | Modify | Add product catalog link while preserving raffle link. |
| `lang/es/admin-products.php`, `lang/es/home.php` | Create/Modify | Spanish product copy and home link label. |
| `config/filesystems.php` | Modify (T3) | Add dedicated private product-image disk without public serving. |
| `database/migrations/*_add_image_to_products_table.php` | Create (T3) | Add nullable image metadata pair with paired-null check. |
| `tests/Feature/Products/*`, `tests/Feature/Routing/*` | Create/Modify | Admin boundary, fields/price/image behavior, and shared admin route regression coverage. |

## Testing Strategy

- **T2 behavior tests:** admin-only host/guard access (including guest redirect/JSON behavior matching existing auth), public-host denial, admin home product link plus unchanged raffle link, empty/populated list and edit links, create/edit validation and old input, duplicate names, escaped plain-text description, accepted price examples/boundaries, rejection of zero/negative/scientific/comma/extra-decimal/non-numeric/over-limit prices, exact cents persistence/display, rejected writes leaving stored data unchanged, no delete route, and no public exposure.
- **T2 shared-route regression:** assert existing admin routes remain registered and responsive and guest admin behavior is unchanged after product route registration; run existing admin/auth/routing focused suites. Do not weaken existing tests.
- **T3 image tests:** create without image and add later; valid JPG/PNG/WebP; reject unsupported type, >2 MiB, and >4096 width/height; storage write failure on create leaves no row/partial association; storage write failure on replacement keeps old image/fields; DB commit failure after write keeps committed old image and leaves new key unreferenced; old file present until commit and removed only after successful commit; text-only edit preserves image; admin image response by product identity, missing-image 404, guest/public/path-based denial, and no public storage link/URL.
- **Isolated scratch:** tests that need a private disk root use a fresh system temp directory outside the worktree and remove it in teardown. Never write test images into public storage or leave scratch files in the repository.
- **Documentation discrepancy:** none; T2 and T3 keep focused tests and relevant docs/change notes in the same coherent parent-owned work-unit commit.

### Verification Environment Note

Canonical `bin/test` copies `.env` automatically, but preparation to copy `.env.example` was safety-blocked and the human authorized isolated testing without reading/copying `.env` files. Focused product/unit runs used temporary `/tmp/raffles-products-test.sh` (no repository runner changes) with Dockerized Pest against the dedicated `raffles_products_testing` database. The full-suite first alternate run on that database exited 2 because 21 existing draw tests reject the database name `raffles_products_testing`; no guard changes were made. The corrected temporary Docker runner used the canonical `raffles_testing` database and exited 0 with 484 PHP tests total (444 warning-marked feature tests and 40 unit tests) and 3095 assertions. Runs emitted the pre-existing `phpdotenv` missing-`.env` warning because of the approved no-env setup; do not claim warning-free output or suppress checks. The temporary script stays outside the repository, must not be committed, and no dev database mutation or runtime service recreation occurred.

## Migration / Rollout and Rollback

T2 adds one create-table migration; T3 adds one additive nullable-column migration. Apply only to the dedicated test database for verification; do not touch the running dev/runtime services or dev data. Roll back in reverse unit order on disposable state only: remove T3 image handling/columns/disk first, then T2 catalog artifacts. Existing raffle, registration, draw, winner, admin, and public data are untouched.

## Trade-offs and Open Questions

- One image per product keeps the first release small; replacement writes a new key instead of overwriting in place, trading possible unreferenced orphan files on cleanup failure for safe commits.
- Integer cents avoids floating-point errors; a fixed upper bound keeps parsing simple and within bigint range.
- A dedicated private disk adds configuration but avoids reusing the `public` disk or the existing `local` disk's serving behavior.
- No blocking open questions; image removal, product deletion, raffle association, bundles, stock, fulfillment, payments, and currency conversion remain intentionally out of scope.
