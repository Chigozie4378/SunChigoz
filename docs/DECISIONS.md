# SunChigoz cumulative decision register

Status: SCZ-01A–T subsection decisions approved; final consolidated approval recorded on 2026-11-29. IDs are stable and must not be reused. Historical rows retained; latest explicit supersession governs. Conversation-derived baseline; GitHub repository not independently verified.

| ID | Subsection | Approved decision |
|---|---|---|
| DEC-001 | A | Application exclusive to SunChigoz, with room for expansion. |
| DEC-002 | A | Start with one branch; support multiple branches later. |
| DEC-003 | A | Product sales, installation and maintenance. |
| DEC-004 | A | Retail, wholesale and bulk customers. |
| DEC-005 | A | Solar, renewable energy and related electrical products. |
| DEC-006 | A | Office pickup, delivery and on-site installation. |
| DEC-007 | A | Full integrated accounting system. |
| DEC-008 | A | Warranty, serial numbers and repairs in future development. |
| DEC-009 | A | Customer-facing and internal AI. |
| DEC-010 | A | Premium modern clean-energy technology appearance. |
| DEC-011 | A | White & Blue, Dark, and Green & White appearance modes. |
| DEC-012 | A | Custom modern management sidebar, fully collapsible. |
| DEC-013 | A | Sidebar-specific menu link search. |
| DEC-014 | A | Separate global application search in navbar. |
| DEC-015 | A | Persistent sidebar state, including after logout. |
| DEC-016 | B | One or more warehouses per branch. |
| DEC-017 | B | Initial main branch and default warehouse. |
| DEC-018 | B | One centralized product catalogue. |
| DEC-019 | B | Central prices with director-approved branch overrides. |
| DEC-020 | B | Centralized customers and company-wide debt accounts. |
| DEC-021 | B | Employee branch assignments authorized by director. |
| DEC-022 | B | Managers restricted to one or more director-assigned branches. |
| DEC-023 | B | Authorized stock dispatch and receiving confirmation; inter-branch approval. |
| DEC-024 | B | Designated online-eligible warehouses. |
| DEC-025 | B | Automatic fulfillment recommendation with authorized manual override. |
| DEC-026 | B | One company ledger with branch-level reporting. |
| DEC-027 | B | Centralized and authorized branch-level purchasing. |
| DEC-028 | B | Multiple independently accountable cash registers per branch. |
| DEC-029 | B | Globally unique company-wide invoice sequence. |
| DEC-030 | B | Director-only branch administration; optional warehouse delegation. |
| DEC-031 | B | GitHub version control throughout all development stages. |
| DEC-032 | C | Automatic daily opening with controlled closing and reconciliation. |
| DEC-033 | C | Lock closed days; authorized corrections through audited adjustments. |
| DEC-034 | C | E-commerce operates 24/7; fulfillment follows configurable business hours. |
| DEC-035 | C | Configurable tax engine with product and service-specific rules. |
| DEC-036 | C | Tax-inclusive customer prices by default, with configurable invoice breakdown. |
| DEC-037 | C | Registered customer tiers plus configurable quantity-based eligibility. |
| DEC-038 | C | Negotiated discounts within configurable limits; higher discounts require approval. |
| DEC-039 | C | Below-cost sales blocked by default; exceptional director approval required. |
| DEC-040 | C | Credit sales restricted to identifiable customers with approved credit eligibility. |
| DEC-041 | C | Configurable customer credit limits with exceptional approval. |
| DEC-042 | C | Partial and full debt settlement with repayment history. |
| DEC-043 | C | Traceable customer deposits separate from debts. |
| DEC-044 | C | Quotations with configurable validity and approved price revisions. |
| DEC-045 | C | Draft sales do not reserve stock by default; authorized explicit reservation supported. |
| DEC-046 | C | Unpaid preorders use configurable temporary reservations with expiry and authorized extension. |
| DEC-047 | C | Reserve goods on verified online payment; deduct physical stock on fulfillment. |
| DEC-048 | C | Configurable delivery zones, fixed rates and manual quotations. |
| DEC-049 | C | Separate installation equipment, materials, labour and transportation charges. |
| DEC-050 | C | Configurable installation deposits, milestone payments and final balances. |
| DEC-051 | C | Product-specific warranties with serial number tracking where applicable. |
| DEC-052 | C | Returned goods available for resale only after inspection and authorized acceptance. |
| DEC-053 | C | Refund via original payment method where practical, with authorized alternatives. |
| DEC-054 | C | Central configurable approval workflows with amount and permission limits. |
| DEC-055 | C | Director-only business settings, with explicitly delegated low-risk settings. |
| DEC-056 | C | Provide one-line Git Bash commands for each development stage and progress update, using actual files. |
| DEC-057 | D | Internal inventory and POS as first operational release. |
| DEC-058 | D | Public preorder and pay at office before live payment integration. |
| DEC-059 | D | Core double-entry accounting and reconciliation before real sales; full interface later. |
| DEC-060 | D | Complete staff solar calculator during SCZ-22, not in early POS development. |
| DEC-061 | D | Staff calculator first, basic public calculator later. |
| DEC-062 | D | Basic serial and warranty records early; full installation and maintenance management later. |
| DEC-063 | D | Mandatory production acceptance gates; optional features can be deferred. |
| DEC-064 | D | Collect customer details and create pending order before online payment. |
| DEC-065 | D | Thermal receipts for small purchases and A4 sales invoices for large purchases. |
| DEC-066 | D | Automatic receipt format selection with manual override before checkout. |
| DEC-067 | E | Lean actual Laravel 13 with modular Mini Laravel style. |
| DEC-068 | E | PHP 8.5 with PHP 8.4 fallback if compatibility requires. |
| DEC-069 | E | MySQL 8.4 LTS across all environments. |
| DEC-070 | E | ORM and query builder with explicit transactional queries for critical operations. |
| DEC-071 | E | Single modular monolith, one repository and two separately secured entry points. |
| DEC-072 | E | Server-rendered storefront plus Vue 3 and TypeScript; server-routed management shell with Vue components. |
| DEC-073 | E | Same-origin JSON, versioned external API and documented contracts. |
| DEC-074 | E | Database queue and durable outbox initially; add Redis when needed. |
| DEC-075 | E | Authenticated Server-Sent Events with polling fallback. |
| DEC-076 | E | Browser printing fallback and optional authenticated local print agent. |
| DEC-077 | E | Keep XAMPP using separate supported runtimes and database as required. |
| DEC-078 | E | Automated tests, static analysis, linting and CI required from the foundation. |
| DEC-079 | F | Preserve current XAMPP; isolated PHP 8.5 runtime or separate XAMPP instance if required. |
| DEC-080 | F | Separate MySQL 8.4 Windows service on unused loopback port; leave MariaDB untouched. |
| DEC-081 | F | sunchigoz.test and inv.sunchigoz.test with trusted local HTTPS. |
| DEC-082 | F | Independent installation .env or server configuration; one shared source tree; fail closed. |
| DEC-083 | F | Dedicated Linux VPS with Nginx and PHP-FPM. |
| DEC-084 | F | Separate private staging VPS. |
| DEC-085 | F | CI-tested versioned artifact, staging first and manual production promotion. |
| DEC-086 | F | Supervised database queue, scheduler and outbox with SSE capacity testing. |
| DEC-087 | F | Encrypted daily backups plus off-server transaction logs; proposed DB RPO 15 minutes and RTO 4 hours; restore drills. |
| DEC-088 | F | Local mail catcher, staging allowlist and payment sandbox; live integrations production only. |
| DEC-089 | F | SSH keys, named administrators, least privilege, TLS, private database and monitoring. |
| DEC-090 | F | Plan for 4 vCPU, 8 GB RAM and 100 GB storage; adjust from measured workload. |
| DEC-091 | G | BIGINT internal primary keys with opaque public identifiers where exposed. |
| DEC-092 | G | DECIMAL(19,2) posted money and DECIMAL(19,6) intermediate unit values with deterministic rounding. |
| DEC-093 | G | Decimal base units for divisible products and whole quantities for discrete products. |
| DEC-094 | G | Append-oriented stock movement ledger, transactionally maintained balances and separate reservations. |
| DEC-095 | G | Moving weighted average per product and warehouse for interchangeable goods; specific identification where required. |
| DEC-096 | G | Serial number tracking where required, with optional batch and lot support. |
| DEC-097 | G | Separate orders and fulfillment records with one unified sales ledger; accommodate future partial fulfillment structurally. |
| DEC-098 | G | Independent payments, attempts, allocations and refunds with unique provider, event and idempotency keys. |
| DEC-099 | G | Immutable balanced journals with linked customer and supplier subledgers and reconciled balances. |
| DEC-100 | G | Immutable posted documents and snapshots, audited reversals, archive referenced master records. |
| DEC-101 | G | Controlled file storage with database metadata and provision for future object storage. |
| DEC-102 | G | Phased migrations by domain, no speculative future tables, constraints and tests from the first migration. |
| DEC-103 | G | No ordinary payment-required checkout or final receipt until all required payment components are confirmed in manual or gateway mode; reconcile with previously approved credit policy before implementation. |
| DEC-104 | G | Manual cash and bank transfer require cashier confirmation on the cashier workspace; manual transfer requires customer/payer name and last four reference digits before checkout. |
| DEC-105 | G | Persist pending payment tickets and allow staff to serve other customers and resume tickets without losing payment state. |
| DEC-106 | G | Update pending payment: confirmed amounts cannot be reduced or changed; additional amounts may be requested and confirmed separately; unconfirmed components can be changed subject to validation. |
| DEC-107 | G | Cashier must reverse the applicable confirmation before a confirmed manual payment becomes unconfirmed and editable; retain history and distinguish verification reversal from refund or actual movement of money. |

