# Verification Evidence: Authenticated Raffle Participation

Status: implementation, self-verification, independent verification, and archive complete. Parent received explicit authorization to reorganize the pre-existing long detail requirement without changing meaning; all three affected stable specifications now pass strict validation. Own disposable database/network removed with exact-ID/absence checks. Verified implementation committed locally as `bd067ab`; documentation-only final receipts follow. No preview activation or code publication.

## Runtime Environment

- Isolated test wrapper: `/tmp/raffles-authparticipation-143-run-tests` (optional `--workspace PATH`, forwards Pest arguments).
- Runtime command helper: `/tmp/raffles-authparticipation-143-run-command`.
- Own disposable network: `raffles-authparticipation-143-net` (`3c24e380c766ee2ccc71b438955b2149d7a87995b7f58ef69b5cbf185202ab2c`), labels `raffles.issue=143`, `raffles.session=authparticipation-143`.
- Own disposable PostgreSQL: `raffles-authparticipation-143-db` (`c787b23cf15c8a4584e004d7d32713cb6dac4b1e5fc264d2996992f8881c612b`), `postgres:16-alpine`, tmpfs data, dedicated `raffles_testing` database.
- Vendor mounted read-only from the existing dependency directory; candidate source mounted read-only and materialized into disposable app containers. No development database/service use.
- Parent readback found the initial wrapper copied all workspace children, including the tracked environment-example template; this did not meet the no-environment-file-copy instruction. No template contents were inspected in the review. Parent replaced both runtime helpers with a positive list of application/test paths before further checks; environment-file copying is excluded. Initial worker test evidence remains historical; parent reruns and independent verification use only the corrected helpers.
- Known environmental warnings retained unsuppressed: missing `.env` file warning from phpdotenv and read-only Pest result-cache INFO.

## TDD Evidence

- **RED:** focused command before runtime source edits: exit `2`, `10 failed, 40 warnings (440 assertions)`, duration `1.73s`; log `/tmp/raffles-authparticipation-143-red.log`.
- **GREEN:** focused command after source changes: exit `0`, `50 warnings (542 assertions)`, duration `1.78s`; log `/tmp/raffles-authparticipation-143-focused.log`.
- **PRESERVE/REFACTOR:** full suite exit `0`, `522 warnings, 40 passed (3970 assertions)`, duration `15.30s`; log `/tmp/raffles-authparticipation-143-full.log`.

## Parent Safe-Runner Recheck

- First positive-list full run: exit `2`, 8 structural tests failed because runner omitted `vite.config.js`, OpenSpec, compose and wrapper scripts (not product regressions); 514 warnings, 40 passed, 3917 assertions, 15.53s. Log: `/tmp/raffles-authparticipation-143-parent-full.log`.
- Added only the required non-environment structural paths to the explicit copy list. Corrected full run: exit `0`, 562 tests (522 warnings, 40 ordinary passes), 3970 assertions, 15.23s. Log: `/tmp/raffles-authparticipation-143-parent-full-safe.log`. Warnings and read-only Pest cache INFO retained. No tests weakened or skipped.

## Differential Preservation

- Single-script base-vs-candidate probe: `/tmp/raffles-authparticipation-143-differential.sh`; log `/tmp/raffles-authparticipation-143-differential.log`; scratch `/tmp/raffles-authparticipation-143-diff.VRuNx9`.
- Base exported from `git archive main`; candidate exported from tracked working-tree files; temporary probe outside repository (not committed). These historical worker/base export artifacts predate the parent helper correction and are not claimed to satisfy the later no-environment-file-copy correction; no environment-file contents were inspected in review.
- Result: `DIFFERENTIAL PASS` across `23` observations covering catalog, guest detail outside the requested participation panel, hidden/non-numeric/not-open/closed/stale rejection, dates/count/prize, public/admin auth boundaries, and authenticated closed-participation rejection. Requested guest panel and available guest POST behavior are intentionally excluded/covered by focused rule tests.

## Checks

- PHP syntax: exit `0`, no syntax errors across 6 changed PHP files; log `/tmp/raffles-authparticipation-143-php-lint.log`.
- Pint: exit `0`, `PASS 6 files` via read-only vendor runtime; log `/tmp/raffles-authparticipation-143-pint.log`.
- OpenSpec strict validation: exit `0`, `Change 'authenticated-raffle-participation' is valid`.
- `git diff --check`: exit `0` (final rerun recorded by parent handoff).
- No frontend build run because no JS/CSS changes; no browser visual acceptance claimed.

## Independent Verification Evidence

