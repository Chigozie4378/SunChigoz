# SCZ-01D — Functional requirements and feature prioritization

Status: APPROVED | Version 1.0.3 (SCZ-01 consolidation; earlier approvals reconciled)

This catalogue preserves the original user requirements and approved decisions through DEC-244, together with the controlling detailed specifications A–T. See REQUIREMENTS_TRACEABILITY.md (in docs) for phase and acceptance mapping. Where historical proposal language remains, later explicit approvals control. IDs are stable; later detailed specifications may subdivide requirements without losing traceability. Items expressly described as proposed are not yet approved. SCZ identifies phases, DEC decisions, FR functional requirements, NFR non-functional requirements. No application code is authorized by this approval.

## Functional domains and requirements

### CORE — SCZ-02
- FR-CORE-001: Modular PHP MVC (Mini Laravel style); shared business services and clean module boundaries.
- FR-CORE-002: Installation-specific configuration automatically selects local XAMPP versus production parameters without changing source files; secrets outside public directories and version control.
- FR-CORE-003: Separate public storefront and management entry points and authentication boundaries.
- FR-CORE-004: Clean routed URLs without `.php`; descriptive public slugs.
- FR-CORE-005: Shared application services and transactional database infrastructure.
- FR-CORE-006: Versioned database migrations.
- FR-CORE-007: Centralized exception handling and logging.
- FR-CORE-008: Configuration-driven business policies; effective-dated sensitive changes and audit history.

### AUTH — SCZ-03
- FR-AUTH-001: Separate employee and customer authentication.
- FR-AUTH-002: Only authorized computers can access management; enforce on backend, not just UI.
- FR-AUTH-003: Director-controlled device approval, naming and revocation; managed per-PC mTLS, TPM-backed non-exportable key where available; feasibility and fail-closed alternatives in SCZ-01I (DEC-119–120).
- FR-AUTH-004: Password recovery and verification; customer email verification.
- FR-AUTH-005: Secure sessions, revocation, rate limiting and login monitoring; mandatory employee MFA, WebAuthn preferred and controlled TOTP fallback, 8-hour absolute session, 15-minute inactivity lock, no remember-me (DEC-121–122).

### RBAC — SCZ-04
- FR-RBAC-001: Director, Manager, Digiter, Staff, Cashier, Accountant. Director has complete access. Manager inherits operational Staff and Digiter capabilities, not Director, Cashier or Accountant privileges by default. Staff account creation, edits and blocking director-only.
- FR-RBAC-002: Director controls page and action permissions per role, including manager selling-price delegation. Protected director-only controls cannot be bypassed by ordinary permission changes.
- FR-RBAC-003: Authorized branch scope enforced per resource and action.
- FR-RBAC-004: Central configurable approvals with limits, reasons and history.
- FR-RBAC-005: All permissions enforced on server; no restricted information in global search or exports.

### UI — SCZ-05 / SCZ-01R
- FR-UI-001: White & Blue theme.
- FR-UI-002: Dark theme.
- FR-UI-003: Green & White theme.
- FR-UI-004: Modern custom sidebar surpassing the intended AdminLTE experience; expanded, compact and fully hidden desktop states; mobile drawer (DEC-219).
- FR-UI-005: Sidebar state persists across logout/login, navigation and refresh.
- FR-UI-006: Sidebar search filters authorized menu links.
- FR-UI-007: Separate navbar global application search for authorized pages and records.
- FR-UI-008: Consistent modern calendar/date picker components.
- FR-UI-009: Responsive across device screen sizes.
- FR-UI-010: Reusable record tables with header filters, search, date range where applicable, sorting and pagination; avoid irrelevant filters.

- FR-UI-011: Blue & White theme (blue dominant).
- FR-UI-012: White & Green theme (white dominant).
- FR-UI-013: Dark Blue & White theme (deep navy dominant).
- FR-UI-014: All six themes selectable on both portals; first colour dominant in paired themes; management White & Blue, storefront Green & White by default; shared semantic tokens and verified contrast. DEC-227 supersedes previous theme count.
- FR-UI-015: Premium modern public pages including Home, About, Services and Contact with safe CMS-configurable shaped and coloured section backgrounds (DEC-228).