| DEC-108 | H | Explicit domain-owned modules in one Laravel monolith with lightweight shared kernel. |
| DEC-109 | H | Use owner services for writes; allow controlled cross-domain read projections. |
| DEC-110 | H | Typed DTOs, value objects and explicit service methods; no shared mutable ORM models. |
| DEC-111 | H | Workflow coordinator with participants in one local database transaction; no independent commits or external network calls under locks. |
| DEC-112 | H | Synchronous critical postings and durable outbox for post-commit side effects with idempotent consumers. |
| DEC-113 | H | Automatically finalize checkout after all required confirmations and successful final validation; failed validation remains pending. |
| DEC-114 | H | Cashier owns drawer and confirmation workflow; Payments owns payment state and receipts; Accounting owns journals. |
| DEC-115 | H | Authorized read services and purpose-built projections when justified; all filtered by scope. |
| DEC-116 | H | Provider-specific adapters behind normalized contracts where appropriate. |
| DEC-117 | H | Module registry, dependency tests, contract tests and CI enforcement from the foundation. |
| DEC-118 | H | Batch two or more related blueprint subsections where practical; retain separate downloadable packages, decision references and Git commits. |

| DEC-119 | I | Managed per-PC mTLS certificate with non-exportable TPM-backed key where available, feasibility testing and fail-closed alternatives. |
| DEC-120 | I | Director-only approval and revocation, one-time enrollment and branch/terminal assignment. |
| DEC-121 | I | Mandatory MFA for every employee; WebAuthn preferred with controlled TOTP fallback. |
| DEC-122 | I | 8-hour absolute shift, 15-minute inactivity lock, no remember-me. |
| DEC-123 | I | Verified customer email, secure recovery, optional MFA and risk-based additional verification. |
| DEC-124 | I | Authorized company PCs only; no routine remote or personal-device bypass. |
| DEC-125 | I | Audited director-controlled recovery, protected offline credentials and documented emergency procedure. |
| DEC-126 | I | OWASP ASVS Level 2 target plus higher-risk controls, automated tests and pre-production review. |

