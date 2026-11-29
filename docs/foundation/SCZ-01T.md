# SCZ-01T — Testing, Acceptance Criteria and Final Blueprint Approval

Status: DRAFT | Version 0.1.0 | Approved baseline DEC-001–228. New decisions require approval. No implementation authorized.

## T.1 Testing strategy
Testing begins SCZ-02, not postponed to SCZ-24. PHPUnit unit/domain tests, actual MySQL 8.4 integration with separate disposable test DB, contract/dependency tests, Vitest component tests, Playwright critical workflows, security and accessibility verification, migration and rollback rehearsals, measured load/recovery tests. Mock external providers in unit tests, simulator and approved sandbox for integration, controlled live verification only at R3 authorization. No live money or production data in CI. Synthetic fixtures and seeded deterministic clock; test concurrency with separate database connections, workers, deliberate retries and crashes. Document test command, environment, commit, result and evidence. No fabricated coverage or tests. All six themes and responsive layouts tested; final logo and tokens separately reviewed in SCZ-05.

## T.2 Mandatory scenario matrix
| Domain | Required acceptance examples |
|---|---|
| Environment | Isolated PHP/MySQL coexistence, trusted local HTTPS, two domains, private paths inaccessible, environment fail-closed, no live calls in test |
| Security | mTLS approved/revoked PC, MFA, 8h absolute/15min inactivity, cookie isolation, direct unauthorized API/search/export/SSE denial, recovery, no last-director lockout |
| Roles | One primary role, scoped exceptions, manager inheritance, cashier cannot checkout, accountant cannot rewrite source, independent approvals |
| Purchases | Multi-supplier receipts, physical total discrepancy, actual received vs billed, landed allocation reconciles, reopen posts deltas only |
| Inventory | Last item sold concurrently, stale absolute count, exact product ID, decimal units, transfers partial receipt, paid reservation expiry, serial/condition custody, valuation reconciles |
| POS/payments | Mixed cash/transfer/card, protected confirmed components, added payment independently confirmed, cashier reversal race, explicit authorized credit, handover, repeated checkout, no final receipt before commit |
| Payment recovery | Duplicate events, wrong amount/account/currency, late or unmatched payment, active attempt revision, crash after verified payment before checkout, no repeated charge, pending refund recovery |
| Finance | Cash tender/change/net, register shortages, debt settlement not sale, advance not revenue, supplier payments, overpayment, immutable journal balance, close-day/period controls, correction without duplicate stock/deposits |
| Returns | Original invoice and serial, quantity cap, inspection, stock condition, replacement delta, credit reduction, no duplicate refunds |
| Commerce | Guest/login/recovery resumes cart, tier/stock/price validation, preorder not sale, paid unsupplied order, secure tracking, authorized fulfillment, CMS XSS/media, SEO and no private index |
| Printing | Auto/override 80mm and A4, original workstation, no interruption to next cart, failure/retry/reprint without new sale, historical invoice |
| Solar/AI | Formula version, units, surge/compatibility, missing specs, qualified validation, grounded answers, prompt injection, access scope, provider failure |
| UX | Six themes, sidebar states/persistence, two searches, date filters, mobile navigation, shaped page backgrounds, keyboard/screen reader, WCAG 2.2 AA target |
| Recovery | Encrypted off-server backup, point-in-time restore, verified RPO 15 min/RTO 4h targets, migration upgrade and code rollback with transactions preserved |

## T.3 Performance and acceptance evidence
Proposed measurement budgets, not existing results: public p75 LCP <=2.5s, INP <=200ms, CLS <=0.1 on representative mobile/network (field measurement once available; lab proxies before launch). Management p95 common indexed reads/search <=1s and internal checkout commit <=2s under agreed representative workload, excluding external provider wait/printing; notification delivery p95 <=3s to connected authorized client after commit under test conditions; show delay and fallback/reconnect. Define dataset, concurrency, network, hardware and measurement protocol in SCZ-24; verify against initial 4vCPU/8GB/100GB planning capacity. No hard promises about external provider latency or public networks. Track errors, queue lag, locks, deadlocks, disk, recovery and resource headroom. No acceptance with unreconciled critical discrepancies. Proposed coverage floor 80% line coverage for changed domain/service code plus explicit branch/edge-case tests for critical paths; coverage is not proof of correctness, review critical scenarios regardless of percentage. Accessibility manual plus automation, no automated-only compliance claim. Security ASVS Level 2 target and higher-risk controls, dependency review and preproduction checks. No critical/high exploitable vulnerabilities or unresolved financial/stock integrity failures at release; document lower risk waivers with owner and expiry.

