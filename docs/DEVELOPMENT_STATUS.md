# SunChigoz development status

Phase SCZ-01: COMPLETE and formally approved on 2026-11-29 (20/20 subsections, 244 decisions; 100% of planning, not application implementation). SCZ-02A and SCZ-02B completed and accepted; SCZ-02C technically verified and pushed on 2026-11-30 (6800bfb); manual preview/legacy acceptance confirmation pending. SCZ-02D implementation candidate.

| Subsection | Topic | Status |
|---|---|---|
| SCZ-01A | Business identity and scope | Approved |
| SCZ-01B | Organization, branches and warehouses | Approved |
| SCZ-01C | Business policies and operational rules | Approved |
| SCZ-01D | Functional requirements and feature prioritization | Approved |
| SCZ-01E | Architecture and technology stack | Approved |
| SCZ-01F | Environments and infrastructure | Approved |
| SCZ-01G | Database architecture | Approved |
| SCZ-01H | Module dependencies | Approved |
| SCZ-01I | Authentication and security | Approved |
| SCZ-01J | Roles and permissions | Approved |
| SCZ-01K | Audit and accountability | Approved |
| SCZ-01L | Purchases, catalogue and pricing | Approved |
| SCZ-01M | Stock and inventory | Approved |
| SCZ-01N | POS and sales operations | Approved |
| SCZ-01O | E-commerce and CMS | Approved |
| SCZ-01P | Payments and financial operations | Approved |
| SCZ-01Q | Solar calculator and AI | Approved |
| SCZ-01R | Design and user experience | Approved |
| SCZ-01S | Development standards and teamwork | Approved |
| SCZ-01T | Testing and final approval | Approved |

## SCZ-02 progress (2026-11-30)

| Subsection | Status |
|---|---|
| SCZ-02A | Completed and accepted — environment inspection |
| SCZ-02B | Completed and accepted — isolated runtime and regression evidence |
| SCZ-02C | Technically verified and committed/pushed; manual confirmation pending |
| SCZ-02D | Implementation candidate — local verification required |
| SCZ-02E–I | Pending |

See environment/SCZ-02A_ENVIRONMENT_REPORT.md, environment/SCZ-02A_ISOLATION_PLAN.md and environment/SCZ-02B_COMPLETION.md. All 244 decision rows and 165 requirements preserved. R0 outstanding. Git baseline at time of B verification: clean main at fca49273e628021dfc3dd75bd6bd930c3a0da474, cached origin/main matched. Live remote/protection and this documentation commit not yet evidenced; record actual results separately. No live trading or production deployment authorized.

SCZ-02C evidence: environment/SCZ-02C_INITIALIZATION.md. Feature branch feat/scz-02-environment, commit 6800bfbd47c59af8fd9876068b3e26c36c98e998 pushed, clean worktree reported. See architecture/SCZ-02D_MODULE_FOUNDATION.md and local test evidence when generated.

## SCZ-02D and SCZ-02E/F update (2026-12-03)
SCZ-02D automated checks passed (14 tests, 80 assertions, PHPStan, Pint, audit and 72 security probes); operator authorized E/F. E/F candidate adds isolated local HTTPS entry points and separate database identities; verification and manual acceptance required. See environment/SCZ-02EF_LOCAL_FOUNDATION.md. No R0 acceptance or business trading.

## SCZ-02G/H/I candidate
Frontend and CI implementation candidate; local E/F completion evidence and clean pushed commit required before applying. SCZ-02I acceptance requires local test evidence, manual browser/legacy regression, actual GitHub CI result and operator approval. See architecture/SCZ-02GHI_FOUNDATION.md. R0 outstanding.

## SCZ-03/04 batch 1 candidate (2026-12-03)
Foundation snapshot 9f9bd51ce90ac195231a778ded1f6b85e4b04a42 includes passing local G/H/I evidence. Operator acceptance and reviewed hosted CI are prerequisite; see generated `docs/architecture/SCZ-02_ACCEPTANCE.md` after local gate. New Organization and Identity modules, additive schema and read-only workspace authorization are implementation candidates. See `security/SCZ-03-04_BATCH1.md`. No active management login, device enrollment, MFA issuance, staff mutation UI or completed SCZ-03/04 claim. R0 remains outstanding.

