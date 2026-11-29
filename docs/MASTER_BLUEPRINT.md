# SunChigoz Enterprise — Master Blueprint v1.0

Status: **Formally approved on 2026-11-29; SCZ-01 complete.** 20/20 specifications, 244 stable decision IDs, zero deferred subsection decisions. This is planning completion, not application completion. SCZ-02A read-only environment inspection authorized; no installation, configuration changes, deployment, live payments or trading authorized at this step. Source: previously delivered local documentation archives and explicit user approval, not a fetched GitHub repository.

## Controlling business and technical baseline
SunChigoz is a solar/renewable energy and related electrical business with an integrated ecommerce storefront (`sunchigoz.com`) and protected management portal (`inv.sunchigoz.com`). Start with one branch and default warehouse; support multiple branches and warehouses. Central catalogue, customer records and company accounting ledger; branch-scoped staff, independently accountable registers, retail/wholesale/bulk pricing and globally unique invoices. Installation, maintenance and after-sales services are within roadmap scope.

Lean Laravel 13 modular monolith, PHP 8.5 (8.4 fallback subject to compatibility), actual MySQL 8.4 InnoDB, Blade + Vue 3/TypeScript, one repository with separately secured entry points. Owner services for writes, typed contracts, single local transaction for critical business operations and durable outbox for post-commit side effects. Local XAMPP isolation; dedicated production Linux VPS and private staging; independent secrets/config; manual promotion. Database RPO 15 min/RTO 4 h targets, tested before operations.

Management requires approved PC credential, employee authentication, mandatory MFA, 8-hour absolute shift/15-minute inactivity lock, role/branch/resource/action enforcement. Six employee roles: Director, Manager, Digiter, Staff, Cashier, Accountant. Sensitive approval separation and append-oriented accountability. No hidden bypass. Exact device feasibility tested in SCZ-03.

Exact product identity, transactional stock movement ledger and reservations, controlled spreadsheet adjustments, moving average per warehouse, serials and optional lots. Grouped purchasing and landed cost allocation, approved corrections rather than duplicate posting. Three selling price tiers; no automatic repricing.

Persistent pending payment tickets permit serving the next customer. Actual required payment confirmation before checkout; explicit approved credit exception only. Confirmed amounts locked, additional amounts independently verified, cashier reversal before eligible edits. Automatic checkout after all confirmations and final validation; no duplicate sale/stock/charge. Paid unsupplied ecommerce orders remain reserved until fulfillment. 80mm thermal/A4 selection and post-commit printing to original configured workstation; printer failure never repeats checkout. Immutable balanced journals, linked customer/supplier subledgers, advances separate from debt/revenue, verified refunds, independent drawer reconciliation. Accounting foundation before real sales.

Public retail prices, guest or verified email-first account, pending order before payment, preorder/pay-at-office before live gateway. Safe dynamic CMS, premium Home/About/Services/Contact shaped/coloured backgrounds, SEO, responsive search/navigation, product media and zoom. Six selectable themes across both portals: White & Blue, Blue & White, Green & White, White & Green, Dark Blue & White, Dark Mode; first colour dominant; management White & Blue and storefront Green & White defaults. Expanded/compact/fully hidden sidebar with safe persistence, mobile drawer, separate sidebar and global permission-aware searches. WCAG 2.2 AA target.

Complete staff solar calculator SCZ-22, public basic after validation. Deterministic calculations, verified compatibility, standard/premium safe configurations, professional review. AI read-only/draft recommendations, scoped data, no autonomous business writes, no AI dependency for core operations. Role dashboards early, forecasts later.

## Detailed specifications (normative)
- [SCZ-01A — Business identity, vision and application scope](foundation/SCZ-01A.md)
- [SCZ-01B — Organizational structure, branches and warehouses](foundation/SCZ-01B.md)
- [SCZ-01C — Business policies and operational rules](foundation/SCZ-01C.md)
- [SCZ-01D — Functional requirements and feature prioritization](foundation/SCZ-01D.md)
- [SCZ-01E — Application architecture and technology stack](foundation/SCZ-01E.md)
- [SCZ-01F — Environment, infrastructure and deployment architecture](foundation/SCZ-01F.md)
- [SCZ-01G — Database architecture and entity relationships](foundation/SCZ-01G.md)
- [SCZ-01H — Module boundaries, dependencies and communication](foundation/SCZ-01H.md)
- [SCZ-01I — Authentication, device authorization and cybersecurity](foundation/SCZ-01I.md)
- [SCZ-01J — Roles, permissions and approval workflows](foundation/SCZ-01J.md)
- [SCZ-01K — Audit trails, data integrity and accountability](foundation/SCZ-01K.md)
- [SCZ-01L — Product catalogue, purchases and pricing](foundation/SCZ-01L.md)
- [SCZ-01M — Stock and inventory management](foundation/SCZ-01M.md)
- [SCZ-01N — POS, customer management and sales operations](foundation/SCZ-01N.md)
- [SCZ-01O — E-commerce, CMS, customer accounts and order management](foundation/SCZ-01O.md)
- [SCZ-01P — Payments, debts, returns, cashier and accounting](foundation/SCZ-01P.md)
- [SCZ-01Q — Solar calculator, AI and analytics](foundation/SCZ-01Q.md)
- [SCZ-01R — UI/UX, branding, responsiveness and accessibility](foundation/SCZ-01R.md)
- [SCZ-01S — Coding standards, naming conventions and teamwork](foundation/SCZ-01S.md)
- [SCZ-01T — Testing, acceptance criteria and final blueprint approval](foundation/SCZ-01T.md)

## Supporting documents
- [Cumulative decision register](DECISIONS.md) — 244 approved entries and supersessions.
- [Functional and non-functional requirements](foundation/SCZ-01D.md) — stable FR/NFR IDs; reconciled against later approvals.
- [Requirements and decision traceability](REQUIREMENTS_TRACEABILITY.md) — ownership, decision groups and acceptance areas.
- [25-phase roadmap and R0–R5 gates](ROADMAP.md).
- [Outstanding implementation settings and evidence](OPEN_SETTINGS.md).
- [Final approval checklist](FINAL_APPROVAL.md).
- [SCZ-02 entry plan (A authorized)](SCZ-02_ENTRY_PLAN.md).
- [Development status](DEVELOPMENT_STATUS.md).

## Precedence and change history
Latest explicit approved DEC governs over earlier proposal language. In particular DEC-227 supersedes DEC-011 and the selectable-count portion of DEC-217; defaults are retained. DEC-165 resolves DEC-103 ordinary checkout rule with explicit authorized credit; no auto-debt. DEC-113 automatic checkout does not override DEC-183 paid unsupplied order fulfillment. DEC-155–164 approve controlled arithmetic stock adjustments, DEC-173–174 settle initial receipt widths/routing, DEC-119–126 settle device/MFA policies, DEC-148 settles landed allocation method; numeric thresholds and feasibility remain open. DEC-189–206 establish finance policy; legal/tax/accounting validation remains a release gate. SCZ-01D updated to remove stale provisional wording; A–C and E–T preserve approved source files (including S/T finalization and earlier amendments). Historical decisions are not erased. The traceability index maps requirement domains to controlling decision groups; precise executable acceptance tests will be authored during implementation.

## Approval boundary
User approval of this consolidated baseline is recorded in FINAL_APPROVAL.md. Begin only with SCZ-02A read-only inspection. Review its findings before mutating work in SCZ-02B or later. No application test results exist. Archive integrity and documentation consistency checks are not evidence of system functionality. Optional scope may be deferred with explicit record; mandatory integrity, security and release controls cannot be waived.