### ORG — SCZ-02–04
- FR-ORG-001: One company, initially one branch/default warehouse; future multiple branches and warehouses.
- FR-ORG-002: Director-only branch administration; optional warehouse delegation; director-authorized employee/manager branch assignments.
- FR-ORG-003: Multiple accountable cash registers per branch; distinguish registers, sales terminals and authorized devices.
- FR-ORG-004: Shared central catalogue, customer profiles and company ledger with branch-level reporting; centralized and authorized branch purchasing.

### CAT — SCZ-06
- FR-CAT-001: Unique product identity, SKU, category, brand, model, slug; exact schema pending.
- FR-CAT-002: Category-specific solar/electrical technical attributes and units.
- FR-CAT-003: Catalogue shared by storefront and inventory; publish status separate from internal stock record.
- FR-CAT-004: Product media, warranty and serialization attributes.

### PUR — SCZ-07
- FR-PUR-001: Group multiple supplier invoices arriving on the same vehicle/consignment; supplier, invoice number if available, date, items, quantity and supplier unit purchase price.
- FR-PUR-002: Item suggestions from existing catalogue during purchase entry.
- FR-PUR-003: Server-calculated line amounts and receipt totals.
- FR-PUR-004: Prompt for actual physical receipt total; flag mismatch and request cross-check.
- FR-PUR-005: Record supplier-error explanation when confirmed and complete the receipt with discrepancy flag.
- FR-PUR-006: Group transport cost and additional costs with description and amount.
- FR-PUR-007: On group finalization calculate landed cost per item; net purchase-value default with approved alternatives (DEC-148); update inventory atomically without duplication.
- FR-PUR-008: Finalized receipts locked against manager edits; director corrections audited, not destructive.
- FR-PUR-009: Authorized manager reopens group to add omitted receipts only; prior receipts remain locked; preserve historical cost and stock integrity.

### PRC — SCZ-08
- FR-PRC-001: Retail, wholesale, bulk prices per product; customer tiers and configurable quantity eligibility.
- FR-PRC-002: Flag purchase price increases/decreases in purchase account, sidebar/menu counter and navbar notifications.
- FR-PRC-003: Director sets prices from purchase account; optional manager delegation.
- FR-PRC-004: Central prices with director-approved branch overrides.
- FR-PRC-005: Configurable discounts/approval limits; below-cost sales blocked by default except director approval; historical price and reason retained.
- FR-PRC-006: Configurable product/service-specific taxes, inclusive by default and configurable invoice breakdown; applicable legal rates verified before launch.

### INV — SCZ-09
- FR-INV-001: Central product identity across warehouses; exact product ID for updates.
- FR-INV-002: Warehouse-level physical and available stock balances; stock page for authorized management.
- FR-INV-003: Movement ledger with actor, reference, quantity, timestamp and reason; adjustments/reversals traceable.
- FR-INV-004: Dispatch/receive-confirmed internal transfers; inter-branch approval; discrepancy and transit tracking.
- FR-INV-005: Temporary and confirmed reservations; expiry/release and authorized extensions; designated online-eligible warehouses only.
- FR-INV-006: Prevent negative stock, duplicate movements and concurrent overwrites.
- FR-INV-007: Serial number tracking where applicable.
- FR-INV-008: Condition tracking; returned goods not available until inspected and accepted.
- FR-INV-009: Stock counts, valuation and adjustment approvals; moving weighted average per product and warehouse, specific identification where required; controlled spreadsheet-style absolute count and arithmetic delta with preview, reason and stale-version safeguards (DEC-155–157, 161, 163).

### CRM — SCZ-10
- FR-CRM-001: Centralized customer and supplier profiles; customer tiers and branch-wide debt account.
- FR-CRM-002: Guest and registered customer handling; linking/merging requires verified identity and authorization (proposed implementation safeguard).
- FR-CRM-003: Customer credit eligibility, limits, exceptional approvals and contact/purchase history; supplier balances supported in future accounting.

