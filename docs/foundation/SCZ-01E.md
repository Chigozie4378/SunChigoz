# SCZ-01E — Application architecture and technology stack

Status: DRAFT / pending approval | Version 0.1.0 | Approved baseline DEC-001–066

## E.1 Architecture proposal
A modular monolith in one Git repository, one logical transactional business database, two independently secured web entry points (sunchigoz.com and inv.sunchigoz.com). Separate route groups, session namespaces/cookies, authentication guards and authorization middleware; only public document roots exposed. Public requests cannot reach staff routes or private data. Trusted configured hostnames, not arbitrary Host input, determine routing; installation-specific environment determines configuration. Modules communicate through explicit service contracts; no uncontrolled cross-module writes. Separate processes for queues and scheduled jobs, not separate business microservices. Single deployable application initially; public and management entry points can be isolated into separate runtime pools as needed. SCZ-01F/I/H finalize topology and security boundaries.

## E.2 Framework and runtime candidates
Recommended: lean Laravel 13 application organized into SunChigoz domain modules (Mini Laravel style without rebuilding security primitives). Alternative: custom Mini Laravel MVC using maintained Composer libraries for routing, container, validation, sessions, CSRF, templating, migrations and jobs; additional maintenance/security review required. Decision pending, not a switch already made. No framework code written. PHP 8.5 latest supported patch preferred, PHP 8.4 supported fallback. Laravel 13 requires PHP >=8.3. PHP 8.2 security support ends 2026-12-31. XAMPP Nov 20 2026 release advertises PHP 8.3.37/8.4.28/8.5.13 and MariaDB 10.11.19. Do not upgrade the user's existing XAMPP in place until backup and compatibility checks. Node.js 24 LTS proposed for Vite builds; confirm dependency compatibility and actual local versions in F. Use Composer and npm lockfiles; no unpinned production dependencies; automated dependency audits.

Database: choose MySQL 8.4 LTS (recommended if literal MySQL requirement) installed alongside XAMPP's Apache/PHP, or MariaDB LTS in both environments (simpler XAMPP path). They are not identical engines; use same selected engine and compatible versions across dev/staging/prod. If MariaDB, candidate 10.11 bundled for local with matching supported production and upgrade plan; newer supported LTS also possible with separate installation. InnoDB, utf8mb4, strict SQL, migrations, foreign keys, prepared parameter binding; ORM/query builder for routine access, explicit queries/locks for critical operations. No floats for money. Store currency and monetary precision/rounding policy; tax/cost precision finalized in G/L/P. UTC timestamps plus distinct business/accounting dates.

## E.3 Frontend
Public server-rendered HTML templates (Blade if Laravel, escaped templates otherwise), Vue 3 + TypeScript for interactive islands (cart, search, media). Management: server-routed shell with Vue 3 + TypeScript components; optional integrated SPA navigation later if needed, no separate public SPA. Tailwind CSS and design tokens for 3 approved themes; no AdminLTE dependency. Pinia only for shared interactive state, Vite assets with hashed builds, Lucide icons, accessible shared calendar (Flatpickr candidate), ECharts dashboards. Backend remains authority for money, eligibility, stock and permissions. Use same-origin JSON endpoints and CSRF protection for session-authenticated writes. Ensure responsive/keyboard accessible UI; verify libraries and theme details in R.

## E.4 Proposed structure (illustrative only)
```
app/                 # framework glue, shared infrastructure
modules/             # domain code, e.g. Inventory, Sales, Payments
  Inventory/
    Application/     # use cases and service contracts
    Domain/          # entities, value objects, invariants
    Infrastructure/  # persistence and external adapters
    Http/            # controllers, requests, policies, routes
config/              # non-secret defaults and bindings
database/            # migrations, seeders, fixtures
resources/           # public and management views, Vue, styles
routes/              # public, management, API and webhook route groups
public/              # web-facing entry/assets only; host restrictions
storage/             # private data/logs/cache; controlled media serving
tests/               # unit, integration, browser and security tests
docs/                # approved blueprint and decisions
scripts/             # deploy, checks, backups
```
Exact convention depends on framework decision. Avoid boilerplate layers for simple CRUD; explicit boundaries for critical finance/stock logic. Controllers delegate; application use cases coordinate transactions, domain rules protect invariants, infrastructure implements persistence and external adapters. No SQL in views or direct cross-domain table writes by controllers. PSR-4 namespaces and PSR-12 style proposed; exact standards in S.

