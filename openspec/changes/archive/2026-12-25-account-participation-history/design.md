# Design: Account Participation History

Approved issue: [#148](https://github.com/ferbal2000/testing-raffles/issues/148). This design implements the `public-account-foundation` delta in this change.

## Context and Decisions

| Decision | Alternatives considered | Rationale |
|---|---|---|
| Query `RaffleRegistration` directly by `where('user_id', $user->getKey())` | Relationship on `User`, email lookup, joining users | Smallest account-scoped query; guarantees no historical email association and avoids model/global changes. |
| Filter through `whereHas('raffle', status in published/closed)` and eager-load `raffle` | Filter in Blade or use `publiclyVisible` scope | Excludes draft rows at the query boundary, preserves closed rows, reuses existing `RaffleRegistration::raffle` relation and enum, and keeps public detail scope unchanged. |
| Order by `latest('id')` and paginate 25 per page | Order by `created_at`, shared admin resource | Matches approved newest-first registration ordering and 25-row boundary without introducing a shared abstraction. |
| Validate and clamp `page` locally in `AccountController` | Reuse admin registration parser/resource; default paginator alone | Keeps behavior account-local and deterministic for malformed/array/non-positive/above-last input without shared-parser changes. |
| Render published links only; closed rows show plain escaped title | Link all rows; hide closed rows | Approved proposal: closed rows remain visible without a link because public detail returns `404`; drafts are omitted. |
| Display only raffle title and registration date with existing Blade styles | Status badges, filters, action buttons, ticket copy | Keeps history read-only, status-free, and aligned with existing public account visual language. |
| No model, route, auth, migration, or public-detail changes | New route, shared service, schema query | Existing `/account` route and `RaffleRegistration::raffle` relationship suffice; no data or schema change is needed. |

## Data Flow

```text
GET /account (public host / fallback, auth:web)
  -> AccountController::show
     -> web user identity preserved for existing landing and logout
     -> account-scoped RaffleRegistration query:
          user_id = current user id
          whereHas raffle status in published, closed
          with raffle
          latest id
     -> account-local page parse/clamp and 25-row pagination
     -> public.account view:
          identity + logout preserved
          read-only history table:
            published raffle -> escaped title link to public.raffles.show
            closed raffle    -> escaped title text, no link
          explicit Spanish empty state when no rows
          Spanish previous/next pagination only when needed
```

## Interfaces / Contracts

| Input | Behavior |
|---|---|
| `GET /account` authenticated | Existing identity/logout plus account-linked history, newest registration ID first, 25 rows on page 1 |
| `GET /account?page=2` valid | Next 25 older rows when present; deterministic clamped page |
| `GET /account?page=abc`, `?page=0`, `?page=-2`, `?page[]=2` | Resolves to page 1 safely without server error |
| `GET /account?page=99` above last | Clamps to last valid page safely without server error |
| Published raffle registration | Row with escaped title linked to `public.raffles.show` and registration date |
| Closed raffle registration | Row with escaped title (no link) and registration date |
| Draft raffle registration | Excluded from history and pagination |
| Same-email historical guest row / other account row | Excluded because query uses authenticated `user_id` only |
| Empty visible history | Spanish empty-state message |
| Guest request | Existing public auth redirect/`401` behavior; no history |
| Admin-only session | Existing public account boundary redirect; no history |

## File Changes

| File | Action | Description |
|---|---|---|
| `app/Http/Controllers/Public/AccountController.php` | Modify | Add account-scoped published/closed history query and account-local 25-row pagination |
| `resources/views/public/account.blade.php` | Modify | Add read-only history section, published-only links, empty state, Spanish pagination, preserving identity/logout |
| `lang/es/public-auth.php` | Modify | Add Spanish history, empty-state, column, and pagination copy |
| `tests/Feature/Auth/PublicAccountHistoryTest.php` | Create | Public HTTP RED/GREEN coverage for approved history rules and preserved boundaries |
| `README.md` | Modify | Document delivered account history and deferred closed-raffle public access for guests and registered visitors |
| `openspec/changes/account-participation-history/*` | Create | Proposal, design, tasks, and capability spec delta |

No migration, model, route, auth, admin, public-detail, dependency, or shared-helper changes. Stable specs remain untouched until parent archive.

## Testing Strategy

- **RED:** Write `tests/Feature/Auth/PublicAccountHistoryTest.php` first and run focused history through the parent-supplied isolated runner, capturing observed failures before source implementation. Cover account isolation incl. same-email guest row, guest/admin access, published/closed/draft states and preserved closed detail `404`, escaped title and date, newest-ID ordering, 25-row pagination boundary, malformed/out-of-range page handling, empty state, all registration statuses hidden/read-only, and non-mutation snapshots.
- **GREEN:** Implement the minimal controller, Blade, and Spanish translation changes; rerun focused new history tests and existing `PublicAccountFoundationTest`.
- **PRESERVE:** Existing `PublicAccountFoundationTest` retains identity, login/logout, and admin guard coverage; run focused account tests and one full Pest suite, plus syntax/Pint checks on changed PHP, strict OpenSpec validation, and `git diff --check` through the authorized isolated runner.

## Risks and Mitigations

- Private history isolation depends on strict `user_id` ownership: tests cover other accounts, guests, admin sessions, and same-email historical guest rows against unchanged snapshots.
- Pagination edge inputs could leak older rows or error on array input: account-local validation and clamping covered with scalar/array/zero/negative/over-last cases.
- Closed/draft/public visibility could drift: no public-detail/model changes; tests assert closed/draft detail remains `404` and draft rows stay hidden.
- Documentation could imply future closed access is delivered: README explicitly labels it a separate future task for guests and registered visitors.

## Migration / Rollout

No migration, feature flag, or data mutation. Roll back by reverting the listed controller, view, translations, test, README, and OpenSpec files together; registrations, users, and admin/public boundaries remain intact.

## Open Questions

None. Deferred closed-raffle public access for guests and registered visitors is explicitly out of scope for this change.
