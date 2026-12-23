# Proposal: Authenticated Raffle Participation

## Intent

Implement approved issue [#143](https://github.com/ferbal2000/testing-raffles/issues/143): only visitors with a registered public account (`User` on the `web` guard) may create new raffle participations on the public site. Anonymous visitors keep browsing the public catalog, raffle detail, and prize, but receive account entry links on open raffles instead of a guest participation form. New registrations link to the authenticated account, and historical guest registrations remain untouched.

## Scope

### In Scope

- Require an authenticated public `web` user for new participation POSTs while preserving public browsing.
- Preserve existing hidden, non-numeric, not-open, closed, and stale participation resolution before the guest authentication gate.
- For an available raffle guest HTML POST: redirect to public login with the raffle detail GET URL as the intended destination; JSON POST returns `401`; store and count nothing.
- On open public detail: authenticated users see escaped read-only account name/email and a CSRF-protected one-click participation POST; guests see public login/register links and no guest participation form.
- Derive `name`, normalized `email`, and `user_id` server-side from the authenticated public account, ignoring submitted identity fields.
- Keep `active` default status, existing schema, transactional row lock, eligibility revalidation, and duplicate rejection; historical guest rows (including duplicates) remain unchanged and unlinked.
- Update README, affected OpenSpec deltas, and feature tests for the new behavior.

### Out of Scope

- Schema migrations, new dependencies, auth controller/guard/redirect refactors, or active session changes.
- Email verification, Google login, password reset, communications, or admin auth changes.
- Credits, tickets, numbers, payments, draw changes, multiple participations per user, historical guest claiming/linking, or deletion.
- Archive, commit, push, PR, merge, preview activation, or remote operations.

## Capabilities

### Modified Capabilities

- `public-raffle-participation-entry`: authenticated-only participation submission, guest redirect/`401`, server-derived account identity, account association, and unchanged historical duplicate rows.
- `public-raffle-detail`: open participation panel shows account read-only identity for authenticated users and login/register links for guests instead of editable guest fields.
- `public-account-foundation`: guest participation preservation is superseded by account-only participation while the account foundation behavior remains otherwise unchanged.

## Affected Areas

| Area | Impact | Description |
|---|---|---|
| `app/Http/Controllers/Public/RaffleController.php` | Modified | Add ordering-preserving guest auth gate, intended detail redirect, JSON `401`, and account-derived registration identity |
| `resources/views/public/raffles/show.blade.php` | Modified | Branch open participation panel for guest links vs authenticated read-only account identity and one-click POST |
| `lang/es/public-raffles.php` | Modified | Spanish account participation labels, guest links, and authentication-required copy |
| `tests/Feature/Raffles/*.php`, `tests/Feature/Auth/PublicAccountFoundationTest.php` | Modified | RED/GREEN rule coverage and updated deliberately replaced guest-entry expectations |
| `README.md` | Modified | Document account-only participation, historical guest duplicates, and deferred work |
| `openspec/changes/authenticated-raffle-participation/**` | New | Proposal, design, tasks, and affected spec deltas |

## Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Guest gate accidentally precedes hidden/closed/stale responses | Medium | Keep existing resolution and unavailable checks first; cover hidden, non-numeric, not-open, closed, and stale POSTs in focused tests and differential |
| Admin session mistakenly authorizes public participation | Medium | Check only `web` guard identity; test admin-only session is rejected |
| Submission identity spoofing or duplicate mutation | Medium | Derive identity from account and retain lock + `createOrFirst`; test ignored payload and unchanged historical guest duplicate fields/timestamps |
| Unrequested catalog/detail/prize/admin behavior drift | Low | Restrict changes to participation panel/controller branch; run focused and full suites plus base-vs-candidate differential |

## Rollback Plan

Revert the controller, Blade view, Spanish translations, tests, README, and OpenSpec change together. No schema, data, route, or dependency rollback is needed.

## Dependencies

- Approved issue [#143](https://github.com/ferbal2000/testing-raffles/issues/143).
- Existing public account foundation (`web` guard, `User` model, public login/register routes) and existing raffle registration schema/transaction.

## Success Criteria

- [x] Public catalog, detail, and prize browsing remain available to guests; only authenticated public users create new registrations.
- [x] Available guest HTML POST redirects to public login with intended GET detail; guest JSON POST returns `401`; no registration/count mutation.
- [x] Hidden/non-numeric/not-open/closed/stale participation responses remain before authentication when applicable.
- [x] Open detail shows no editable guest fields; authenticated detail shows escaped read-only account name/email and one-click CSRF POST.
- [x] New registrations store account-derived `name`, normalized `email`, `user_id`, and default `active` status; submitted identity is ignored.
- [x] Same normalized email/raffle duplicates create nothing and leave historical guest identity/link/status/timestamps unchanged.
- [x] README and affected specs describe actual behavior; no schema, dependency, ticket, credit, or admin behavior change.