### WEB — SCZ-11
- FR-WEB-001: Responsive, dynamic public homepage; each configurable section has a background image or colour.
- FR-WEB-002: Banners, carousels, sliders, product listings, featured products, new arrivals, promotions, CTAs, about/services highlights and quick contact.
- FR-WEB-003: About, Services, Gallery and Contact pages.
- FR-WEB-004: Desktop mega menu, centered wide search, category and brand navigation.
- FR-WEB-005: Mobile logo left, collapsible menu control right, search below, swipe/close-icon dismissal (direction to be clarified), app-like bottom navigation including category/brand access.

### CMS — SCZ-12
- FR-CMS-001: Digiter manages all public page designs and sections, colours, backgrounds and content dynamically; controlled components and safe publishing, no arbitrary scripts (DEC-185, 228).
- FR-CMS-002: Manage product descriptions, photos and videos; gallery photos/videos.
- FR-CMS-003: Categories and brands; assign products to them.
- FR-CMS-004: Manage featured products, new arrivals, banners and promotions.
- FR-CMS-005: Manage contacts, map and public details.
- FR-CMS-006: Media library, previews, revision and publishing workflow approved (DEC-185); permissions prevent stock or cost changes without separate authorization.

### DISC — SCZ-13
- FR-DISC-001: Live search suggestions with product name and image.
- FR-DISC-002: Amazon-style horizontal product listing: image left, name/description and add-to-cart control right.
- FR-DISC-003: Add to cart becomes minus/quantity/plus control; quantity changes validated against stock rules.
- FR-DISC-004: Detail page main media, thumbnail navigation, photos and videos, available specifications.
- FR-DISC-005: White product media presentation in list/detail; zoom against white background; source image background removal may require processing, not CSS alone.
- FR-DISC-006: Similar and other product sliders with image/name/add-to-cart.

### CART — SCZ-14
- FR-CART-001: Cart displays product image, name, quantity, price, line amount and total; persistent cart and server-side validation.
- FR-CART-002: Guest checkout collects full name, address, phone and optional email.
- FR-CART-003: Email-first customer authentication; known account password step; new account registration with first/last name, address, phone, email. Protect against account enumeration (exact UX pending).
- FR-CART-004: Forgot password via email verification; account verification and secure login continuation.
- FR-CART-005: Return to previous page when sign-in from elsewhere; from checkout preserve cart and continue exactly once after login/verification.
- FR-CART-006: Approved sequence: capture customer details and create a pending order before payment (DEC-064). Resume the same order after authentication or verification; no duplicate checkout or automatic second charge.

### SEO — SCZ-15 (foundation throughout)
- FR-SEO-001: Clean slugs, unique metadata, canonical URLs and redirects for changes.
- FR-SEO-002: Structured product/organization data, sitemap, crawler controls, social metadata and optimized media (proposed technical implementation).
- FR-SEO-003: Public eligible pages indexable; management inaccessible to public and excluded from indexing. Search ranking is not guaranteed; search console setup proposed.

### POS — SCZ-16
- FR-POS-001: Staff searches products, adds to sale cart and checks out through authorized workflow.
- FR-POS-002: Cash, card, bank transfer and approved credit sales.
- FR-POS-003: Mixed tender support with accurate payment allocation and balance validation.
- FR-POS-004: Draft sales for incomplete or out-of-stock customer requests; no default reservation; no revenue or debt until sale. Cashier may create drafts but cannot independently finalize POS sales (DEC-131).
- FR-POS-005: Quotations with configurable validity, price revision approval and conversion.
- FR-POS-006: Customer-tier/quantity pricing, authorized negotiation and discount limits.
- FR-POS-007: Globally unique invoice sequence; historical snapshots; thermal and A4 output from the same transaction (DEC-065).
- FR-POS-008: Staff sees own sales by day/date range; management sees authorized all-staff records; return and replacement actions governed by permissions.

- FR-POS-009: Thermal receipt for small purchases and A4 invoice for large purchases; available at first operational release (DEC-065).
- FR-POS-010: Automatic format selection with manual override before checkout (DEC-066). Store resolved format; 80mm thermal and A4 initially, optional 58mm later; exact selection thresholds configurable (DEC-173).
- FR-POS-011: Approved print safeguards (DEC-174): independent print jobs after successful commit, authorized reprint using original invoice, retry without financial or stock side effects, per-workstation printer profiles and browser fallback; exact local agent/hardware and audit details pending.

