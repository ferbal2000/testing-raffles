# Raffles Platform

This repository contains a Laravel raffle platform with separated public and admin hosts.

## Quick path

Use the project wrappers for local development:

```bash
bin/dev
bin/artisan migrate
bin/test
```

Then open:

- Public site: `http://www.raffles.test:8000`
- Admin site: `http://admin.raffles.test:8000`

Do not use bare `localhost` for browser verification. Routes are intentionally host-scoped.

## Feature development and future UX/UI design

Build features with a usable, accessible interface now. A dedicated UX/UI and visual design phase will follow; the final look and placement of controls do not need to be settled before each feature ships.

- Keep business rules and state independent of styling and control placement. A later redesign should be able to move a control or change its presentation without rewriting what it does.
- Preserve the same behavior in server-rendered and JavaScript-enhanced views. Test outcomes rather than markup or placement unless those details are part of an accessibility requirement or a user-facing contract.
- For example, a registration filter can use the URL as its source of truth and preserve the selected filter across pagination, whether the control sits above the table or in a mobile menu.

Design the interaction first when navigation, accessibility, or the order of steps determines how the feature works. Otherwise, keep the current interface usable and defer visual polish, layout, and design-system choices until the dedicated design phase.

## Provisional admin navigation

Authenticated admin screens include fixed upper-right links to **Dashboard**, **Sorteos** and **Productos**, with the current section marked and keyboard-visible focus. Content reserves space below the navigation on narrow screens. Existing dashboard links and page actions remain available; public pages and admin login do not show this navigation.

This navigation is temporary and will change during the dedicated UX/UI stage. There is no independent **Premios** listing yet, so no prize navigation link is included. Product/prize/raffle relationship analysis remains separate.

## Admin product catalog

The admin site includes a product catalog used to select raffle prizes. Authenticated administrators can list, create, and edit products at `http://admin.raffles.test:8000/products`, and the admin home links to the catalog while keeping the existing raffle link.

- Products are non-monetary goods with a required name (up to 100 characters; duplicate names are allowed), an optional plain-text description (up to 5000 characters; blank input is stored as absent), and a required positive USD reference price.
- The reference price uses an unsigned decimal string with a dot separator and at most two decimals. It is stored exactly as an integer amount of USD cents (from `0.01` to `99999999.99` USD) and displayed with two decimal places. It is only a reference value, not a payment or cash prize.
- Product images are optional and can be added on create or replaced on edit. Accepted content is JPG, PNG, or WebP up to 2 MiB and 4096 × 4096 pixels; validation uses actual file content rather than client filenames or headers.
- Product images are stored on the dedicated private `products_private` disk under opaque generated keys, outside the baseline local and public storage roots, with no public URL or serving. Only authenticated admins can retrieve an image through the product-identity route on the admin host. Text-only edits preserve the existing image, and there is no image-removal action.
- Product management exists only for authenticated admins on the admin host. There is no deletion action or public product catalog/detail page. Raffle prize selection happens in the admin raffle form, not the product form.
- Product deletion, direct public catalog exposure, bundles, stock, fulfillment, payments, and currency conversion remain out of scope.

## Deferred product image refactor

**Planned, not implemented:** allow multiple images per product, with a maximum of **10 images total per product**. This is separate from associating one catalog product as a raffle prize; the current single-image behavior remains unchanged until this refactor is implemented.

Before implementation, define image ordering, cover-image selection, removal and replacement behavior, and how existing single images will be preserved. Preserve the current upload validation and access protections unless a separate change is explicitly approved.

## One product as a raffle prize

- Choose one catalog product in the raffle create/edit form while the raffle is a draft. You may save a draft without a prize or clear its selection. New raffles require a prize before publication; raffles that existed before this feature keep their previous prize-optional lifecycle, even after ordinary edits.
- Publication freezes the selected product's name, description, USD reference price and optional image in one transaction. Later catalog edits and image replacement do not change the published prize. The same catalog product can be selected for more than one raffle; this does not reserve stock.
- Published and closed raffle edit pages show the frozen prize and reference price but do not allow changing the prize. Existing title/date editing remains available. A failed publication (including an unreadable image) leaves the raffle in draft without a partial prize.
- Public published-raffle detail shows only the frozen name, description and optional image, never the price. Draft and closed raffles remain unavailable publicly. The raffle-scoped `GET /raffles/{id}/prize/image` serves only the frozen image with safe MIME, no-sniff and no-store headers; catalog image routes remain admin-only. The equivalent admin-host image route requires admin authentication and also works for closed raffles.
- Snapshots retain a bounded image copy in the database (~2.8 MiB encoded at the current 2 MiB raw limit), so database and backup sizing must account for one copy per prize. List/detail rendering does not load the image payload. Publication does not open participation, execute a draw or change the single-winner rules.
- To verify locally after separately authorized activation: create a draft without a prize and confirm publication is rejected; select a product and publish; edit the catalog product and replace its image; confirm the raffle keeps its original prize in admin/public detail. Do not apply the feature migration to existing local or remote data without reviewing and authorizing that operation separately.