- Independent verifier `mxzn35dq-4-b00d` met S1-S5 with no blockers or advisories; source candidate remained unchanged. Fresh positive-list scratch `/tmp/verify-authpart-hyW67F`: focused `135 warnings / 1065 assertions` exit `0` (`3.88s`); `14` independent public HTTP probes `182 assertions` exit `0` (`0.64s`); actual guest POST to login to detail to linked-registration flow, forged identity ignored, guest/admin `401` boundaries, byte-identical historical guest duplicate, cross-raffle participation, and admin linked flag/count all PASS.
- Parent spot focused run: exit `0`, `135 warnings / 1065 assertions`, `3.95s`, log `/tmp/raffles-authparticipation-143-parent-focused.log`.
- Verifier strict/syntax/whitespace checks PASS; unrequested schema/models/actions/admin/routes/dependencies and untouched stable specs had empty diff. No persistent login-roundtrip test was added because existing session tests plus the independent HTTP flow cover it; no browser visual proof or frontend build was run (no JS/CSS changes).
- Verification preparation issues were corrected without weakening checks: an initial sensitive-name `find` was safety-blocked before content and replaced with a positive-list copy; an initial wrong OpenSpec PHP command exited `1`; an initial lint quoting issue exited `2`; both were corrected to actual passing strict/syntax commands.
- Baseline missing scratch configuration warning and read-only Pest cache `INFO` warning were retained unsuppressed.

## Spec Coverage Verdicts

- `S1`: covered by authenticated-only participation gate, guest HTML redirect with detail intended URL, guest JSON `401`, admin-session rejection, public browsing preservation, and pre-auth hidden/non-numeric/not-open/closed/stale responses.
- `S2`: covered by guest detail links/no guest form, authenticated escaped read-only account name/email with CSRF one-click POST, server-derived account identity ignoring submitted values, active default, existing transaction/lock/createOrFirst, and no schema/dependency changes.
- `S3`: covered by normalized duplicate rejection and exact unchanged historical guest row (name, email, null `user_id`, status, timestamps, count).
- `S4`: parent-owned issue/approval gate already validated; implementation operated on an isolated disposable runtime, no credentials inspected, no remote operations, RDD OFF untouched. The initial worker broad helper copied the tracked environment-example template contrary to instruction; parent corrected it before further checks, and no template contents were inspected in review.
- `S5`: README and affected OpenSpec deltas updated; no credits/tickets/payments/draw/verification/Google/recovery/communications/history/admin/prize/count behavior changes; prior archived specs untouched; archive performed separately after independent verification.

## Archive Closure (Passive Docs/Archive)

- No new RED was meaningful for this passive documentation/archive unit; unchanged PHP/Blade/test bytes were not re-tested and no source/tests were modified.
- Pre-archive `openspec validate authenticated-raffle-participation --strict`: exit `0`, stdout `Change 'authenticated-raffle-participation' is valid`.
- `openspec archive authenticated-raffle-participation --yes`: exit `0`; archived as `2026-12-23-authenticated-raffle-participation`. Non-blocking proposal section warning (`Why`/`What Changes`) and pending-task warning (`18/20 tasks`) retained. Merged deltas: `public-account-foundation` `+1 added / -1 removed`; `public-raffle-detail` `~1 modified`; `public-raffle-participation-entry` `+2 added / ~1 modified / -1 removed`; totals `+3, ~2, -2`. No duplicate or missing requirements found on inspection.
- Updated stale stable-spec `Purpose` references in `public-raffle-participation-entry` and `public-account-foundation` to describe account-only participation; all stable requirements outside the approved deltas were preserved, including the pre-existing long `Friendly public raffle detail content` requirement.
- `openspec validate public-raffle-participation-entry --type spec --strict`: exit `0`, stdout `Specification 'public-raffle-participation-entry' is valid`.
- `openspec validate public-raffle-detail --type spec --strict`: exit `1`, single warning `requirements[1]: Requirement text is very long (>500 characters)` on the pre-existing `Friendly public raffle detail content` requirement, which is unchanged by this change's delta. Left unmodified to preserve unmodified stable requirements; the modified participation requirement produced no warning.
- `openspec validate public-account-foundation --type spec --strict`: exit `0`, stdout `Specification 'public-account-foundation' is valid`.
- Final `git diff --check`: exit `0`.
- Archive worker did not stage, commit, publish, run destructive cleanup, or touch runtime resources; parent owns local commit and own disposable-resource cleanup.

## Parent Final Closure Checks

- Base and candidate `public-raffle-detail` strict checks both initially exited `1` with identical output; confirmed inherited warning, not a regression.
- Human explicitly selected “Sí, corregir solo ese requisito”: semantic-preserving reorganization only, no functional/activation/publication changes. Parent shortened the one long requirement to 440 characters, preserving the same 6 requirements and 17 scenarios. All three stable strict checks then exited `0`; whitespace check exited `0`.
- SHA-256 manifest for the 8 verified runtime/view/test/README paths remained identical after archive and prose correction; no behavioral re-run needed for this passive change.
- Parent removed only the exact owned disposable DB/network after identity/label/endpoint checks and confirmed absence; existing services/data untouched. Logs and independent probes retained.
- No browser visual acceptance or frontend build was performed; no JS/CSS changed. Preview activation and code publication remain outside authorization.
- Local implementation/spec commit `bd067ab2b199231879c1f44dac8bb415b4bc67f2`: 1064 authored changed lines, 20 files. Original preview branch/HEAD and all 23 initial status entries preserved; main/origin-main remain `930516a`. Functional SHA manifest 8/8 matches after commit; RDD globally off. Issue #143 remains open/approved pending separately authorized delivery.