### PAY — SCZ-17
- FR-PAY-001: Director switches manual/gateway modes; cashier confirms manual cash and bank transfer before checkout; gateway electronic payments require provider verification; explicit authorized credit exception requires confirmed paid portion and approved receivable (DEC-165, 192); cash is cashier-confirmed in both modes; manual card independently verified (DEC-168–169, 189).
- FR-PAY-002: Manual card/transfer requires full customer/payer name and last four reference digits; full reference encouraged when available; suffix is not unique proof of payment.
- FR-PAY-003: Local gateway simulator supports success, failure, pending, delay, duplicate notifications and recovery. Cannot confirm real production payments.
- FR-PAY-004: Future Paystack integration (transfer, card, OPay where supported) and extensible provider adapters; exact providers/methods not yet verified or integrated.
- FR-PAY-005: Server-side payment verification, idempotency, transaction uniqueness, amount validation and reconciliation; no duplicate financial posting.
- FR-PAY-006: Separate payment attempt, confirmed payment, refund and reconciliation records; manual evidence and gateway event auditing.

### ORD — SCZ-18
- FR-ORD-001: Preorder and pay at office, staff contacts customer and completes payment including approved credit where applicable.
- FR-ORD-002: Make payment online through verified gateway when enabled; local simulator for development.
- FR-ORD-003: Staff sees paid but unsupplied orders and processes fulfillment; separate payment, order and fulfillment states.
- FR-ORD-004: Unified sales history for online, preorder and in-store channels; date/range/channel filters and KPIs calculated from filtered records; own-sales versus all-sales permissions.
- FR-ORD-005: Automatic fulfillment recommendation using online-eligible stock; authorized override with audit.
- FR-ORD-006: Reserve on verified payment; deduct physical stock on fulfillment; configurable unpaid reservation expiry; late/unmatched money preserved for reconciliation and controlled resolution (DEC-158–159, 183, 206).
- FR-ORD-007: Pickup, delivery and installation fulfillment; delivery zones, fixed rates and manual quotations.

### RET — SCZ-19
- FR-RET-001: Debit history and partial/full settlement; company-wide customer account.
- FR-RET-002: Returns linked to original invoice/items; inspect condition and authorize acceptance before resale.
- FR-RET-003: Product replacements with original record and stock movements.
- FR-RET-004: Refunds or additional payments for value differences; original payment method where practical, authorized alternatives.

### FIN — SCZ-20 (accounting foundations established earlier)
- FR-FIN-001: Cashier collections, disbursement and reconciliation; assigned registers, counted float, reconciled close, controlled disbursements and exception handling (DEC-197–199).
- FR-FIN-002: Full integrated accounting; double-entry posting and reconciliation required before real sales (DEC-059); posting policies and chart of accounts pending.
- FR-FIN-003: Branch-specific and consolidated financial reporting.
- FR-FIN-004: Automatic daily opening, controlled closing/reconciliation, locked days with audited adjustments; financial periods distinct.
- FR-FIN-005: Customer deposits distinct from debts and new revenue; approved credit limits, installments and history.
- FR-FIN-006: Product/service taxes, discounts, delivery and installation charges preserved in records; tax reporting; applicable legal treatment to be verified.

### DASH — SCZ-21 (basic notifications earlier)
- FR-DASH-001: Role-specific home KPIs and graphics; Staff daily sales; exact KPI definitions and role visibility pending.
- FR-DASH-002: Completed online order/preorder notifications to authorized inventory users, audible beep subject to browser interaction requirements; durable notification and reconnect handling approved (DEC-075, 186).
- FR-DASH-003: Price changes appear in purchase account, sidebar links and general notifications.

