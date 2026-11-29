# SCZ-01S — Coding Standards, Naming Conventions and Teamwork

Status: APPROVED | Version 1.0.0 | DEC-229–236 approved; no deferred decisions. Final consolidated approval recorded on 2026-11-29; SCZ-02A read-only inspection authorized. See ../FINAL_APPROVAL.md.

## S.1 Development discipline
Lean Laravel 13 / PHP 8.5 (approved 8.4 fallback), MySQL 8.4, Vue 3/TypeScript, Blade, Vite, Composer/npm lockfiles. Implement in SCZ roadmap order subject to documented dependencies and R0–R5 gates. Domain-owned modules, typed contracts, local transaction coordinator, authorized reads and durable outbox. No cross-module writes, mutable ORM sharing, external calls under locks or speculative future tables. Keep simple CRUD simple. Use PSR-4, PSR-12/Laravel Pint, strict types in business code where practical, typed DTOs and exceptions, TypeScript strict mode, ESLint/Prettier, PHPStan/Larastan with explicit reviewed baseline only. No new unexplained suppressions. Confirm package versions/runtime compatibility in SCZ-02. Authoritative decimal math; no floating-point money. Server permission checks and validation, exact IDs, idempotency, immutable histories. Never bypass controls to make tests pass.

## S.2 Naming and layout
PascalCase PHP classes and Vue components; camelCase methods and variables; snake_case DB plural tables and columns, id and related_id foreign keys, descriptive unique/index names; kebab-case routes/slugs, dot-separated named routes and permissions, PascalCase past-tense events. Migrations ordered by timestamp, one coherent change, explicit backfill/rollback plan. Tests named by behavior, no production credentials. Use module Application/Domain/Infrastructure/Http structure only where justified; document contracts and public dependencies in registry. Shared kernel limited to stable generic primitives, no business junk drawer. Use semantic design tokens across six themes (DEC-227), not per-page colours or duplicate markup. Accessibility and all three sidebar states mandatory.

## S.3 Git and collaboration
Existing repository /c/xampp/htdocs/sunchigoz; origin/main reported, remote and protection settings not verified. Preserve planning commit history. After SCZ-01 approval, use short-lived branches `feat/scz-02-environment`, `fix/scz-16-checkout-recovery`, `docs/scz-01t-acceptance`; protect main from unreviewed changes where plan permits, PR with scope, DEC/FR references, risk, tests, screenshots if relevant, migration/rollback notes. Solo developer may use documented self-review and required passing checks; no fabricated approvals. Team review and CODEOWNERS for financial/security critical areas as team grows. No force push to main; signed release tags where practical; squash merges with Conventional Commit titles, retain meaningful history. One-line Git Bash command for each accepted stage/progress package; use explicit paths and clean branch/worktree checks. CI on pull request and main; production promotion remains manual, staging first, same versioned artifact. Do not push credentials, dumps, logs, real customer data, .env, private keys, vendor/node_modules, or generated private files; commit lockfiles, .env.example, migrations and tests. Scan staged changes/dependencies; rotate leaked secrets, do not just delete them.

## S.4 Documentation and change control
Maintain docs/foundation, DECISIONS, DEVELOPMENT_STATUS, module contracts, ADRs, API OpenAPI, schema/migration notes, runbooks, tests and release notes. Decision IDs immutable; supersession records reference old and new decisions (e.g. DEC-227 supersedes DEC-011). One source of current truth per requirement; update affected references. Use issue IDs/SCZ phase for traceability. Change requests identify scope, owner, risks, acceptance, dependent modules and data compatibility; preserve existing working logic unless required, test impacted workflows. Handover includes changed paths, summary, tests run and results, unresolved items, one-line Git command, deployment/restore instructions where appropriate. Do not claim tests or Git pushes not executed. Stage archives incremental and ordered; review independently edited files before extraction. No code generation until explicit final blueprint approval; no software install until SCZ-02 approved task.

## S.5 CI and reviews
PHP lint/format/static analysis, unit and MySQL integration tests; TypeScript type checks/lint/unit, build, Playwright smoke/regression and accessibility checks as applicable; dependency audits, secret scanning, architecture boundary and contract tests. CI isolated from live money and production secrets. Pin reproducible runtime and actions versions; least-privilege CI tokens; artifacts not include secret data. Mandatory checks fail closed; risk-accepted noncritical findings documented with owner/expiry, never waive critical financial/security gates. Feature flags default off for incomplete features. Release notes and version tags (SemVer) identify deployed artifacts and migrations. Do not assume GitHub plan supports every protection feature; verify and use equivalent documented local/CI controls until available.

## Approved decisions

| Ref | Decision | Approved policy |
|---|---|---|
| S1 | DEC-229 | PSR-4/PSR-12, Laravel Pint, typed PHP business code, strict TypeScript, ESLint/Prettier and static analysis from foundation |
| S2 | DEC-230 | Consistent naming, lean domain modules, documented contracts and no speculative abstractions |
| S3 | DEC-231 | Short-lived feature/fix/docs branches after blueprint; protected main where supported, PR and passing CI; solo self-review documented |
| S4 | DEC-232 | Conventional Commits, meaningful stage commits, SemVer release tags and reproducible versioned artifacts |
| S5 | DEC-233 | Scope/risk/test checklist, independent review for high-risk changes when team available; documented solo review with no bypass of mandatory gates |
| S6 | DEC-234 | Commit lockfiles and examples, exclude secrets/data/generated dependencies; scans and least-privilege CI |
| S7 | DEC-235 | Stable DEC/FR IDs, ADRs, module contracts, migration/runbook/release notes; explicit impact and regression checks |
| S8 | DEC-236 | Separate stage packages and one-line Git commands, evidence of actual tests, scoped changes, deployment/rollback notes when applicable |

No deferred decisions. Implementation evidence is not yet available.
