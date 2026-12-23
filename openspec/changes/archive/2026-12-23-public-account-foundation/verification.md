# Verification Evidence — issue #138

## Test-First Evidence

- **RED:** `bash /tmp/raffles-accounts-138-run-tests tests/Feature/Auth/PublicAccountFoundationTest.php` before implementation exited `2` with `19 failed, 1 warning (32 assertions)` in `0.75s`. Log: `/tmp/raffles-accounts-138-red.log`. Missing public routes failed; the guest participation preservation test flagged the known missing-`.env` bootstrap warning.
- **GREEN focused:** Same command after implementation exited `0` with `21 warnings (305 assertions)` in `1.09s`. Log: `/tmp/raffles-accounts-138-green-focused.log`. The warnings are the pre-existing missing-`.env` bootstrap noise in the approved isolated runner; all 21 account test cases passed.
- **Focused regression:** `bash /tmp/raffles-accounts-138-run-tests tests/Feature/Auth tests/Feature/Routing/HostSeparationTest.php tests/Feature/Raffles/PublicRaffleParticipationEntryTest.php` exited `0` with `61 warnings (523 assertions)` in `1.96s`. Log: `/tmp/raffles-accounts-138-regression.log`.
- **Full suite:** `bash /tmp/raffles-accounts-138-run-tests` once after focused GREEN exited `0` with `517 warnings, 40 passed (3901 assertions)` in `15.49s`. Log: `/tmp/raffles-accounts-138-full.log`.

## Differential Evidence (Shared Bootstrap/Routes)

- Script `/tmp/raffles-accounts-138-differential.sh` compared base `d7e633f` and candidate sequentially against isolated scratch DB `raffles_diff_345919` using `http://www.raffles.test` / `http://admin.raffles.test`.
- Both runs exited `0` (`base_exit=0`, `candidate_exit=0`) and all 17 deterministic status/Location/guard/cookie/catalog-marker observations matched (`diff_exit=0`, `DIFFERENTIAL_PASS`). Log: `/tmp/raffles-accounts-138-differential.log`.
- Covered guest admin HTML redirect, guest admin JSON `401`, valid and invalid admin login, authenticated admin guest-form redirect, admin logout, admin/public guard probes, and public catalog under guest, public-session, and admin-session inputs.

## Independent Verification Evidence

- Independent verifier `mxzddrmn-4-16bw` passed S1-S5 with no blockers or advisories on available local evidence; source candidate remained unchanged.
- Fresh scratch `/tmp/rv138.WiWMFc`: focused `61 warnings / 523 assertions` exit `0` (`1.99s`); independent `16 warnings / 350 assertions` exit `0` (`1.85s`); compact scratch-only regression `9 warnings / 141 assertions` exit `0` (`1.37s`); preservation base/candidate `23` deterministic HTTP observations identical (`exits 0`, `diff 0`).
- CSRF `419` mutation rejection and no stored-data change independently reproduced. No extra test file was copied because existing rule-oriented tests already cover requirements; independent probes remain external verification evidence.
- Parent spot focused run: `21 warnings / 305 assertions` exit `0` (`1.16s`), log `/tmp/raffles-accounts-138-parent-focused.log`; the additional `INFO` read-only Pest result-cache warning was retained.
- Full public/admin lifecycle and fallback were confirmed, including no mail, verification events, linkage, or mutation. HTTP-rendered forms were checked through HTTP tests; no frontend build or browser visual acceptance was performed.
- Baseline missing scratch `.env` and read-only Pest cache warnings remain. One incidental verifier read attempt of `.env.example` was safety-blocked before content; no environment/credential content was read and no probe depended on it.
- GitHub was not queried by verifier (scope); parent holds exact issue #138 approval receipts.

## Spec Coverage

