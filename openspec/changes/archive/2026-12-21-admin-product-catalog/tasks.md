# Tasks: Admin Product Catalog

Approved issue: [#120](https://github.com/ferbal2000/testing-raffles/issues/120). Scope and acceptance are defined by [`specs/admin-product-catalog/spec.md`](specs/admin-product-catalog/spec.md). This plan is not authorization to commit, publish, or deploy; the parent owns task status and any local commit decision.

Risk: item 2 — security (new admin product mutations and uploaded-file handling).
Risk: item 3 — shared admin route registration (`routes/admin.php` is shared with existing raffle routes).
Independent verification: required at the end because this is a high-risk candidate.

## Review Workload Forecast

| Field | Value |
| --- | --- |
| Authored lines (actual before closure) | 4521 authored lines across T1–T3 (per canonical task doc; exhaustive tests included) |
| 400-line budget risk | Advisory only; initial forecast exceeded; split by coherent work units and never weaken tests or minify behavior to fit a line count |
| Suggested split | T2 catalog + exact USD price; T3 optional image handling |
| Delivery strategy | ask-on-risk; local work-unit commits, no publication |
| Chained PRs recommended | No published PR chain authorized; keep T2 and T3 as separate coherent local commits |

### Suggested Work Units

| Unit | Goal | Dependencies | Commit boundary | Main risk |
| --- | --- | --- | --- | --- |
| T1 | Proposal, specification, design, and tasks | Approved issue #120 | Documentation unit; parent-owned | Scope accuracy |
| T2 | Admin product list/create/edit + exact USD reference price + admin navigation + tests/docs | T1 | One coherent parent-owned local commit; no image upload yet | Risk item 3: shared admin route registration |
| T3 | Optional image upload/replacement/private retrieval + tests/docs | T2 | Separate coherent parent-owned local commit | Risk item 2: uploaded-file security and safe replacement |
| T4 | Final focused/full verification, differential old-admin-route check, independent security verification, stable specs/archive | T2, T3 | Final local commit owned by parent; no publication | Risk items 2 and 3 |

## T1 — Documentation

- [x] 1.1 Create `proposal.md`, `specs/admin-product-catalog/spec.md`, `design.md`, and `tasks.md` covering S1–S7 and linking approved issue #120.
- [x] 1.2 Record technical defaults/safeguards separately from user product rules, and document the isolated testing workaround without changing the repository runner.
- [x] 1.3 Perform structural readback of every created document and `git diff --check`; confirm every S# is covered and no unauthorized scope is present.

## T2 — Admin Product Catalog and Exact USD Reference Price (S1–S3, S5–S7)

- [x] 2.1 **RED — access, navigation, and list.** Add focused tests for admin-only host/guard access, guest redirect/JSON behavior matching existing admin auth, public-host denial, admin home product link plus preserved raffle link, empty/populated product list, edit entry points, no deletion control, and no public exposure. Capture the intended failures.
- [x] 2.2 **RED — fields, price, and persistence.** Add tests for required name/max 100/duplicate names allowed; optional plain-text description/max 5000/blank accepted as absent/markup rendered escaped; accepted price examples and boundaries; rejection of zero, negative, scientific, comma, extra-decimal, non-numeric, and over-maximum values; exact integer-cents persistence and USD display; rejected submissions leaving stored data unchanged; and unapproved request attributes not writable. Capture the intended failures.
- [x] 2.3 **GREEN — persistence and money helper.** Add the additive `products` table migration with bigint `price_cents` and bounds check, no unique name constraint, no unrequested columns, and `App\Models\Product`/factory following existing conventions. Add one exact USD parsing/formatting helper using string/integer arithmetic only (no float casts/rounding); wire fillable fields and casts.
- [x] 2.4 **GREEN — shared admin routes and controller.** In `routes/admin.php`, register the product route closure in both admin host branches beside `$registerAuthenticatedRaffleRoutes()` under the existing admin group, without changing the raffle closure. Add `Admin\ProductController` `index`/`create`/`store`/`edit`/`update` with inline validation, redirect to product index with scoped success feedback, old-input error returns, numeric product binding, approved-field updates only, and no delete or unapproved-field persistence.
- [x] 2.5 **GREEN — server-rendered views, navigation, and copy.** Add `resources/views/admin/products/{index,create,edit}.blade.php` using existing layout/Tailwind conventions, labels, errors, old input, CSRF, and cancel/submit actions; add `lang/es/admin-products.php` Spanish copy and the admin home product link while preserving the raffle link. No JS requirement, visual redesign, or image upload in T2.
- [x] 2.6 **PRESERVE — shared admin route registration regression.** Add focused regression coverage asserting existing admin routes (home, raffle list/create/edit/update, registrations, draw, login/logout) remain registered and retain existing guest/admin behavior after shared route registration changes; confirm both admin route branches register both closures. Run the existing admin/auth/routing focused suites.
- [x] 2.7 **DOCS and commit boundary.** Update this change's task/evidence notes and any directly affected operator docs; keep T2 tests and docs in the same coherent parent-owned local work-unit commit. Do not include image upload work, push, or publish.

T2 evidence: RED exit 2; GREEN 116 product tests / 881 assertions, 40 price unit tests / 46 assertions, and existing admin create/edit/auth regressions exit 0; parent price-unit spot check exit 0; local commit `9d276ae` (2335 authored lines including tests).

## T3 — Optional Image Handling (S2–S4, S6–S7)

- [x] 3.1 **RED — optional upload, validation, and private retrieval.** Add tests for creating a product without an image and adding one later; valid JPG/PNG/WebP uploads; rejection of unsupported content, files over 2 MiB, and dimensions over 4096×4096 without changing product or existing image; admin image response by product identity; missing-image 404; guest/public/path-based denial; and no public storage link or URL. Use an isolated system temp disk outside the worktree and clean it in teardown. Capture the intended failures.
- [x] 3.2 **RED — safe replacement and failure handling.** Add tests for storage write failure on create (no product/partial association, no success feedback); storage write failure on replacement (fields and old image unchanged); database failure after write (old committed image/reference remains, new key unreferenced); old file present until commit and removed only after successful commit; text-only edit preserving image; and best-effort cleanup behavior. Simulate storage failures rather than relying on silence.
- [x] 3.3 **GREEN — persistence and private disk.** Add the additive nullable image metadata migration with paired-null check and product fillable/casts. Configure a dedicated private filesystem disk with no public URL/visibility, no serving/temporary-URL exposure, and no public storage link; do not use the `public` disk or existing serving-enabled `local` disk.
- [x] 3.4 **GREEN — upload, replacement, and image response.** Implement one shared image write/replace routine: content-based JPG/PNG/WebP/size/dimension validation; application-generated opaque storage key (never client filename/path/disk); write new file before database commit; lock product row for update, read old key from locked row, swap pointer and commit; clean up old file only after successful commit; on failure roll back, preserve committed state, clean up only the new key best-effort, and report no success. Text-only edits must not touch image columns or storage. Add `GET /products/{product}/image` under admin auth by numeric product identity, streaming private bytes with validated content type and anti-sniffing header, returning 404 when absent/unreadable, with no image-removal or delete action.
- [x] 3.5 **GREEN — image UI and copy.** Add optional image input, image preview via the admin image route when present, error display, and Spanish copy to the product create/edit views using existing Blade/Tailwind conventions; no redesign or public exposure.
- [x] 3.6 **DOCS and commit boundary.** Update this change's task/evidence notes and any directly affected operator docs; keep T3 tests and docs in a separate coherent parent-owned local work-unit commit from T2. Do not push or publish.

T3 evidence: RED exit 2 (29 failures); parent self-review image regressions RED exit 1 (4 failures); fixes GREEN 149 product tests / 1255 assertions plus 40 units / 46 assertions; parent image outer-transaction spot check 5 tests / 77 assertions exit 0; local commit `bcedff8` (1634 authored lines including tests).

## T4 — Verification and Closure (parent + independent verifier)

Verification environment note: canonical `bin/test` copies `.env` automatically; in this isolated session the human authorized Dockerized Pest without reading/copying `.env` files. Focused product/unit runs used temporary `/tmp/raffles-products-test.sh` against dedicated database `raffles_products_testing`. The first full-suite alternate-DB run on `raffles_products_testing` exited 2 because 21 existing draw tests reject that database name; no guard changes were made. The corrected temporary Docker runner used canonical database `raffles_testing` and exited 0 with 484 PHP tests total (444 warning-marked feature tests + 40 unit tests), 3095 assertions, and 18.30s (19s wall). Pre-existing `phpdotenv` missing-`.env` warnings are expected under the approved no-env setup; do not claim warning-free output or suppress warnings/checks. Do not mutate dev data or recreate runtime services, and never commit the temporary script.

- [x] 4.1 Run all focused product tests and existing admin/auth/routing/raffle-draw regression suites through the authorized isolated Docker test command, preserving RED/GREEN evidence and failures. Run the full suite once after focused checks pass; no full test run from this documentation unit.
- [x] 4.2 Perform the differential old-admin-route check against base commit `a52cbdeaadeba8b8bf1462d0a8fc45664c701d55` in a disposable `mktemp -d` copy outside the worktree: compare existing admin route responses/status/redirects with the change; fix and pin any unrequested difference. Remove scratch afterward and never commit it.
- [x] 4.3 Complete high-risk independent verification for risk item 2 (security: validation, private storage, generated keys, admin-only retrieval, safe replacement/failure ordering, no public link/exposure) and risk item 3 (shared admin route registration in both branches, existing admin routes unchanged); verify no raffle/winner/public boundary changes.
- [x] 4.4 Verify every S1–S7 scenario and structural documentation consistency; stable specs/archive and final local commit remain parent-owned after all checks pass. No push, PR, merge, deploy, or publication.

T4 evidence: independent `gentle-ai-verify` finished S1–S7 met with no blockers; focused products + units exit 0 (149 warning-marked product tests and 40 unit tests; 1301 assertions); independent HTTP probes 5 tests / 216 assertions exit 0; real outermost rollback/commit checked; 11 existing HTTP surfaces base/candidate exact equal status/Location/Content-Type/body, both exit 0, diff exit 0; named admin route CLI differential configured+fallback exact stdout/stderr/exit 0; JS 29 passed exit 0; isolated Vite build exit 0 (advisory only, no `public/build` change); runtime `bcedff8` did not drift. See [`verification.md`](verification.md) for detailed evidence, limitations, and environment distinction. T4 documentation closure adds the candidate-map MODIFIED delta and archives this change via supported CLI; final local commit remains parent-owned.