## E.5 Critical workflow, events and queues
Use a local DB transaction for inventory changes, sale snapshot, confirmed local payment allocation, journal postings and outbox record when these form one operation. External payment calls cannot be included atomically; use durable attempts, unique idempotency keys, verified provider events, retries, recovery and reconciliation. Lock affected rows in deterministic order, check available stock and authorization server-side, roll back on error. Never hold locks during provider/network calls. Publish notifications/print/email via transactional outbox after commit; durable job IDs, retries/backoff, dead-letter handling and idempotent consumers. Start with database-backed queue and scheduler, optional Redis when load warrants. SSE with authenticated same-origin stream, reconnect/cursor recovery and periodic polling fallback; durable notifications stored in DB, not solely browser beep. Test PHP worker consumption and SSE proxy buffering before rollout. No asynchronous operation may change committed sale quantities a second time.

## E.6 API, search, files, print and AI
Same-origin REST-style JSON API for interactive modules; version external/integration endpoints (/api/v1), stable error envelope, validation, pagination and authorization per resource, CSRF for browser writes; signed webhooks and independent credentials for external integrations. OpenAPI for stable contracts. Staff global search starts with indexed exact/prefix/full-text as appropriate; permission/branch filtering before returning results/snippets/counts; sidebar search uses authorized menu only. Private storage outside web root; authorized download, sanitized uploads, controlled public product images/videos, thumbnails and background handling; storage abstraction for future object storage. Print: shared immutable invoice data with thermal/A4 renderers; selection before checkout, print after commit; browser print fallback, optional authenticated local agent with printer allowlist and job IDs; no arbitrary shell commands from browser. Agent implementation/hardware pending N/I/F. AI: provider adapter interface, permission-aware read tools, redacted data and audited requests; no autonomous financial/stock changes; deterministic financial and solar rules authoritative. AI optional, failures must not block core business.

## E.7 Technical quality and environment
Use PHP unit/integration tests (PHPUnit), PHPStan static analysis, frontend Vitest and Playwright, ESLint/Prettier and framework-compatible formatter. Test with production-equivalent DB, not only SQLite; concurrency and payment recovery tests. Local XAMPP Apache and production Linux Nginx/PHP-FPM proposed, independent secrets, staging database separate; only public document roots exposed. Git private monorepo, actual one-line Bash commands and lock files, CI checks and reviewed releases; detailed branch policy S. No new application code until SCZ-01T acceptance.

## E.8 Decisions pending (recommended first)
1. Backend: lean actual Laravel 13 with modular Mini Laravel style / custom Mini Laravel MVC with maintained libraries.
2. PHP: supported PHP 8.5 (8.4 fallback if compatibility requires) / PHP 8.4 baseline.
3. Database: actual MySQL 8.4 LTS in all environments / supported MariaDB LTS in all environments (XAMPP-compatible).
4. Frontend: server-rendered storefront plus Vue 3/TypeScript; server-routed management shell plus Vue components / server-rendered storefront plus dedicated management Vue SPA.
5. Organization: single modular monolith, one repo and two separately secured entry points / separate applications sharing packages.
6. Data access: ORM/query builder with explicit transactional queries for critical operations / repository-based PDO SQL only (maintained helpers).
7. Background work: DB queue + durable outbox, add Redis as needed / Redis from day one (durable DB outbox retained).
8. Notifications: authenticated SSE with polling fallback / polling initially with SSE later.
9. Printing: browser fallback and optional authenticated local print agent / browser printing only initially.
10. Development environment: keep XAMPP using separate supported runtimes/DB as required / Docker-based local environment with documented Windows setup.
11. API: same-origin JSON, versioned external API and documented contracts / fully API-first separately deployed frontend and backend.
12. Quality: automated tests, static analysis, linting and CI required / same controls introduced incrementally before any production release.

Pending exact versions, hardware, implementation and acceptance conditions; no decisions beyond DEC-066 approved yet.

## Reference documentation checked 2026-11-28
- PHP supported versions: https://www.php.net/supported-versions.php
- Laravel 13 release notes: https://laravel.com/framework/docs/13.x/releases
- Apache Friends Nov 20 release: https://www.apachefriends.org/blog/new_xampp_20261120.html
- Vite: https://vite.dev/guide/
- Node releases: https://nodejs.org/en/about/previous-releases
- MySQL LTS: https://dev.mysql.com/doc/refman/8.4/en/mysql-releases.html
- MariaDB maintenance: https://mariadb.org/about/