## SCZ-03/04 Batch 2A/2B (2026-12-04)
Operator reported successful Windows TPM/non-exportable key and browser mutual-TLS proof, no-certificate denial, temporary credential cleanup and unchanged legacy/E/F Apache. Batch 2B candidate: initial pending CA-issued device enrollment only; see `security/SCZ-03-04_BATCH2B.md`. No approved devices or employee login, MFA, or authenticated management access yet. All approved decisions and requirements unchanged; R0 outstanding.

## SCZ-03/04 Batch 2C.1 — authentication and device management candidate
Commit 58d24674bb96fe013c59d1ba60220001e70be68e supplied after operator reported local device issuance, browser proof and temporary trust removal. New login, workspace and Director device administration and one-time invitation routes, TOTP fallback verifier, rate limits, device-bound session issuance and additive schema are candidates. No actual Director activation, role grant, CA custody change or Apache mTLS configuration in this slice. See `security/SCZ-03-04_BATCH2C1.md`. No R0 acceptance.

## SCZ-03/04 Batch 2C.2 — username login and activation candidate
Operator requested employee username sign-up/sign-in, not mandatory Gmail/email; customer verified-email requirement is unchanged. Additive migration preserves existing Director contact email. Local username login, one-time Director activation, and dedicated management TLS transport proof are candidates; see `security/SCZ-03-04_BATCH2C2.md`. No live activation until verified transport, offline CA custody, reviewed commit/CI and explicit operator confirmation. R0 outstanding.

## SCZ-03/04 Batch 3A candidate
Staff registration and invitation-based activation, current-branch employee administration, suspension/restoration, and self-service password/TOTP change are candidates against commit 668e2f1. Operator must confirm exposed Director TOTP secret replaced and new login works. New employees receive explicit branch-scoped workspace access only; no business actions. General role/permission editing, lost-factor recovery, WebAuthn, automated certificate provisioning, terminal assignment and multi-PC browser acceptance are outstanding. See `security/SCZ-03-04_BATCH3A.md`. R0 outstanding.

## SCZ-03/04 Batch 3B candidate
Operator reported all Batch 3A local gates passed and pushed commit 18385ea. New scoped role/access administration, personal username and session management candidate. See `security/SCZ-03-04_BATCH3B.md`. Hosted CI, live GUI and remaining authentication/device/recovery requirements outstanding. R0 outstanding.

- SCZ-03/04 consolidated partial closure candidate: branch/terminal registry, cross-branch certificate-bearing invitations, Director-assisted staff recovery and offline lost-authenticator recovery. Local gates, hosted CI and browser acceptance pending. WebAuthn, additional PC certificate provisioning/renewal, full emergency recovery and multi-PC acceptance remain open. SCZ-05 is not formally authorized by this candidate; R0 outstanding.

- SCZ-05A workspace design candidate authorized for overlapping local development. Six approved themes (DEC-227), Vue navigation and current-workspace summaries; SCZ-03/04 and R0 remain open. See architecture/SCZ-05A_WORKSPACE.md.

- SCZ-05B/C and SCZ-03/04 combined candidate: shared management shell, staff row filter, Director lost-password recovery and multi-branch membership. Local gates, hosted CI and browser acceptance pending; WebAuthn, certificate lifecycle and full emergency/multi-PC acceptance remain open. See architecture/SCZ-05BC_MANAGEMENT_AND_SECURITY.md.

- SCZ-05C/D + device lifecycle continuation candidate: operator reports SCZ-05BC and Laravel 13.46.0 security update succeeded. Public six-theme landing, employee table controls, certificate expiry and atomic replacement of another PC, external offline issuance tooling and WebAuthn compatibility preflight. See architecture/SCZ-05CD_DEVICE_SECURITY.md. No R0 or SCZ-03/04/05 formal closure.

- SCZ-06A candidate: central catalogue and master-data foundation; local/CI/browser acceptance pending. SCZ-03/04, SCZ-05 and R0 remain open.