## T.4 Release gates
R0 foundation: environment, security, module boundaries, CI, data model and core contracts. R1 internal operations: catalogue, purchases, valuation, inventory, POS, manual verification, basic cashier/printing, approved credit and return flows, opening balances, minimum double entry and reconciliation before real sales; qualified accountant validates tax/recognition/posting rules. R2 public preorder/pay-at-office: catalogue, CMS, account, cart, ordering, fulfillment, SEO/accessibility and privacy; no live online payment. R3 verified online payments: provider contracts verified, sandbox and controlled production acceptance, refund/recovery and reconciliation. R4 full finance interfaces, SCZ-22 complete staff solar calculator then basic public after validation, later service/warranty workflows. R5 AI and advanced analytics, scoped tools, privacy and safety evaluation. Tests throughout all phases. Each gate: traceable approved requirements, successful applicable CI, migration/recovery evidence, critical scenario passes, staging smoke, risk register, authorized manual production promotion. Optional features may be deferred explicitly; mandatory gates cannot. Do not treat blueprint completion as application completion.

## T.5 Final blueprint and transition
After S/T decisions, compile final SCZ-01 master index with A–T, cumulative decisions, supersessions, requirements and 25-phase roadmap, open implementation settings (ports, runtime paths, hardware compatibility, printer mappings, exact schema, thresholds, statutory retention/tax, accountant validation, solar professional validation, AI provider, branding). Distinguish approved policies from provisional targets and settings. Verify archive and document links; reconcile conflicting earlier requirements by latest explicit approval; no actual repository state assumed. User must explicitly approve final blueprint and authorize SCZ-02; no production trading authorization from planning alone. SCZ-02 starts with environment preflight and safe isolation, Laravel initialization and CI, not all domain tables at once. Final handover includes separate Git Bash commit commands, consolidated archive and phase entry criteria. No tests performed yet because application not implemented.

## Decisions awaiting approval

| Ref | Topic | Recommended | Alternative |
|---|---|---|---|
| T1 | Test strategy | Automated tests from SCZ-02: unit, actual MySQL integration, contract, frontend, browser, security and accessibility | Same plus independent test environment for each team member |
| T2 | Critical scenarios | Mandatory end-to-end integrity and concurrency/recovery scenarios per module before relevant release | Same plus formal independent acceptance witness when available |
| T3 | Coverage | Provisional 80% changed domain/service line coverage with explicit critical-path tests; no coverage-only acceptance | Risk-based coverage without numeric floor; explicit critical scenario evidence |
| T4 | Performance budgets | Adopt proposed public p75 and management p95 budgets as measured targets; define representative workload and test before release | Define numeric budgets after SCZ-02 baseline measurement; mandatory performance gate remains |
| T5 | Security and accessibility | ASVS Level 2 plus high-risk controls, WCAG 2.2 AA target across six themes, manual and automated checks; block critical/high exploitable issues | Same plus independent penetration and accessibility review before R1/R2 as applicable |
| T6 | Recovery and migrations | Test backup restore, 15-min RPO/4-hour RTO targets, compatible rollback and payment reconciliation before real operations | Same plus recovery drill before every major release |
| T7 | Release gates | R0–R5 gates, mandatory CI/staging checks, manual promotion, no waived critical integrity gates; optional scope explicitly deferred | Same plus independent release approver when team available |
| T8 | Final blueprint approval | Consolidate A–T, register, roadmap, open settings and traceability; explicit user approval before SCZ-02; no coding or live trading implied | Same plus separate formal acceptance record for every phase |

Any decision may be deferred; existing mandatory controls remain binding.
