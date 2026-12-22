# Verification Evidence — issue #134

## Test-First Evidence

- **RED:** Focused four-file run before source implementation exited `1` with `10 failed, 23 warnings (141 assertions)` in `1.01s`. Log: `/tmp/raffles-public-availability-134-red.log`. Failures covered the catalog three-state card rule, detail three-state rule and date note, updated closed-state copy, and translation injection for `availability.not_open` + date note. The isolated Laravel bootstrap emitted missing-`.env` warnings.
- **GREEN focused:** After implementation, the same four files exited `0` with `33 warnings (259 assertions)` in `0.97s`. Log: `/tmp/raffles-public-availability-134-green-focused.log`.
- **GREEN full PHP suite:** Full suite in the same sequential check command exited `0` with `496 warnings, 40 passed (3596 assertions)` in `13.95s`. Log: `/tmp/raffles-public-availability-134-green-full.log`. Warnings are the pre-existing `file_get_contents(/var/www/html/.env): Failed to open stream` bootstrap noise under the approved no-env isolated setup; no warnings or checks were suppressed.

## Spec Coverage

- `S1` (catalog three-state exact copy, card-scoped, date-independent): covered by `PublicRaffleCatalogTest`.
- `S2` (detail three-state exact copy, unavailable panel reuse, unchanged form/POST behavior): covered by `PublicRaffleDetailTest`, `PublicRaffleParticipationEntryTest`, and `PublicRaffleDetailTranslationsTest`.
- `S3` (informational date note near metadata including absent dates, dates do not alter availability): covered by `PublicRaffleDetailTest`.
- `S4` (preserved visibility, POST, duplicate, closed-rejection, session and stored-data behavior): existing tests preserved in focused and full runs, with only intentional copy assertions updated.

## Structural Checks

- `openspec validate public-registration-availability --strict`: exit `0` (`Change 'public-registration-availability' is valid`).
- `git diff --check`: exit `0`.
- New change files trailing-whitespace grep: no matches.

## Environment and Limitations

- Tests ran via `/tmp/raffles-public-availability.fk86bcNB-run-tests` against the parent-provided disposable PostgreSQL container `raffles-availability-134-db` and network `raffles-availability-134-net`. No existing databases/services were accessed, no containers/networks were created or removed, and no `.env*` file was read or copied.
- No JS, CSS class, schema, model, route, auth, or dependency changes; frontend build not required for copy-only Blade updates.
- Worker did not commit, publish, activate, archive, or start native review. Parent subsequently archived the change as `2026-12-22-public-registration-availability`, updating the two stable specifications (+2 requirements, ~1 modified, none removed).

## Parent Readback and Closure

- Reviewed the complete behavior/test diff and deferred documentation. Only catalog/detail availability presentation and its intended translation consumers changed; form gating, POST handling, model, schema, routes and runtime remain unchanged. Risk: none (no unrequested consumer changes).
- Parent focused four-file rerun exited `0`; log `/tmp/raffles-public-availability-134-parent-focused.log`.
- Change strict validation and archive validation passed. Subsequent strict stable-spec checks exited `1`: `public-raffle-detail` requirements[1] and `public-raffle-catalog` requirements[0] each have a pre-existing requirement longer than 500 characters. Isolated copies of HEAD specifications reproduced exactly the same warnings and exit codes; no new strict finding was introduced. These unrelated baseline paragraphs were not rewritten and validation was not weakened.
- The review assessment facade was unavailable because untracked scope was undeclared and reported an inconsistent on-state. Direct `gentle-ai review mode status` reconfirmed globally OFF; no review was started and RDD was not enabled. Writer verification plus parent structural readback apply; no named high-risk item requires an independent verifier.
- No commit, push, PR, merge or preview activation performed; issue #134 remains approved/open pending separately authorized delivery. No frontend build or browser run: existing CSS classes and JS are unchanged; public rendering was exercised through HTTP tests. Global strict validation was not rerun (known baseline issues).
