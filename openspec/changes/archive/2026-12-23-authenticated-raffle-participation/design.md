# Design: Authenticated Raffle Participation

Approved issue: [#143](https://github.com/ferbal2000/testing-raffles/issues/143). This design implements the `public-raffle-participation-entry`, `public-raffle-detail`, and `public-account-foundation` deltas in this change.

## Context and Decisions

| Decision | Alternatives considered | Rationale |
|---|---|---|
| Keep existing raffle resolution and unavailable checks before the guest auth gate | Authenticate first; route middleware | Preserves 404 for hidden/non-numeric and unavailable feedback for not-open/closed/stale submissions exactly as before. |
| Check only `Auth::guard('web')->user()` in the public controller | Global `auth` middleware; default guard | Admin sessions stay isolated; only the public `User` account authorizes participation without shared auth changes. |
| Guest HTML POST redirects to `public.login` with session `url.intended` set to the detail GET URL | `redirect()->guest()` alone | Login and registration already use `redirect()->intended(route('public.account'))`; storing the detail URL preserves the chosen raffle destination without editing auth controllers. |
| Guest JSON POST returns `401` | Redirect response for JSON | Matches the existing public account unauthenticated JSON contract. |
| Derive `name`, normalized lowercase/trimmed `email`, and `user_id` from the authenticated `User` | Validate submitted identity fields | Enforces no editable identity fields server-side and ignores forged submitted values. |
| Retain existing transactional row lock, eligibility recheck, and `registrations()->createOrFirst(['email' => ...], [...])` | New query/update path or schema constraint | Reuses the current duplicate-safe path; existing rows including guest rows are returned unchanged when duplicate. |
| Branch open detail panel with `accountUser` passed from controller | Client JS; separate route | Server-rendered request/response behavior, no JS or CSS changes; authenticating guard is explicit. |
| Render account name/email as escaped read-only text and keep the existing CSRF-protected POST button | Readonly inputs; hidden input fields | Prevents editable identity fields while using the existing route, CSRF helper, and submit action. |
| Add localized controller/view strings and localized `401` message | Hardcoded copy or global auth redirect change | Keeps Spanish application-facing copy and localized changes within the allowed controller/view/translation surfaces. |

## Ordering and Data Flow

```text
POST /raffles/{id}/participation (public host)
  -> resolveParticipationRaffle (publicly visible unless stale session allows hidden resolution)
     -> null => 404 (hidden/non-numeric handled before)
  -> shouldReturnUnavailableBeforeValidation (published not-open/closed or stale non-available)
     -> redirect unavailable destination + flash, no mutation (before auth)
  -> Auth::guard('web')->user()
     -> guest + expectsJson  => 401 JSON, no mutation
     -> guest + HTML         => redirect public.login, session url.intended = public.raffles.show GET, no mutation
     -> authenticated User   => DB transaction:
          lock raffle; recheck published + canAcceptParticipants
          createOrFirst by normalized account email with user_id/name from account
          -> created | duplicate | unavailable redirect/flash as before
```

## Detail Panel Contract

- Open (`Raffle::canAcceptParticipants()` true) with authenticated `web` user: section shows count, escaped account name/email as read-only text, and one POST form to the existing participation route with `@csrf`, existing submit button copy `Quiero participar`, and no editable `name`/`email` inputs or login/register links.
- Open with guest: section shows count, guest guidance copy, and links to `public.login` and `public.register`; no participation form, submit button, name/email inputs, or authenticated account identity.
- Not open/closed: unchanged unavailable panel with exact availability copy and no participation action.
- Catalog cards, prize, dates, detail identity, visibility, count semantics, and admin surfaces remain unchanged.

## File Changes

| File | Action | Description |
|---|---|---|
| `app/Http/Controllers/Public/RaffleController.php` | Modify | Pass `accountUser` to detail; add guest auth gate after existing resolution/unavailable checks; derive identity from account and ignore submitted fields |
| `resources/views/public/raffles/show.blade.php` | Modify | Replace editable guest fields with account read-only identity + one-click POST or guest login/register links |
| `lang/es/public-raffles.php` | Modify | Add Spanish account-panel labels, guest links/guidance, and authentication-required `401` message; update participation panel copy |
| `tests/Feature/Raffles/PublicRaffleParticipationEntryTest.php` | Modify | Add one RED rule per requested behavior; update deliberately replaced guest-entry assumptions and keep other assertions |
| `tests/Feature/Raffles/PublicRaffleDetailTest.php` | Modify | Cover guest links vs authenticated escaped read-only identity, CSRF POST, unavailable states, count/dates preservation |
| `tests/Feature/Raffles/AdminRaffleRegistrationsTest.php` | Modify | Update its public registration creation regression to authenticate a public account while preserving its assertions |
| `tests/Feature/Auth/PublicAccountFoundationTest.php` | Modify | Replace guest-participation preservation with account-only participation while preserving account isolation assertions |
| `README.md` | Modify | Document current account-only participation and deferred verification/tickets/historical guest work |

No schema migration, new dependency, route change, auth controller change, model change, JavaScript/CSS change, or stable archived spec rewrite.

## Interfaces / Contracts

| Input | Behavior |
|---|---|
| Guest HTML POST available raffle | `302` redirect to `public.login`; session `url.intended` is the public detail GET URL; no registration created/count changed |
| Guest JSON POST available raffle | `401` JSON `{ "message": "Ingresá a tu cuenta para participar en este sorteo." }`; no registration created/count changed |
| Admin session POST available raffle | Treated as guest on `web` guard: same redirect/`401` without mutation |
| Authenticated `web` user POST available raffle | Creates one `RaffleRegistration` with account `user_id`, account `name`, normalized account `email`, default `active` status, ignoring submitted `name`/`email`/`user_id` |
| Duplicate normalized email for raffle | No creation; existing row fields, timestamps, status, and `user_id` unchanged; existing duplicate flash |
| Hidden numeric / non-numeric raffle POST | `404` before auth |
| Published not-open/closed raffle POST | Unavailable redirect/flash before auth, no mutation |
| Stale previously viewed raffle now closed/hidden | Unavailable redirect/flash before auth/no validation, no mutation |

## Testing Strategy

- **RED:** Add focused behavior tests per rule before controller/view/translation edits: guest available HTML redirect/intended/no mutation, guest JSON `401`/no mutation, admin session rejected, authenticated account-derived registration ignoring submitted identity + default active/link, historical guest duplicate unchanged incl. timestamps/status/user_id, hidden/non-numeric/not-open/closed/stale rejection before auth, detail guest links/no form, detail auth escaped read-only identity/CSRF POST, and updated deliberately replaced guest expectations. Capture observed RED failures.
- **GREEN:** Implement minimal controller, Blade, and translation changes; rerun focused tests.
- **PRESERVE:** Keep previous behavior outside requested restriction with existing tests, full suite, and one temporary base-vs-candidate differential covering catalog, guest detail outside participation panel, hidden/non-numeric/not-open/closed/stale participation rejection, dates/count/prize, and auth/admin boundaries.

## Risks and Mitigations

- Shared public controller/view/translation changes could alter catalog or unavailable flows: preserve ordering, keep catalog paths untouched, and run differential.
- Existing tests that intentionally assumed guest entry: update only the deliberate assumption while preserving their other assertions and coverage.
- Isolated runtime needs no env-file reads/copies or development services: use disposable PostgreSQL container/network with tmpfs and read-only vendor mount; report RO cache info warnings without suppression.

## Migration / Rollout

No migration or feature flag. Roll back by reverting listed controller, view, translations, tests, README, and OpenSpec change. Existing registrations and schema remain intact.

## Open Questions

None.