| DEC-127 | J | One primary role with narrowly scoped director-granted permission exceptions. |
| DEC-128 | J | Manager inherits eligible Staff and Digiter permissions only, restricted to assigned branches. |
| DEC-129 | J | Director controls page, action, field and branch permissions; protected non-delegable actions. |
| DEC-130 | J | Staff own completed sales and assigned pending tickets/orders within authorized scope. |
| DEC-131 | J | Cashier confirms and reverses eligible manual payments, manages assigned registers and creates drafts; no independent POS checkout. |
| DEC-132 | J | Separate requester and approver for sensitive operations, with documented single-director exceptions where permitted, fresh MFA and audit. |
| DEC-133 | J | Accountant has scoped financial access and authorized accounting operations; never rewrites source sales, stock or payments. |
| DEC-134 | J | Immediate authorization revalidation, appropriate session revocation, fresh MFA, audit and last-director protection. |

| DEC-135 | K | All material business and security changes, selected sensitive reads and exports, separate technical logs. |
| DEC-136 | K | Atomic mandatory business audit, separately persisted failed security events, fail closed for high-risk writes. |
| DEC-137 | K | Append-only permissions, off-server encrypted archive and independently anchored checkpoints. |
| DEC-138 | K | Linked adjustments and reversals, preserve originals and closed period controls. |
| DEC-139 | K | Scheduled and on-demand checks with exception queue; no silent auto-repair. |
| DEC-140 | K | Director oversight, accountant financial scope and delegated manager operational scope; audit views and exports. |
| DEC-141 | K | Class-based retention, provisional 12-month security and 90-day technical logs; verify statutory retention and support legal holds. |
| DEC-142 | K | Persistent severity-based alerts, assigned resolution, deduplication and escalation. |