## Public raffle availability and participation

- The public catalog card and detail page distinguish three participation-availability states from the existing raffle predicates: `Las inscripciones todavía no abrieron` when registrations are not open yet, `Las inscripciones están abiertas` when the raffle can accept participants, and `Las inscripciones están cerradas` otherwise.
- The public detail page shows `Las fechas informadas no abren ni cierran las inscripciones automáticamente.` near the date metadata, including when no dates are informed. Informed dates remain informational only and do not change availability, form visibility, or registration behavior.
- New participation requires an authenticated public account (`User` on the `web` guard); guests keep browsing the public catalog, raffle detail, and prize. For an open raffle, an anonymous HTML POST redirects to `/login` with that raffle detail as the intended destination, and an anonymous JSON POST returns `401`; neither creates a registration or changes the count. Existing hidden, non-numeric, not-open, closed, and stale participation responses remain in effect before authentication is checked.
- While participation is open, authenticated visitors see their escaped account name and email as read-only identity and confirm with one CSRF-protected `Quiero participar` POST. Guests see login and registration links instead of a guest form. Submitted identity fields are ignored: the stored registration uses the account's name, normalized email, `user_id`, and the default `active` status through the existing transactional eligibility and duplicate-safe path.
- Same normalized email/raffle duplicates are rejected without creating or changing a row, including historical guest rows (`user_id` remains `null` with original name/email/status/timestamps); there is no historical claiming, linking, or deletion.
- The public detail page displays the persisted registration count only while participation is open. The count is shown as stored registrations; it is not an eligibility, capacity, odds, or guaranteed-benefit statement.

**Planned, not implemented:**

- Define and design participation conditions, how participant email is used (such as confirmation or communications), and any next steps after registration before adding automatic behavior.
- Design persistent registration confirmation and the handling of duplicate submissions or ambiguous registration statuses (active, cancelled, flagged), including privacy and verification questions. Do not expose registration status by submitted email.
- Clarify public registration-count semantics, including whether the displayed count should include all stored registrations or only active ones, without presenting the count as eligibility.
- Clarify administrator workflow copy and controls distinguishing publishing a raffle from opening or closing its participation.
- Next analysis priority: email verification, communications, historical guest registration handling, and the future credits/tickets model allowing multiple participations per user per raffle.

## Public account foundation

Public website visitors can create an account, sign in, sign out, and open a minimal private account page on the public host and the existing hostless fallback.

| Action | Public route | Behavior |
|---|---|---|
| Signup | `GET` / `POST /register` | Requires trimmed name, trimmed/lowercased unique email, and confirmed password of at least 8 characters. Passwords are stored hashed. Success signs in and redirects to `/account`; invalid or duplicate input creates no user or session and does not flash passwords. |
| Login | `GET` / `POST /login` | Trims/lowercases email and creates a public `web` session for valid credentials. Unknown email and wrong password share one generic Spanish message; no remember-me is offered. |
| Private account | `GET /account` | Requires the public `web` session and renders escaped name/email, the read-only participation history, and logout. Guest HTML requests redirect to `/login`, JSON requests stay `401`, and authenticated public visitors opening login/signup redirect to `/account`. |
| Logout | `POST /logout` | Invalidates the public session and redirects to `/login`. |

- Accounts are usable immediately; registration leaves `email_verified_at` `null` (enabled is not verified). No verification email/event, Google login, password reset, or communications exists in this slice.
- Public identity remains `App\Models\User` / `users` / `web` with the public session cookie. Admin identity, guards, cookies, routes, and login/logout behavior remain separate and unchanged.
- New raffle participation requires an authenticated public account and stores the account `user_id`; anonymous visitors cannot create guest registrations. Historical guest registrations remain unchanged with `user_id` `null`, duplicate-email rejection still applies, and no historical row is linked or deleted.
- The private account page shows a read-only participation history with only registrations linked by `user_id` to the signed-in account; historical guest rows and other accounts are never associated by matching email. It shows escaped raffle titles and registration dates ordered by newest registration ID first, 25 per page, with safe malformed/out-of-range page handling and the empty message `Todavía no tenés participaciones registradas.` when there are no visible rows.
- History includes published and closed raffles and hides draft raffles. Published raffle titles link to public detail; closed raffle rows remain visible without a link because their public detail still returns `404`. All linked registration statuses remain read-only and hidden: no administrative statuses, filters, actions, tickets, or eligibility guarantees are shown.
- Registration/user association is distinct from eventual multiple ticket participations per raffle. No credits, tickets, numbers, draw changes, account linking, deletion, schema/data migration, or permanent one-ticket restriction are introduced.

**Planned, not implemented:**

