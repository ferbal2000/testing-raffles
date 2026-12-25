# Proposal: Account Participation History

## Intent

Implement the approved read-only account participation history from issue [#148](https://github.com/ferbal2000/testing-raffles/issues/148). The private public account page will list only the raffle registrations linked by `user_id` to the signed-in account, newest first, 25 per page, while preserving the existing identity, logout, participation, public-detail, and admin boundaries.

## Scope

### In Scope

- Account-scoped history query using only `raffle_registrations.user_id` matching the authenticated public `web` user; never match or associate historical rows by email.
- Show published and closed raffle registrations, hiding draft-raffle rows, and retain all linked registration statuses read-only without exposing status.
- Show escaped raffle title and registration date, ordered newest registration ID first, with 25 rows per page and safe account-local page handling.
- Published raffle rows link to the existing public detail page; closed raffle rows remain visible without a link; draft raffles are excluded.
- Explicit Spanish empty state when there are no visible participations.
- Focused public HTTP tests for isolation, ordering, pagination, visibility/linking, escaping, empty state, read-only non-mutation, and preserved boundaries.
- README and OpenSpec artifacts documenting delivered behavior and the deferred future task for closed-raffle public access by guests and registered visitors.

### Out of Scope

- Implementing public access to closed raffles for guests or registered visitors; that remains a separate future task.
- Schema migrations, data changes, historical email linking, model changes, global auth changes, public-detail visibility changes, admin changes, or shared helper abstractions.
- Administrative status labels, filters, history actions, ticket or eligibility promises, and changes to identity/logout behavior.
- Archive, stable-spec edits, commit, push, PR, merge, preview activation, remote/GitHub mutation, or development data/service changes.

## Capabilities

### Modified Capabilities

- `public-account-foundation`: adds private account participation history on `GET /account` while preserving existing signup, login, logout, private identity, and guard-isolation behavior.

Stable specifications remain untouched until parent-owned archive after independent verification.

## Affected Areas

| Area | Impact | Description |
|---|---|---|
| `app/Http/Controllers/Public/AccountController.php` | Modified | Query account-linked published/closed registrations and paginate 25 newest ID first with account-local page validation |
| `resources/views/public/account.blade.php` | Modified | Render read-only history table, published-only links, empty state, and pagination using existing Blade visual language |
| `lang/es/public-auth.php` | Modified | Add Spanish history labels, empty state, and pagination copy |
| `tests/Feature/Auth/PublicAccountHistoryTest.php` | New | Public HTTP RED/GREEN coverage for approved history rules and preservation |
| `README.md` | Modified | Document delivered history and deferred future closed-raffle public access boundary |
| `openspec/changes/account-participation-history/*` | New | Proposal, design, tasks, and capability spec delta |

## Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Private registration history leaks to another account, guest, or email-matching historical row | Medium | Query strictly by authenticated `user_id`; test other accounts, guests, admin sessions, and same-email guest rows |
| Unrequested shared parser/model/auth/public-visibility changes alter existing behavior | Low | Keep account-local query/page logic in `AccountController`; only touch allowed surfaces; run existing account/full suites |
| Closed or draft raffle boundary regresses | Medium | Filter published/closed at query; link only published rows; assert closed detail remains `404` and draft rows stay hidden |
| History appears to promise tickets, eligibility, or statuses | Low | Display only title/date, no status/action/filter copy, and test absence of status/ticket/eligibility language |

## Rollback Plan

Revert the controller, Blade view, Spanish translations, new test file, README section, and OpenSpec change together. No schema, data, route, dependency, or admin rollback is needed.

## Dependencies

- Approved issue [#148](https://github.com/ferbal2000/testing-raffles/issues/148).
- Existing public account foundation (`User` / `web` guard, `GET /account`) and existing `RaffleRegistration::raffle` relationship/status enum.
- Existing public raffle detail published-only visibility, which must remain unchanged.

## Success Criteria

- [ ] `GET /account` lists only registrations whose `user_id` is the authenticated account, never rows matched only by email.
- [ ] Published and closed raffles appear, drafts stay hidden, and only published rows link to public detail.
- [ ] Titles are escaped, dates are shown, ordering is newest registration ID first, and pages contain 25 rows with deterministic valid-page handling.
- [ ] Empty accounts see an explicit Spanish empty state.
- [ ] History is read-only across all linked registration statuses with no status, filters, actions, tickets, or eligibility promises.
- [ ] Identity/logout/admin/public-detail boundaries remain unchanged and no migration/data mutation is introduced.
- [ ] README and change artifacts document delivered behavior and deferred closed-raffle public access for guests and registered visitors.