| DEC-143 | L | Unique SKU, independently stocked variants, optional barcodes and duplicate warnings with reviewed exceptions. |
| DEC-144 | L | Base unit and purchase/sale conversions, whole or decimal quantities by product, historical snapshots. |
| DEC-145 | L | Manager and director manage operational product master; Digiter manages public content, media, brands and categories under permissions. |
| DEC-146 | L | Verify physical total, recheck, record supplier-error reason and flag; separately track billed, received and agreed amounts and resolve financial posting. |
| DEC-147 | L | Capture actual quantities, damaged or short goods and receiving location separately from invoice. |
| DEC-148 | L | Net purchase-value default, direct item allocation and approved weight, volume or quantity alternatives. |
| DEC-149 | L | Manager appends omitted receipts only; preserve originals, version allocations and post controlled deltas. |
| DEC-150 | L | Flag comparable supplier cost increases and decreases, separately report landed and average costs; persistent review queue; no automatic repricing. |
| DEC-151 | L | Director sets three tiers, delegated manager permissions, approved branch overrides and effective-dated history; optional price suggestions only. |
| DEC-152 | L | Best eligible tier under explicit quantity rules, no discount stacking by default, approval limits and below-cost floor. |
| DEC-153 | L | Credit purchases, partial and full supplier settlements and advance payments with linked supplier ledger; detailed P controls pending. |
| DEC-154 | L | Category-specific validated technical attributes, unit conversions, early serial and warranty flags, optional batch/lot tracking. |
| DEC-155 | M | Spreadsheet-style table with controlled explicit adjustments and stock trace. |
| DEC-156 | M | Absolute count plus safe arithmetic delta with preview, reason and stale-version safeguards. |
| DEC-157 | M | Scoped count sessions with movement reconciliation, recount and approval. |
| DEC-158 | M | Temporary allocation at payment initiation; protect confirmed/part-paid tickets and revalidate before expiry. |
| DEC-159 | M | Configurable per channel with safe payment-state checks and authorized extensions. |
| DEC-160 | M | Approve inter-branch; dispatch and actual receiving confirmation, partial receipts and discrepancy queue. |
| DEC-161 | M | Moving average per warehouse, carry transfer value, specific identification where required and controlled cost deltas. |
| DEC-162 | M | Capture required serials at receipt and supply, track custody and quarantine with optional lot. |
| DEC-163 | M | Authorized requests, configurable thresholds, audit and accounting; import with preview and idempotency. |
| DEC-164 | M | Per-warehouse low-stock thresholds and persistent alerts; designated online stock only. |
| DEC-165 | N | Explicit approved credit exception, confirmed paid portion and approved receivable; no automatic unpaid checkout. |
| DEC-166 | N | Anonymous fully paid immediate walk-in only; identifiable customer for credit, advances, delivery, warranty and orders. |
| DEC-167 | N | Original staff or authorized assigned colleague, history preserved. |
| DEC-168 | N | Director selects mode for new attempts, preserve existing attempts and verification; cash cashier confirmation in both. |
| DEC-169 | N | Cashier or expressly authorized independent verifier checks terminal evidence, payer/reference as applicable. |
| DEC-170 | N | Independent confirmation of additions, revise only unconfirmed components; active attempt reconciliation and version locking. |
| DEC-171 | N | Snapshot accepted price, configurable expiry for unpaid tickets, no silent repricing after confirmed money. |
| DEC-172 | N | Preserve money, cashier eligible reversal pre-checkout; cancel only with controlled financial disposition; post-checkout correction via P. |
| DEC-173 | N | Configurable auto criteria with manual override, 80mm thermal and A4 initially, optional 58mm later. |
| DEC-174 | N | Auto print to original configured workstation/format after commit, authenticated agent where supported, browser fallback and audited retry/reprint. |
| DEC-175 | N | Optional clearly labeled non-final payment acknowledgement only for actually verified receipts and authorized staff, no final sales receipt before checkout. |
| DEC-176 | N | Unified channel-aware completed sales history, separate pending/unsupplied and receipts, scoped KPIs and printable reports. |
| DEC-177 | O | Public retail prices; verified wholesale/bulk eligibility and explicit quantity rules; no confidential costs. |
| DEC-178 | O | Allow guest order with full name, address, phone and optional email; account registration not required. |
| DEC-179 | O | Verified email-first flow, secure recovery, resume checkout or last safe page; prevent account enumeration. |
| DEC-180 | O | Persistent cart, server repricing with explicit acceptance, pending order and identity before payment. |
| DEC-181 | O | Launch unpaid preorders with configurable reservation and follow-up; staff converts only after valid payment/credit and fulfillment. |
| DEC-182 | O | Recommend eligible branch/warehouse by availability, pickup preference or delivery area; authorized override; no silent split. |
| DEC-183 | O | Reserve verified paid orders, separate fulfillment; full fulfillment initially with partial fulfillment schema ready. |
| DEC-184 | O | Pickup, delivery quote/zone and installation request; transparent charges and separate service milestones. |
| DEC-185 | O | Digiter manages modular page sections, backgrounds, themes, menus, media and SEO; preview/revision/publish permissions and safe content. |
| DEC-186 | O | Persistent scoped alerts and sound for new orders; guest secure lookup and registered account order history. |
| DEC-187 | O | Unpaid edits/cancellation under reservation rules; paid order changes via controlled adjustments/refunds and evidence. |
| DEC-188 | O | Server-rendered public pages, slugs, canonical redirects, sitemap, product structured data, optimized media; private areas excluded. |
| DEC-189 | P | Cashier confirms actual cash and transfer; payer name and last four reference digits for transfer; independent manual card verifier and terminal evidence; full reference where available. |
| DEC-190 | P | Verify server-side provider identity, amount, currency, account and unique transaction reference; signed webhook where supported, polling/reconciliation and recovery; simulator isolated. |
| DEC-191 | P | Record tender, change and net retained cash; verified excess transfer/card separately held for authorized refund or identifiable customer advance; no automatic revenue or debt. |
| DEC-192 | P | Keep ticket pending until covered, or explicit approved credit with exposure checks; configurable limits and due dates, no automatic debt. |
| DEC-193 | P | Audited change-payment workflow preserving sale, stock and invoice; reverse/reallocate confirmed amounts only with verified evidence and authorized financial delta postings. |
| DEC-194 | P | Partial/full settlement with explicit allocation to debts or oldest-due default; separate settlement receipt; no new product sale. |
| DEC-195 | P | Separate advance liability and receipt history; authorized application/refund, never automatically net against debt. |
| DEC-196 | P | Credit invoices, partial/full payments and advances with explicit allocations, reconciliation and approval; no duplicate purchase posting. |
| DEC-197 | P | Assigned cashier opens register with counted float, tracks cash in/out and counts closing cash; independent registers; controlled day closure. |
| DEC-198 | P | Compare expected versus counted cash; separately reconcile card/transfer to actual provider/bank evidence; discrepancies require resolution or approved exception. |
| DEC-199 | P | Authorized expense/disbursement and register/bank transfers with evidence and approvals; no editing cash balance directly. |
| DEC-200 | P | Original invoice and remaining returnable quantity; inspection, serial check, quarantine/acceptance, linked correction; replacement price difference settled or approved credit. |
| DEC-201 | P | Original payment method where practical; approved alternative; separate approval and disbursement, verified outcome and pending recovery; no duplicate refund. |
| DEC-202 | P | Accrual-oriented double-entry foundation, control accounts and linked subledgers before real sales; accountant validates tax, recognition and posting rules. |
| DEC-203 | P | Separate operating day and accounting periods; immutable journals, adjusting/reversing entries, authorized lock/reopen rules and audit. |
| DEC-204 | P | R1 cash/register, receipts, receivables/payables, sales/COGS, trial balance and reconciliations; full accountant interface and financial statements later. |
| DEC-205 | P | Director configures amount, role and scope limits, independent sensitive approvals, fresh MFA and audit; default deny absent policy. |
| DEC-206 | P | Persistent queues for unmatched/late payments, failed checkout, duplicate evidence, refund uncertainty, stock and ledger mismatches; no silent repair. |
| DEC-207 | Q | Complete staff calculator in SCZ-22; basic public calculator after staff validation; hybrid, off-grid, backup and portable power stations. |
| DEC-208 | Q | Editable appliance templates, measured/nameplate loads, concurrent/surge and backup profiles; explicit assumptions. |
| DEC-209 | Q | Versioned deterministic sizing, location/month resource or labeled manual assumptions, uncertainty and qualified installer validation. |
| DEC-210 | Q | Hard compatibility gates using verified technical specs; unknown required data blocks verified recommendation. |
| DEC-211 | Q | Both meet safety constraints; budget versus autonomy, headroom, warranty and upgradeability; explain tradeoffs. |
| DEC-212 | Q | Save versioned calculations; staff converts to authorized quotation using live prices/availability; public requests quote. |
| DEC-213 | Q | Grounded catalogue/FAQ and calculator explanation, secure own-order access and human escalation. |
| DEC-214 | Q | Permission-scoped read-only analysis and draft recommendations; never autonomous business writes. |
| DEC-215 | Q | Replaceable provider, external authorization, prompt-injection defenses, minimal data, budgets, audit and graceful disable. |
| DEC-216 | Q | Defined role metrics early; advisory forecasts later with evaluation, uncertainty and no auto-purchase. |
| DEC-217 | R | White/blue management and green/white storefront by default; all three selectable. |
| DEC-218 | R | Shared semantic design tokens; per-user preference plus safe pre-login device preference; contrast verified. |
| DEC-219 | R | Expanded, compact icon rail and fully hidden desktop; mobile drawer; persist safe preferences across logout. |
| DEC-220 | R | Sidebar link filter plus separate permission-scoped global page/record search with keyboard controls. |
| DEC-221 | R | Fixed table headings and filter region, responsive tables, compact KPIs, shared components and keyboard-friendly POS. |
| DEC-222 | R | Shared date/range picker, DD/MM/YYYY display, ISO API dates, Africa/Lagos business timezone; NGN. |
| DEC-223 | R | Wide desktop search and mega menu; mobile right drawer with X/swipe-left and bottom navigation, accessible alternatives. |
| DEC-224 | R | Horizontal product listings, white media frames, image/video gallery, zoom, live suggestions and inline quantity controls. |
| DEC-225 | R | WCAG 2.2 AA target for both portals, keyboard and screen reader testing, contrast/reflow/reduced motion. |
| DEC-226 | R | Prototype core screens, shared component library, responsive/theme visual regression and task-flow tests; final logo and tokens reviewed separately. |
| DEC-227 | R | Six selectable themes for both portals: White & Blue, Blue & White, Green & White, White & Green, Dark Blue & White and Dark Mode; first colour dominant in paired themes. Supersedes DEC-011 and the three-theme count in DEC-217; original defaults retained. |
| DEC-228 | R | Premium modern intuitive homepage and other public pages including About, Services and Contact; configurable shaped and coloured backgrounds with safe theme-aware CMS controls. |