- Separate future task: public access to closed raffles for any visitor, including guests and registered visitors. This feature does not implement that access; it only retains closed raffle history rows without links and keeps current published-only public detail visibility.
- Email verification by emailed link and by Google for Gmail accounts, together with password reset and communications.
- Linking or cleaning up historical guest registrations, and the future credits/tickets model allowing multiple participations per user per raffle.

## Identity boundary

- `app/Models/User.php` and the `users` table currently represent PUBLIC website users only.
- Admin identity uses a separate admin-specific model, table, guard, provider, broker, and session boundary.

## Local development runtime

Local development defaults to Docker Compose. Host PHP, Composer, and PostgreSQL are not required.

### Domain model by environment

| Environment | Public host | Admin host |
|-------------|-------------|------------|
| Local | `www.raffles.test` | `admin.raffles.test` |
| Staging example | `staging.raffles.com` | `admin.staging.raffles.com` |
| Production example | `www.raffles.com` | `admin.raffles.com` |

- Local development uses the `.test` convention.
- Staging and production use real DNS owned by the deployment environment.

### Wrapper commands

- `bin/composer install` — install PHP dependencies inside the app container.
- `bin/artisan key:generate` — generate the Laravel app key after the first install.
- `bin/artisan migrate` — apply database migrations inside the app container.
- `bin/test` — run the Pest/PHPUnit suite inside the app container.
- `bin/dev` — start the local app + PostgreSQL runtime.
- `bin/npm <command>` — optional Node/Vite wrapper for scaffold asset commands.

### Data persistence

Local PostgreSQL data is stored in the Docker volume `postgres-data`.

| Command | Database data |
|---------|---------------|
| `bin/dev` | Preserved |
| `docker compose up` | Preserved |
| `docker compose down` | Preserved |
| `docker compose down -v` | Deleted |

`bin/dev` rebuilds the app image when needed, but it does not delete database records.

### First-time setup

```bash
cp .env.example .env
bin/composer install
bin/artisan key:generate
bin/artisan migrate
bin/test
```

Add local host entries before opening the app in a browser:

```text
127.0.0.1 www.raffles.test
127.0.0.1 admin.raffles.test
```

### Running the app

```bash
bin/dev
```

The application container is published on port `8000`, but the HTTP surface is host-scoped.

- Public site: `http://www.raffles.test:8000`
- Admin site: `http://admin.raffles.test:8000`
- PostgreSQL: `localhost:5432`

Do not use bare `localhost` for browser verification of the public/admin surfaces. Route resolution is intentionally bound to the configured hosts.

### Frontend build

Install frontend dependencies and verify the Vite/Tailwind build with:

```bash
bin/npm install
bin/npm run build
```

`package-lock.json` is committed so frontend installs are reproducible. If `vite` is missing, run `bin/npm install` before retrying the build.

## Browser verification

### End-to-end raffle walkthrough

Use a new raffle and fictitious participant details on your local instance. After [first-time setup](#first-time-setup), start the app with `bin/dev` and run `bin/artisan migrate` if needed. Use a private window or separate browser profile for the public site so you can check it without an admin session.

| Step | What to do | Expected result |
| --- | --- | --- |
| 1. Create and publish | Sign in on the [admin site](http://admin.raffles.test:8000), create a raffle, and publish it from the raffle list. | A draft does not accept registrations. Publishing makes the raffle public but does not open registrations. |
| 2. Open registrations | Open participation from the same raffle row. | The raffle now accepts registrations. |
| 3. Register two participants | Open the raffle on the [public site](http://www.raffles.test:8000). A guest sees login and registration links instead of a participation form. Create and sign in as two separate fictitious public accounts and confirm participation with each account's read-only identity. Check the registrations list in the admin panel. | Both account-linked registrations appear in the admin list. |
| 4. Close the raffle | In the admin panel, close the raffle itself, not just its registration window. | Registration ends. Closing the raffle does not draw a winner. |
| 5. Draw and reopen the result | Open **Preparar sorteo** from the closed raffle, confirm the draw, then return to the raffle list and choose **Ver resultado del sorteo**. | The saved result shows the same winner, their name and email, and the draw evidence. The preview before confirmation shows eligibility counts, not contact details. |
| 6. Check the public boundary | Return to the public window and revisit the raffle URL. | The public site does not disclose the draw result or the winner’s contact details. |

If you test **closing participation** separately, use another published raffle with participation open. Closing participation ends registration without closing the raffle or enabling a draw. Invalid transitions, such as submitting from a stale tab, show feedback on the admin list.

This walkthrough does not cover ticket purchases, payments, funding-triggered closure, or reopening participation.

### Host-separated smoke tests

The first slice includes smoke coverage for:

- `www.raffles.test`
- `admin.raffles.test`

Those hosts are exercised through Laravel HTTP tests and can be run with `bin/test`.
