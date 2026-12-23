# Proposal: Public Account Foundation

## Intent

Implement approved issue [#138](https://github.com/ferbal2000/testing-raffles/issues/138): the first small public account slice requested by the human — registration with name, email and password, login, logout, and a minimal private page. Public identities continue to use the existing Laravel `User` / `users` / `web` boundary; admin authentication and guest participation stay unchanged.

## Scope

### In Scope

- Public-host and existing fallback routes for signup, login, logout, and `GET /account`.
- Name, normalized email, and confirmed minimum-8-character password validation; hashed storage; immediate usability with `email_verified_at` left `null`.
- Minimal Spanish Blade views and translation keys; escaped private identity output.
- Explicit public guard/session lifecycle and redirects for guest and already-authenticated requests, including JSON `401` preservation.

### Out of Scope

- Email verification links, Google login, password reset, communications, or verification mail/events.
- Restricting guest participation, linking historical guest registrations, deleting existing data, or changing `RaffleController` or registration schema.
- Credits, tickets, numbers, multiple participations, draw changes, schema changes, dependencies, JavaScript, or public catalog navigation.
- Admin route, guard, broker, or session changes; remember-me support; historical data migration.

## Capabilities

### New Capabilities

- `public-account-foundation`: Public signup, login, logout, minimal private landing, and their validation, identity, and preservation boundaries.

### Modified Capabilities

None. Stable specifications remain untouched until archive; README documents current behavior and deferred follow-ups.

## Approach

Mirror the existing admin auth controller structure under `App\Http\Controllers\Public\Auth` and add a minimal `AccountController`, reusing `App\Models\User` with its existing `hashed` cast and `web` guard. Register routes in both configured-host and fallback branches. Extend bootstrap redirect callbacks explicitly for public routes without changing admin or JSON behavior. Add Spanish copy through `lang/es/public-auth.php` and focused public HTTP tests before implementation.

## Affected Areas

| Area | Impact | Description |
|---|---|---|
| `routes/web.php` | Modified | Register public account routes in configured and fallback branches |
| `bootstrap/app.php` | Modified | Add explicit public guest/authenticated redirects without changing admin/JSON behavior |
| `app/Http/Controllers/Public/Auth/*` | New | Public signup and session controllers using the `web` guard |
| `app/Http/Controllers/Public/AccountController.php` | New | Minimal protected landing controller |
| `resources/views/public/auth/*`, `public/account.blade.php` | New | Minimal Spanish account views |
| `lang/es/public-auth.php` | New | Spanish account labels, messages, and validation feedback |
| `tests/Feature/Auth/PublicAccountFoundationTest.php` | New | Public HTTP RED/GREEN coverage incl. fallback and preservation |
| `README.md` | Modified | Current public account behavior and deferred future work |

## Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Shared bootstrap redirect changes admin behavior | Medium | Restrict public redirects to public routes; run admin differential and existing admin tests |
| Guest participation regression | Low | Do not touch `RaffleController` or schema; add explicit guest participation preservation test |
| Password or identity leakage | Low | Rely on Laravel non-flashed password fields; escape Blade output; assert in HTTP tests |
| Scope creep into verification or tickets | Low | Keep future mechanisms documented only; no mail events, schema, or ticket changes |

## Rollback Plan

Revert the new controllers, views, translation file, route/bootstrap changes, README section, and test file together. No data or schema rollback is needed because no migration or admin change is introduced.

## Dependencies

- Approved issue [#138](https://github.com/ferbal2000/testing-raffles/issues/138).
- Existing `User` / `users` / `web` identity, session-cookie boundary middleware, and guest participation behavior.

## Success Criteria

- [ ] Guest signup, login, logout, and minimal private landing work on the public host and supported fallback.
- [ ] Invalid or duplicate input creates no account or session and does not flash passwords.
- [ ] Accounts are usable immediately while `email_verified_at` stays `null`; no verification mail or events run.
- [ ] Public/admin guard and session isolation remain intact; admin and JSON behavior remain unchanged.
- [ ] Guest participation and duplicate rejection remain unchanged with `user_id` null.
- [ ] Future email verification, authenticated participation, and credits/tickets are documented as deferred only.