### SOL — SCZ-22
- FR-SOL-001: Staff-accessible appliance load and daily energy calculation; full staff calculator developed in SCZ-22, no earlier preliminary calculator (DEC-060).
- FR-SOL-002: Solar panel wattage/array recommendations.
- FR-SOL-003: Inverter kVA recommendations, including surge and power factor.
- FR-SOL-004: Battery usable capacity and compatible system voltage.
- FR-SOL-005: Charge controller sizing for non-hybrid inverter systems; verify PV input and charge limits.
- FR-SOL-006: Standard and premium configurations; assumptions and technical constraints explicit.
- FR-SOL-007: Solar generator and power station recommendations.
- FR-SOL-008: Approved linkage to actual stock and quotations (DEC-212); installer must verify final designs. Basic public calculator follows the complete staff calculator (DEC-061); simplified public calculator after staff validation (DEC-207); exact public screens and release timing remain open.

### AI — SCZ-23
- FR-AI-001: Customer-facing grounded catalogue, FAQ, calculator explanations, secure own-order access and escalation (DEC-213).
- FR-AI-002: Permission-scoped read-only analysis and draft recommendations; advisory forecasting evaluated later (DEC-214, 216).
- FR-AI-003: Permission-aware access, data minimization, audit, human approval for sensitive actions; no autonomous stock/price/payment/financial changes. Provider selection and privacy policy pending.

### SVC — Cross-phase (future implementation scheduling pending)
- FR-SVC-001: Installation quotations and jobs, separate equipment/materials/labour/transport charges, deposits, milestones and final balance.
- FR-SVC-002: Maintenance records; technician/scheduling details pending.
- FR-SVC-003: Basic serial and warranty records early (R1); full repairs, claims, installation and maintenance management later (DEC-062); statutory rights preserved.

### OPS — SCZ-24–25 (continuous)
- FR-OPS-001: GitHub version control each stage and progress increment, actual changed files, one-line Git Bash command and meaningful commit (DEC-031/056).
- FR-OPS-002: Tests throughout development, CI/review and actual MySQL integration tests from foundation (DEC-229–244).
- FR-OPS-003: Environment-specific deployment and safe rollback; backups and restore testing; no secrets or production customer records in Git.
- FR-OPS-004: Monitoring, logging, migrations and operational handover.

## Non-functional requirements (working targets; details pending)
| ID | Requirement |
|---|---|
| NFR-SEC-001 | Defense in depth: authorization, secure sessions, device binding, CSRF, validation, prepared queries, upload restrictions, HTTPS, secrets isolation. |
| NFR-INT-001 | No duplicate sales/payments/movements, negative physical stock or unauthorized changes; atomic critical workflows and reconciliation. |
| NFR-PERF-001 | Efficient indexed queries, pagination, optimized media and caching where appropriate; measurable workload targets in SCZ-01T. |
| NFR-MOD-001 | Clear module ownership, shared contracts, no unnecessary changes to existing working features. |
| NFR-UX-001 | Responsive, consistent six-theme design, keyboard access and WCAG 2.2 AA target. |
| NFR-AUD-001 | Traceable stock, finance, policy, permissions and sensitive operations; corrections append audit history. |
| NFR-ENV-001 | Same code across environments, isolated databases/secrets, simulator cannot verify production payments. |
| NFR-AI-001 | AI optional and permission-aware, privacy and failure isolation; deterministic financial and solar calculations remain authoritative. |
| NFR-TEAM-001 | Documented Git workflow, tests, migrations, coding standards and meaningful stage commits. |
| NFR-REC-001 | Tested backup and restoration; database RPO 15 minutes and RTO 4 hours as tested targets (DEC-087, 242). |

