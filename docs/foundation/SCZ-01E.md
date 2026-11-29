# SCZ-01E — Application architecture and technology stack

Status: APPROVED | Version 1.0 | Approved decisions DEC-067–078; prior baseline DEC-001–066

## E.1 Approved architecture
A modular monolith in one Git repository, one logical transactional business database, two independently secured web entry points (sunchigoz.com and inv.sunchigoz.com). Separate route groups, session namespaces/cookies, authentication guards and authorization middleware; only public document roots exposed. Public requests cannot reach staff routes or private data. Trusted configured hostnames, not arbitrary Host input, determine routing; installation-specific environment determines configuration. Modules communicate through explicit service contracts; no uncontrolled cross-module writes. Separate processes for queues and scheduled jobs, not separate business microservices. Single deployable application initially; public and management entry points can be isolated into separate runtime pools as needed. SCZ-01F/I/H finalize topology and security boundaries.

## E.2 Approved framework, runtime and database
Lean actual Laravel 13, organized into SunChigoz domain modules in Mini Laravel style. PHP 8.5 baseline with PHP 8.4 fallback where compatibility requires; use a supported patch and test the actual runtime in CI and deployments. Laravel 13 requires PHP 8.3 or higher. Retain XAMPP with a separate supported PHP runtime as necessary; do not upgrade existing projects in place without compatibility and recovery checks. Composer and npm lockfiles required. Node.js 24 LTS remains the proposed frontend build runtime; supporting package versions will be resolved and locked in SCZ-02.

MySQL 8.4 LTS across development, CI, staging and production; XAMPP's MariaDB is not the SunChigoz database. Use InnoDB, utf8mb4, strict SQL, migrations, foreign keys and prepared parameter binding. Laravel ORM/query builder for ordinary persistence, explicit transactions and locks for critical operations. No floats for money. Store currency and monetary precision/rounding policy; tax/cost precision finalized in G/L/P. UTC timestamps plus distinct business/accounting dates. Separate database credentials and data for each environment.

## E.3 Frontend
Public server-rendered Blade HTML templates, Vue 3 + TypeScript for interactive islands (cart, search, media). Management: server-routed shell with Vue 3 + TypeScript components; optional integrated SPA navigation later if needed, no separate public SPA. Tailwind CSS and design tokens for 3 approved themes; no AdminLTE dependency. Pinia only for shared interactive state, Vite assets with hashed builds, Lucide icons, accessible shared calendar (Flatpickr candidate), ECharts dashboards. Backend remains authority for money, eligibility, stock and permissions. Use same-origin JSON endpoints and CSRF protection for session-authenticated writes. Ensure responsive/keyboard accessible UI; verify libraries and theme details in R.

## E.4 Proposed folder structure (illustrative only)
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
Exact Laravel module registration and namespace conventions will be finalized in SCZ-01H/S and SCZ-02. Avoid boilerplate layers for simple CRUD; explicit boundaries for critical finance/stock logic. Controllers delegate; application use cases coordinate transactions, domain rules protect invariants, infrastructure implements persistence and external adapters. No SQL in views or direct cross-domain table writes by controllers. PSR-4 namespaces and PSR-12 style proposed; exact standards in S.

## E.5 Critical workflow, events and queues
Use a local DB transaction for inventory changes, sale snapshot, confirmed local payment allocation, journal postings and outbox record when these form one operation. External payment calls cannot be included atomically; use durable attempts, unique idempotency keys, verified provider events, retries, recovery and reconciliation. Lock affected rows in deterministic order, check available stock and authorization server-side, roll back on error. Never hold locks during provider/network calls. Publish notifications/print/email via transactional outbox after commit; durable job IDs, retries/backoff, dead-letter handling and idempotent consumers. Start with database-backed queue and scheduler, optional Redis when load warrants. SSE with authenticated same-origin stream, reconnect/cursor recovery and periodic polling fallback; durable notifications stored in DB, not solely browser beep. Test PHP worker consumption and SSE proxy buffering before rollout. No asynchronous operation may change committed sale quantities a second time.

## E.6 API, search, files, print and AI
Same-origin REST-style JSON API for interactive modules; version external/integration endpoints (/api/v1), stable error envelope, validation, pagination and authorization per resource, CSRF for browser writes; signed webhooks and independent credentials for external integrations. OpenAPI for stable contracts. Staff global search starts with indexed exact/prefix/full-text as appropriate; permission/branch filtering before returning results/snippets/counts; sidebar search uses authorized menu only. Private storage outside web root; authorized download, sanitized uploads, controlled public product images/videos, thumbnails and background handling; storage abstraction for future object storage. Print: shared immutable invoice data with thermal/A4 renderers; selection before checkout, print after commit; browser print fallback, optional authenticated local agent with printer allowlist and job IDs; no arbitrary shell commands from browser. Agent implementation/hardware pending N/I/F. AI: provider adapter interface, permission-aware read tools, redacted data and audited requests; no autonomous financial/stock changes; deterministic financial and solar rules authoritative. AI optional, failures must not block core business.

## E.7 Technical quality and environment
Use PHP unit/integration tests (PHPUnit), PHPStan static analysis, frontend Vitest and Playwright, ESLint/Prettier and Laravel Pint formatter. Test with production-equivalent DB, not only SQLite; concurrency and payment recovery tests. Local XAMPP Apache and production Linux Nginx/PHP-FPM proposed, independent secrets, staging database separate; only public document roots exposed. Git private monorepo, actual one-line Bash commands and lock files, CI checks and reviewed releases; detailed branch policy S. No new application code until SCZ-01T acceptance.

## E.8 Approved decision references

- DEC-067: Lean actual Laravel 13 with modular Mini Laravel style.
- DEC-068: PHP 8.5 with PHP 8.4 fallback if compatibility requires.
- DEC-069: MySQL 8.4 LTS across all environments.
- DEC-070: ORM and query builder with explicit transactional queries for critical operations.
- DEC-071: Single modular monolith, one repository and two separately secured entry points.
- DEC-072: Server-rendered storefront plus Vue 3 and TypeScript; server-routed management shell with Vue components.
- DEC-073: Same-origin JSON, versioned external API and documented contracts.
- DEC-074: Database queue and durable outbox initially; add Redis when needed.
- DEC-075: Authenticated Server-Sent Events with polling fallback.
- DEC-076: Browser printing fallback and optional authenticated local print agent.
- DEC-077: Keep XAMPP using separate supported runtimes and database as required.
- DEC-078: Automated tests, static analysis, linting and CI required from the foundation.

All twelve decisions are approved. Supporting library choices (Tailwind, Vite, Pinia, ECharts, Lucide, date picker, PHPStan/Larastan, PHPUnit, Vitest, Playwright, ESLint, Prettier, Pint, GitHub Actions, OpenAPI) remain recommended implementation choices; lock compatible versions during SCZ-02. Exact hardware, runtime patch versions, physical hosting topology, print routing, security and recovery controls remain subject to F/I/N/S/T. No implementation authorized before blueprint approval.

## Reference documentation checked 2026-11-28
- PHP supported versions: https://www.php.net/supported-versions.php
- Laravel 13 release notes: https://laravel.com/framework/docs/13.x/releases
- Apache Friends Nov 20 release: https://www.apachefriends.org/blog/new_xampp_20261120.html
- Vite: https://vite.dev/guide/
- Node releases: https://nodejs.org/en/about/previous-releases
- MySQL LTS: https://dev.mysql.com/doc/refman/8.4/en/mysql-releases.html
- MariaDB maintenance: https://mariadb.org/about/