- **S1:** Public signup/login/logout and minimal protected landing, Spanish copy/labels, trimmed name, lowercase/trimmed email, confirmed minimum-8 password, generic invalid-login feedback, already-authenticated public redirect to `public.account`, explicit public guest redirect/JSON `401`, no remember-me, configured-host and fallback routes, and session rotation are covered by `PublicAccountFoundationTest`.
- **S2:** Signup leaves `email_verified_at` null while `/account` is immediately usable; no `Registered` event, mail, or notification is dispatched; no Google login, verification, password reset, or communications are implemented.
- **S3:** Guest participation still stores `user_id` null with normalized email and duplicate rejection even when a public user has the same email; `RaffleController`, registration schema, historical linking, and deletion are untouched.
- **S4:** README and proposal/design/spec document that registration/user association is distinct from future credits/tickets and multiple participations per raffle; no credits, tickets, numbers, draw changes, or permanent one-ticket restriction are introduced.
- **S5:** Outside implementation writer scope and unchanged by source work; archive and parent local closure are recorded below. No code push/PR/merge/preview activation occurred; issue #138 creation/approval preceded artifacts under explicit authorization.

## Structural Checks

- `openspec validate public-account-foundation --strict`: exit `0` (`Change 'public-account-foundation' is valid`).
- `git diff --check`: exit `0`.
- PHP syntax (`php -l` on 7 changed PHP files via existing `raffles-app` image): exit `0`.
- Pint check (`php ./vendor/bin/pint --test` on the 7 changed PHP files via read-only workspace/vendor): exit `0`, `PASS 7 files`.

## Archive Closure (Passive Docs/Archive)

- No new RED was meaningful for this passive documentation/archive unit; unchanged PHP/Blade bytes were not re-tested and source/tests were not modified.
- `openspec validate public-account-foundation --strict` (pre-archive): exit `0`, stdout `Change 'public-account-foundation' is valid`; log `/tmp/raffles-accounts-138-archive-prevalidate.log`.
- `openspec archive public-account-foundation --yes`: exit `0`; archived as `2026-12-23-public-account-foundation` at `openspec/changes/archive/2026-12-23-public-account-foundation`; created canonical `openspec/specs/public-account-foundation/spec.md` with `8` added requirements. Non-blocking proposal `Why`/`What Changes` warning and expected pending local-commit task warning were retained; log `/tmp/raffles-accounts-138-archive.log`.
- `openspec validate public-account-foundation --type spec --strict` first attempt: exit `1` because the archive CLI left the generated placeholder Purpose in the new canonical spec; log `/tmp/raffles-accounts-138-archive-spec-validate.log`. Replaced only that placeholder Purpose with the authored capability purpose; rerun exited `0` with stdout `Specification 'public-account-foundation' is valid`; log `/tmp/raffles-accounts-138-archive-spec-validate-pass.log`.
- Canonical spec body under `## Requirements` is byte-identical to the archived approved delta under `## ADDED Requirements` after header normalization; all 8 requirements and their scenarios match approved behavior, and no other stable specs were touched.
- Final `git diff --check`: exit `0`.
- Baseline missing scratch `.env` and read-only Pest result-cache warnings remain; no full/global strict validation, visual browser acceptance, or frontend build was run.
- The archive worker did not stage/commit/publish or clean the DB. Parent subsequently committed the verified source as `c8bf255`; 10/10 PHP/Blade/translation/test files still matched independent-verifier snapshot hashes after archive. Parent repeated stable strict and whitespace checks successfully.

## Scope and Remaining Work

- Implementation source changes were limited to allowed edit surfaces: public auth/account controllers, views, translations, `routes/web.php`, `bootstrap/app.php`, `README.md`, `tests/Feature/Auth/PublicAccountFoundationTest.php`, and the OpenSpec change. No model, schema, admin controller, `RaffleController`, dependency, or JavaScript changes were made; archive closure later moved the change and created only the new canonical `public-account-foundation` spec.
- Parent removed only its own isolated DB container/network after matching their creation IDs and confirmed absence; disposable scratch databases were removed with that container. Scripts, logs, private dependencies and independent-verifier scratch remain available. Existing preview branch/HEAD/status and development data/services were preserved; RDD remains globally off.
- Closure status: independent verification, archive and local source commit `c8bf255` are complete. That coherent account work unit is 1,629 authored lines (1,609 additions/20 deletions), including 599 lines of HTTP tests and canonical/archive specifications. No artificial file-type split or dropped tests; publishing shape remains undecided under ask-on-risk. Code publication/PR/merge/preview activation require separate approval; issue #138 stays open/approved. Browser visual acceptance remains unrun; HTTP-rendered forms were verified.