## Approved release priorities and gates
- R0 Foundation: core, environments, authorization, roles, organization, audit, basic design/search framework, migrations and accounting/payment/stock contracts. No live transactions.
- R1 Internal operational pilot: catalogue, suppliers, purchases, landed costs, stock, pricing, customer accounts, POS, manual payments, credit/deposits, basic returns, thermal and A4 invoices, basic serial/warranty records, basic cash/day reconciliation, minimum double-entry posting and operational dashboards. Simulator for testing. No live public payment. Approve operational controls before real trading.
- R2 Public storefront + pay-at-office preorder: CMS, searchable catalogue, SEO, customer authentication and guest carts, preorders, fulfillment, notifications and unified history. No real online payment until R3; do not advertise simulated payment as real.
- R3 Verified online payment: live provider selected and tested, reservation/concurrency and late-payment recovery, refunds, reconciliation, signed webhooks where applicable, real order fulfillment and financial posting; no launch without acceptance.
- R4 Business services & advanced finance: complete accountant/cashier workflows and advanced reporting (baseline controls already earlier), complete staff solar calculator in SCZ-22, then basic public calculator (specific release pending); installation/maintenance and advanced warranty jobs. Basic POS quotations may be available earlier.
- R5 Intelligence & expansion: AI, forecasting, enhanced analytics, optional advanced features and branch rollout.

Gates are deployment milestones, not a replacement for the existing SCZ-01–25 development roadmap. Shared infrastructure for finance, payments, order reservations and audit must be designed before dependent modules; implementation order may interleave phases. A storefront can be designed earlier, but public payment stays gated. Security, accessibility, audit, tests and backups apply to every release. Each gate needs explicit acceptance and real-data safeguards before production use.

## Approved D decisions (DEC-057–066)
1. R1 internal inventory and POS before public e-commerce.
2. Public preorder/pay at office before live payment APIs.
3. Core double-entry accounting and reconciliation before real sales; full interface later.
4. Complete staff solar calculator in SCZ-22; no preliminary calculator earlier.
5. Staff calculator first, basic public calculator later.
6. Early basic serial and warranty records; full installation and maintenance later.
7. Mandatory production acceptance gates; optional features can be deferred.
8. Collect customer details and create pending order before initiating online payment.
9. Thermal receipts for small purchases and A4 invoices for large purchases.
10. Automatic receipt selection with staff manual override before checkout.

### Print acceptance criteria
- Both layouts render the same committed transaction and invoice number, with matching amounts, quantities, payments, tax and balance; A4 supports long invoices.
- Automatic selection resolves by configured policy; explicit selection before checkout takes precedence. 80mm thermal and A4 initially; exact auto-selection criteria and hardware mapping pending (DEC-173–174).
- Approved engineering safeguard (DEC-174): failed printing or reprinting must not repeat checkout, charge, stock movement or accounting entry. Store the selected format and separate print status; allow controlled retries. Route to original configured workstation with authenticated agent where supported and browser fallback; hardware feasibility remains pending (DEC-174).

Exact monetary limits, dates, payment providers, tax treatment, technology versions, UI design, cashier/accountant details and full solar formulas remain open. D approval does not authorize coding: SCZ-01E–T still require completion.

## SCZ-01G payment requirements addendum (DEC-103–107)
- FR-POS-012: Durable pending payment tickets; release active salesperson cart, resume later without losing confirmed money or blocking subsequent customers.
- FR-POS-013: Final checkout and receipt only after required payment confirmations and committed sale; explicit approved credit exception unresolved, not an ordinary bypass.
- FR-PAY-007: Cashier confirmation for manual cash and transfer on cashier workspace; manual transfer requires payer/customer name and last four reference digits; gateway confirmation independently verified.
- FR-PAY-008: Payment plan updates may modify unconfirmed amounts and add separate pending components; never reduce, overwrite or change confirmed money directly. New additions require confirmation.
- FR-PAY-009: Authorized cashier reversal of manual confirmation before editing, immutable evidence and audit; distinguish reversal from refund, preserve actual money; post-sale corrections are separate audited financial operations.
- FR-PAY-010: Pending ticket payment history, versioning, idempotency, late/superseded attempt reconciliation and nonblocking resumption.
R1 acceptance gates include these requirements and minimum cashier confirmation/reversal workflow before real sales. See SCZ-01G G.11; approved policy refinements in M/N/P (DEC-158–159, 165–172, 189–206); numeric settings remain open.

## Consolidation note
The original FR/NFR identifiers remain stable. Later detailed approved decisions, including DEC-227 six themes, govern all implementation and acceptance. Specific implementation settings and evidence remain open as listed in docs/OPEN_SETTINGS.md. This is not authorization to implement.
