# Tasks — issue #132

- [x] 1. Explore existing admin routes/layouts and obtain approved issue #132 before artifacts.
- [x] 2. Observe RED for admin navigation through HTTP screens and preserve public/login coverage.
- [x] 3. Add isolated admin wrapper/navigation and update authenticated templates and README.
- [x] 4. Observe GREEN; run full PHP suite, build and responsive checks; record evidence.

No push or PR is authorized. No changes to runtime preview, local business data or existing environment files.

RED: isolated Docker/Pest HTTP run exited 1: nine missing-navigation failures, three exclusion cases passed with runner warnings. Production implementation followed only after this run.

Observed verification (isolated worktree, Docker PHP, existing `raffles` database and preview untouched):

- Focused navigation/status proofs against isolated disposable PostgreSQL with database `raffles_testing`: exit 0, 95 warnings, 624 assertions across `SectionNavigationTest`, `ProductAdminNavigationTest`, and `AdminRaffleRegistrationsTest`. Warnings are the missing `/var/www/html/.env` bootstrap warning; no environment file was read or copied.
- Full PHP suite against the same isolated PostgreSQL: exit 0, 490 warnings, 40 passed (3502 assertions), 13.32s; no failures. The 21 setup failures from the earlier unique-database runner (`AdminRaffleDrawTest` 12, `ExecuteRaffleDrawTest` 9 requiring `DB_DATABASE=raffles_testing` while the runner used `raffles_navigation_testing_132`) are retained as history; all passed once the disposable database was named `raffles_testing`.
- Quote history: the brief single-quoted `aria-current` workaround was superseded. Navigation renders normal `aria-current="page"`; the registration test was scoped to `nav[@aria-labelledby="registration-status-filter-label"]` and additionally checks the selected active filter href.
- Isolated runner compatibility: disposable `postgres:16-alpine` container on its own Docker network with alias `db`, tmpfs data, no host ports/volumes, and a runner derived from the original changing only network and `DB_DATABASE=raffles_testing`. Disposable container and network were removed after checks.
- Assets: prior `npm run build` exit 0 (Vite 8.1.0, 10 modules) remains valid; no class/style changes after that build.
- Validation: `openspec validate provisional-admin-navigation --strict` exit 0; `git diff --check` exit 0.
- Responsive/browser inspection: isolated Blade HTML (actual `x-layouts.admin` and navigation partial, fake route/request, built assets served only from /tmp) checked with Chromium via CDP after restoring double-quoted `aria-current="page"`. At 320/375/1280 for Dashboard/Sorteos/Productos: no horizontal overflow, no content overlap (`pt-32` narrow clearance; content top 176 narrow / 96 desktop), navigation fixed at top right after 600px scroll (top 12, bottom 66 unchanged), all three links visible, one active link per route, and keyboard Tab shows a 2px solid focus-visible outline. At 200% text zoom navigation stayed inside the viewport and did not overlap content at 320/375/640/1280; synthetic harness card text overflowed 21px at 320 from its own min-content width, not navigation. Combined 200% text zoom at simulated 160/188 CSS-pixel viewport caused nav links to overflow left (extreme combined zoom beyond single-factor checks).