| DEC-229 | S | PSR-4/PSR-12, Laravel Pint, typed PHP business code, strict TypeScript, ESLint/Prettier and static analysis from foundation. |
| DEC-230 | S | Consistent naming, lean domain modules, documented contracts and no speculative abstractions. |
| DEC-231 | S | Short-lived feature/fix/docs branches after blueprint; protected main where supported, PR and passing CI; solo self-review documented. |
| DEC-232 | S | Conventional Commits, meaningful stage commits, SemVer release tags and reproducible versioned artifacts. |
| DEC-233 | S | Scope/risk/test checklist, independent review for high-risk changes when team available; documented solo review with no bypass of mandatory gates. |
| DEC-234 | S | Commit lockfiles and examples, exclude secrets/data/generated dependencies; scans and least-privilege CI. |
| DEC-235 | S | Stable DEC/FR IDs, ADRs, module contracts, migration/runbook/release notes; explicit impact and regression checks. |
| DEC-236 | S | Separate stage packages and one-line Git commands, evidence of actual tests, scoped changes, deployment/rollback notes when applicable. |

| DEC-237 | T | Automated tests from SCZ-02: unit, actual MySQL integration, contract, frontend, browser, security and accessibility. |
| DEC-238 | T | Mandatory end-to-end integrity and concurrency/recovery scenarios per module before relevant release. |
| DEC-239 | T | Provisional 80% changed domain/service line coverage with explicit critical-path tests; no coverage-only acceptance. |
| DEC-240 | T | Adopt proposed public p75 and management p95 budgets as measured targets; define representative workload and test before release. |
| DEC-241 | T | ASVS Level 2 plus high-risk controls, WCAG 2.2 AA target across six themes, manual and automated checks; block critical/high exploitable issues. |
| DEC-242 | T | Test backup restore, 15-min RPO/4-hour RTO targets, compatible rollback and payment reconciliation before real operations. |
| DEC-243 | T | R0–R5 gates, mandatory CI/staging checks, manual promotion, no waived critical integrity gates; optional scope explicitly deferred. |
| DEC-244 | T | Consolidate A–T, register, roadmap, open settings and traceability; explicit user approval before SCZ-02; no coding or live trading implied. |

## Supersession
DEC-227 expands DEC-011 and the selectable-count portion of DEC-217 from three to six themes. The original historical rows are retained; DEC-217 defaults remain binding. DEC-228 extends public page design requirements. SCZ-01A, D and O are updated accordingly.

## Pending decisions and implementation settings
No deferred subsection decisions. Final consolidated blueprint approved on 2026-11-29; SCZ-02A read-only inspection authorized (see FINAL_APPROVAL.md, fulfilling DEC-244). Implementation settings: runtime paths and ports, device/provider feasibility, exact schema, printer mappings, credit/reservation/approval limits, tax and statutory retention, accountant and solar validation, branding, workload measurement. No installation or mutating implementation was authorized during SCZ-02A. SCZ-02A and SCZ-02B subsequently accepted; SCZ-02C entry authorized 2026-11-30, subject to protection before scaffolding. No live trading authorized. See DEVELOPMENT_STATUS.md and environment/SCZ-02B_COMPLETION.md.
