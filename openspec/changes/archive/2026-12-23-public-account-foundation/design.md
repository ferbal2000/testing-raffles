# Design: Public Account Foundation

Approved issue: [#138](https://github.com/ferbal2000/testing-raffles/issues/138). This design implements the new `public-account-foundation` capability in this change.

## Context and Decisions

| Decision | Alternatives considered | Rationale |
|---|---|---|
| Mirror admin auth controllers under `Public\Auth` | Breeze scaffold; single fat controller | Reuses the established `create`/`store`/`destroy` lifecycle and keeps public/admin symmetry without dependencies. |
| Explicit `web` guard for login/logout | Default guard only | Proves public identity stays on `User` / `web` and leaves admin guard untouched. |
| Reuse `User` model and `hashed` cast | Custom model/cast/schema | Existing model already supports `name`, `email`, `password` and hashes passwords; no schema change needed. |
| Normalize name/email before validation | Normalize only after validation | Ensures duplicate detection and stored identity use trimmed/lowercased email and trimmed name. |
| Add public routes in both host branches | Configured host only | Preserves the repository's existing configured-host and fallback registration convention. |
| Restrict new bootstrap public redirects to `public.*` route names | Redirect every non-admin boundary request | Keeps fallback admin route behavior and admin tests unchanged while making public guest/authenticated redirects explicit. |
| Keep immediate usability with `email_verified_at` null | Mark verified; send verification | Human accepted enabled-not-verified distinction; future verification mechanisms are deferred. |
| Leave guest participation code/schema untouched | Link or restrict guest entries | S3 keeps current guest behavior for this slice; future authenticated participation and tickets are separate. |

## Data Flow

```text
public host / fallback
  -> guest:web  GET/POST /register, GET/POST /login -> public/auth controllers
  -> auth:web   GET /account, POST /logout -> AccountController / session controller
  -> web guard + public session cookie -> User (users)
  -> public.account private landing (escaped name/email, logout form)

admin host / fallback
  -> existing admin routes/controllers/guards/cookies unchanged
```

## Redirect and Session Lifecycle

- Guest HTML request to a protected public route (`auth:web`): redirect to `route('public.login')` when boundary is public and route name starts with `public.`. JSON requests keep existing unauthenticated `401` behavior.
- Already-authenticated public visitor using `guest:web` public forms: redirect to `route('public.account')`, never Laravel's default `/dashboard`. Non-public route behavior remains `/`.
- Signup success: persist normalized `User`, leave `email_verified_at` null, `Auth::guard('web')->login($user)`, `$request->session()->regenerate()`, redirect to intended `public.account`.
- Login success: normalize email, `Auth::guard('web')->attempt($credentials)` without remember-me, regenerate session, redirect to intended `public.account`. Invalid credentials throw one generic Spanish email error.
- Logout: `Auth::guard('web')->logout()`, invalidate session and regenerate CSRF token, redirect `public.login`.

## File Changes

| File | Action | Description |
|---|---|---|
| `app/Http/Controllers/Public/Auth/RegisteredUserController.php` | Create | Signup form and normalized account creation with validation |
| `app/Http/Controllers/Public/Auth/AuthenticatedSessionController.php` | Create | Public login form, credential login without remember-me, logout |
| `app/Http/Controllers/Public/AccountController.php` | Create | Minimal protected account page |
| `routes/web.php` | Modify | Register public account routes in configured-host and fallback branches |
| `bootstrap/app.php` | Modify | Add explicit public guest/authenticated redirects preserving admin and JSON behavior |
| `resources/views/public/auth/register.blade.php` | Create | Spanish signup form without password old input |
| `resources/views/public/auth/login.blade.php` | Create | Spanish login form without remember-me field |
| `resources/views/public/account.blade.php` | Create | Escaped identity display and logout form |
| `lang/es/public-auth.php` | Create | Spanish labels, headings, generic login error, and validation messages |
| `tests/Feature/Auth/PublicAccountFoundationTest.php` | Create | Public HTTP coverage for S1-S4 and preservation boundaries |
| `README.md` | Modify | Current account behavior and clearly labeled deferred work |

No model, migration, admin code, `RaffleController`, raffle registration schema, dependency, JavaScript, or stable OpenSpec specification changes.

## Interfaces / Contracts

| Method | Path | Name | Middleware | Behavior |
|---|---|---|---|---|
| GET | `/register` | `public.register` | `guest:web` | Signup form (guest) |
| POST | `/register` | `public.register.store` | `guest:web` | Validate/create/login normalized account |
| GET | `/login` | `public.login` | `guest:web` | Login form (guest) |
| POST | `/login` | `public.login.store` | `guest:web` | Attempt web credentials without remember-me |
| GET | `/account` | `public.account` | `auth:web` | Minimal private landing |
| POST | `/logout` | `public.logout` | `auth:web` | Logout and invalidate session |

Routes use the configured public domain when available, otherwise the existing domainless fallback.

## Testing Strategy

- **RED:** Create `PublicAccountFoundationTest.php` first and run it through the isolated runner before source implementation. Cover successful signup normalization/hash/null verification/no mail/or/no events/session rotation, invalid and duplicate signup with no user/session and no password flash, valid/invalid login, guest HTML redirect and JSON `401`, private landing escaping, logout invalidation, already-authenticated form redirects, configured host and fallback route/HTTP behavior, public/admin isolation, and unchanged guest participation.
- **GREEN:** Implement minimal controllers, routes, bootstrap callbacks, views, and translations; rerun focused tests.
- **PRESERVE:** Run focused auth/routing/participation regression and one full suite. Run one temporary base-vs-candidate differential script outside the repository for admin guest HTML, admin JSON, valid/invalid admin login/logout, and public catalog under guest/auth inputs.

## Risks and Mitigations

- Shared bootstrap callbacks could affect admin fallback routes; route-name gating plus existing admin tests and differential script protect this.
- Session rotation and cookie isolation are observed through decrypted session cookies and guard/probe assertions, not internal storage.
- Missing scratch `.env` warnings are baseline noise; preserve stdout/stderr and counts without suppression.

## Migration / Rollout

No migration or feature flag. Roll back by reverting the listed source, docs, test, and OpenSpec files together; admin, guest participation, and data remain untouched.

## Open Questions

None.