- SCZ-06B candidate: optional automatic codes/SKUs, ordinary catalogue writes using existing MFA session, quick-entry grid and purchase integration requirement. See architecture/SCZ-06B_QUICK_CATALOGUE.md. Local tests/CI/browser acceptance pending; no R0 closure.

- SCZ-06C candidate: visible product entry, optional standard units, audited master renames, independently identified product families, private draft content, and bounded atomic CSV imports. Local/CI/browser acceptance pending. Media, public publication, multiple barcodes, delegation, archive guards and security closure remain open. See architecture/SCZ-06C_ADVANCED_CATALOGUE.md.

- SCZ-06D candidate: private reusable media gallery, product associations and primary image, actual usage/category filters, WebP previews and optional bounded video processing, sectioned catalogue and debounced server search. See architecture/SCZ-06D_MEDIA_GALLERY.md. Public media, production video worker, other-module usage and security closure remain open.

- SCZ-06D final refinement and overlapping SCZ-07A candidate: local image previews, audited rename, Catalogue owner-service writes, supplier registry and draft-only purchase grid. See architecture/SCZ-07A_PURCHASE_DRAFTS.md. Local/CI/browser acceptance pending; receiving, inline product creation, reconciliation, posting and remaining security gates are not closed.

- SCZ-07B.1 candidate: expandable purchase draft grid, exact billed subtotal, bounded rejected form recovery and supplier draft-history filter. The 165-entry living register records unaccepted requirements and the consignment workflow (07B.2/07C) explicitly; no new release gate acceptance, no stock/finance posting. See `docs/architecture/SCZ-07B1_PURCHASE_GRID.md` and `docs/IMPLEMENTATION_TRACKER.md`.

- SCZ-07B.2 candidate: consignment/warehouse selection, nullable invoice references and dates, invoice-level adjustments, versioned edit/cancel and Catalogue-owned inline product creation. Earlier drafts are preserved as standalone; full local/CI/browser acceptance and all posting/security gates remain open. See `docs/architecture/SCZ-07B2_PURCHASE_WORKFLOW.md`.

## SCZ-07C.1 candidate (2026-12-13)
Exact baseline ac9c983; folder-based consignments, name/model/manufacturer matching and specification-aware product creation, four-arrow grid navigation, physical invoice review and shared expense records. No stock, payment, price or accounting posting. 07C.2 receiving/finalization/reopening and 08/09/20 owner workflows remain open; full local/CI/browser acceptance required. See architecture/SCZ-07C1_PURCHASE_REVIEW.md.

## SCZ-07C.2 candidate (2026-12-14)
Exact committed baseline 8771eea. Visible product names with internally selected SKU, immutable physical receiving counts, discrepancy explanations and versioned folder finalization/reopening without posting. Full regression, browser and hosted CI acceptance outstanding. No stock, accounting or pricing changes.

## SCZ-08A candidate (2026-12-14)
Exact baseline b045dcf; theme-aware product/model/brand suggestions, and read-only landed-cost preview for finalized clean folders using net purchase-value weighting. No pricing write, stock posting, accounting posting, allocation persistence, cost-change alert or formal gate closure. Tax, shortages and supplier errors block preview pending reconciliation. See architecture/SCZ-08A_LANDED_PREVIEW.md.

## SCZ-08B candidate (2026-12-14)
Exact baseline c9f2b30. Approved provisional allocation snapshots, supplier quote-change review and central internal price proposals; no live repricing, stock or finance posting. Local/CI/browser acceptance, financial reconciliation, allocation deltas and R0/R1 remain open. See architecture/SCZ-08B_COST_REVIEW.md.

## SCZ-08C candidate (2026-12-14)

Central price publications, Manager proposal delegation, current-cost recheck and branch review counts prepared. Local integration, browser acceptance and hosted CI pending. Effective central prices are not consumed by POS or ecommerce. Branch overrides, quantity eligibility, tax, final inventory floor, discrepancy reconciliation, general Manager role matrix and release gates remain open.
