# SCZ-01H — Module Boundaries, Dependencies and Communication

Status: APPROVED | Version 1.0.0 | Approved baseline DEC-001–118

Purpose: define ownership of records and business actions, contracts, synchronous transaction orchestration and asynchronous communication in the approved Laravel modular monolith. No source code or database migrations authorized. Approved architecture is binding; illustrative folder names, implementation details and open business policies remain proposals.

## H.1 Module structure and ownership
One repository, one Laravel application, two independently secured host entry points; one logical MySQL database per environment. Business modules own mutations and invariants. Read projections or explicit public queries may join data where justified, but no foreign module directly modifies another module's records. Shared kernel contains only small stable technical primitives (money, quantity, IDs, time, actor/branch context, result and error contracts), not business workflows. Controllers and Vue clients call application use cases, not cross-module tables. Use framework services/DI, PSR-4 namespacing and explicit module registration; do not build a second framework inside Laravel. Simple CRUD can use Eloquent directly within owning module; critical operations use explicit service and transaction boundaries. Module internal folders Http, Application, Domain, Infrastructure, Tests as necessary; no mandatory empty scaffolding or premature interfaces for every class.

| Module | Authority / owned data | Exposed use cases or queries (proposed) |
|---|---|---|
| Organization | Branches, warehouses, registers, terminals, business days | Authorized scope, open/closed day, eligible fulfillment locations |
| Identity & Access | Staff accounts, device credentials, permissions and assignments | Authenticate, verify device, authorize actor/branch/action |
| Customer | Profiles, login identity, tier history, addresses, credit eligibility policy | Customer lookup, approved eligibility, verified linking |
| Supplier | Supplier master data | Supplier lookup/maintenance |
| Catalogue | Product identity, units, attributes, taxonomy | Product and unit lookup, publication-safe view |
| Pricing & Tax | Prices, overrides, discounts, tax rules | Calculate and snapshot eligible selling price, enforce approvals |
| Procurement | Purchase groups, invoices, receipts, landed allocation | Finalize/reopen/correct purchase; request stock receipt and journal |
| Inventory | Stock balances, movements, reservations, transfers, cost records, serials | Reserve/release/issue/receive/transfer, valuation, availability |
| POS & Sales | Checkout cart/ticket, drafts, sale snapshots, invoice issuance | Suspend/resume ticket, orchestrate checkout, sales history |
| Payments | Payment plans/components, attempts, confirmations, receipts, allocations, refunds | Request tender, verify, add/update unconfirmed, reverse confirmation, allocate |
| Cashier | Cash sessions, drawer movements, confirmation workspace | Confirm manual cash/transfer, reverse confirmation via Payments, reconcile register |
| Orders & Fulfillment | Online orders, preorders, fulfillment and links | Place, allocate branch, prepare, supply, cancel |
| Accounting | Journals, customer/supplier subledgers, accounting periods | Post balanced entries, reconcile, approve adjustments, balances |
| Returns & Replacements | Return/inspection/exchange case | Validate original item, inspect, orchestrate inventory/financial changes |
| CMS & Media | Website content, publishing, media, SEO | Manage pages/media, publish public content |
| Notifications | Recipient/read state and delivery | Record, publish, reconnect, acknowledge |
| Printing | Print format rules/templates, profiles, jobs and attempts | Render committed invoice, queue, retry, reprint |
| Approvals & Audit | Approval workflow and append-oriented action history | Request/approve/reject, record redacted evidence |
| Reporting & Search | Authorized read models, KPIs and search results | Filtered reports, permission-aware search; never authoritative writes |
| Service & Warranty | Service jobs, warranty policies/registrations/claims | Register serial warranty, installation/maintenance operations |
| Solar | Deterministic sizing, calculation versions, recommendations | Calculate, generate quotation inputs (SCZ-22) |
| AI | Provider adapters, usage and request metadata | Permission-filtered retrieval/explanations; no direct financial or stock writes |
| Platform | Queue, outbox, idempotency infrastructure, logging, storage, clock | Technical delivery and observability; domain services own business interpretation |

Module names and grouping are logical, not a requirement to generate all folders immediately. Payment and Cashier ownership: Cashier owns physical cash accountability and verification workflow, Payments owns confirmation status and verified monetary receipts. No duplicate payment authority in the cashier database. Orders do not independently create sales or deduct stock. Pricing owns selling prices; Inventory owns cost basis; Procurement owns supplier source costs/allocations. Customer owns credit eligibility, Accounting owns financial balance. Media storage infrastructure does not grant publication permission. Single invoice number authority in Sales via controlled document sequence service.

## H.2 Direction of dependencies and build sequence
Foundations (Platform, Organization, Identity, Approvals/Audit, UI) -> Customer/Supplier/Catalogue -> Pricing/Tax and Inventory -> Procurement, Payments and Accounting primitives -> POS/Sales and minimum Cashier -> Orders/fulfillment and CMS/storefront -> returns/refunds, advanced cashier/accounting, dashboards, warranty/service -> Solar -> AI. This is dependency sequencing, not renumbering of SCZ roadmap. Essential stock, pricing, accounting, payment, notification and cashier primitives must exist before consumers and real sales. Build related vertical slices rather than speculative full modules. Public pages can be designed early, but operational R1 precedes R2 and R3. No circular module dependency: workflow coordinators call participant public services in one direction, participants do not call back into checkout or import its internal models. Shared contracts at owner boundary; use composition/injection, not global service locator or module-to-module HTTP for internal same-process actions. Architecture tests should reject disallowed imports and cross-domain mutation paths.

## H.3 Communication contracts
- Synchronous typed service calls for operations requiring immediate success/failure and consistent transaction: stock reservation/issue, pricing validation, payment allocation, journal posting, invoice numbering. Return typed DTOs/value objects; no cross-boundary mutable ORM entities. Read query services or governed projections can use optimized SQL with explicit ownership and permissions; no sensitive values in public DTOs.
- Application workflow coordinator owns transaction for local atomic operation; participants join same DB transaction, never independently commit. Standard lock ordering, bounded deadlock retries, unique operation keys, optimistic versions where applicable. No external network request inside database locks. Payment provider interactions persist attempt and result separately, reconcile before local checkout. Critical journal and inventory postings synchronous, not eventually consistent.
- Durable outbox for committed non-critical side effects and external delivery; persist event with transaction, dispatcher delivers at least once, consumers idempotent with unique processing keys. Versioned event names/payloads, event_id, occurred_at, correlation_id, causation_id, scope, minimal required payload; no credentials or unnecessary PII. Retry with backoff, bounded attempts, failed-job inspection and authorized replay. Notification and print failure cannot reverse completed sale. Consumers recheck current permission when delivering sensitive data; re-read durable record if needed. SSE authenticated/authorized; event only signals refresh, not source of truth; polling catch-up.
- Same-origin JSON with request validation, authorization and standardized error codes (validation, forbidden, stale/conflict, insufficient stock, confirmation pending); versioned external API and OpenAPI contracts; idempotency key and correlation IDs where applicable. Request payload is untrusted. External provider adapters implement normalized operations and preserve provider-specific evidence; verify signatures, amounts/currency/reference/merchant before receipt. External interfaces use scoped credentials, not staff browser cookies.

## H.4 Pending payment and checkout collaboration (binding DEC-103–107)
1. POS creates durable ticket with snapshot and payment plan through Payments, Inventory creates eligible reservations according to M/N/P. Ticket is suspended independently of cart; staff starts another sale. No final invoice or stock issue while required amounts pending.
2. Cashier workspace queries pending manual cash/transfer tasks scoped to branch/register/permissions. Cashier confirms with evidence through Payments; manual transfer payer name and last four reference digits required before checkout. Cashier records actual cash drawer effect only for cash; bank transfer not counted as drawer cash. Gateway adapter verifies electronic receipts independently. Confirmed funds and financial postings remain traceable even if checkout pending.
3. POS updates only unconfirmed plan components through Payments; adds new pending component for extra amount on an already confirmed method. No direct overwrite/reduction of confirmed money. Active gateway attempts require cancellation/reconciliation and new reference before revision. Authorized cashier reversal of manual confirmation recorded as new action; actual funds not erased, refunded or unconfirmed merely by editing a flag. Closed-day and post-sale rules P. Confirm/reverse/edit under version and row lock; prevent race with checkout.
4. Payments exposes current confirmation summary; coordinator checks total expected versus confirmed allocated amount, stock, prices, permission, business date and any explicitly approved credit policy. Credit exception unresolved, no ordinary bypass. Checkout automatically triggers after all required confirmations and successful final validation (DEC-113); ready-for-checkout status is distinct from committed sale. Failed validation remains pending for safe recovery without another charge. On checkout atomic: inventory issue, sale/invoice, payment allocation, journals/subledgers, outbox/print request. Unique source ticket prevents duplicate conversion. No final receipt before commit.
5. Print worker renders original committed snapshot using resolved thermal/A4 format; retries only printing. Notification event signals completion or a recoverable pending ticket without interrupting another cart; events are not proof of payment. On cancellation/expiry preserve confirmed money, reconcile/refund or approved reallocation; on late provider success route to exception handling. Paid online order remains reserved until fulfillment, not an immediate stock deduction.

## H.5 Additional workflows
- Purchase: Procurement validates each supplier receipt and physical total, landed expenses and group completion. Calls Inventory receipt/cost update and Accounting posting in same transaction; purchase price alert stored/outbox; reopen only omitted receipt, no duplicate receiving; cost adjustments preserve posted history.
- Online: storefront calls Catalogue/Pricing/Inventory read interfaces; Orders creates pending order with customer identity before initiating payment; verified receipt and reservation persist, fulfillment calls Sales coordinator for unique sale/stock/accounting conversion, partial fulfillment structurally supported. Orders and payments are not revenue duplicates.
- Return: Returns validates remaining eligible quantity against original invoice, condition inspection; Inventory restores accepted stock only, Payments/refunds and Accounting post authorized correction, replacement difference processed through payment/credit workflow. No editing of original invoice or duplicate stock.
- Accounting: source posting key unique, balanced journal and subledger coordinated with applicable local transaction; independent money received prior to supply posted as appropriate clearing/advance pending final P rules. Reconciliation, immutable adjustment, closed-period locks.
- Search/AI: consume read-only authorized query interfaces, enforce branch/row/field permissions on server before return; no broad SQL access for AI, no unapproved financial actions. Solar calculation deterministic, links approved catalogue data and quotations without direct sale mutation.

## H.6 Development and testing contracts
Maintain a module registry (owner, public contracts, allowed dependencies, migration order, permission codes, events, test ownership). Interface changes must document callers, backwards compatibility and versioning when externally visible; ADR for boundary changes. CI checks PHP/static analysis, TS, unit/contract/integration/E2E tests and dependency boundaries. Use actual MySQL 8.4 for transaction/concurrency tests; test repeated events and failure recovery, not just mocks. No cross-domain manual edits in production; migrations phased. Acceptance: no circular dependency, no unauthorized cross-branch query, no direct foreign-domain writes, rollback on failed journal or inventory issue, replay no duplicate notification/print accounting, checkout blocked until required confirmations, resume does not lose funds, confirmation reversal cannot race checkout, two concurrent checkouts cannot issue same last stock. Exact implementation and CI package/tooling pending SCZ-02/S. 

## H.7 Approved decisions (DEC-108–118)
- DEC-108: Explicit domain-owned modules in one Laravel monolith with lightweight shared kernel.
- DEC-109: Use owner services for writes; allow controlled cross-domain read projections.
- DEC-110: Typed DTOs, value objects and explicit service methods; no shared mutable ORM models.
- DEC-111: Workflow coordinator with participants in one local database transaction; no independent commits or external network calls under locks.
- DEC-112: Synchronous critical postings and durable outbox for post-commit side effects with idempotent consumers.
- DEC-113: Automatically finalize checkout after all required confirmations and successful final validation; failed validation remains pending.
- DEC-114: Cashier owns drawer and confirmation workflow; Payments owns payment state and receipts; Accounting owns journals.
- DEC-115: Authorized read services and purpose-built projections when justified; all filtered by scope.
- DEC-116: Provider-specific adapters behind normalized contracts where appropriate.
- DEC-117: Module registry, dependency tests, contract tests and CI enforcement from the foundation.
- DEC-118: Batch two or more related blueprint subsections where practical; retain separate downloadable packages, decision references and Git commits.

## H.8 Automatic checkout reliability
- Persist a checkout-ready trigger with the final required confirmation, then dispatch a durable idempotent workflow; recover missed jobs from durable state. Revalidate ticket version, confirmation/reversal state, stock, branch, business day, applicable credit approval and pricing under lock. Use unique ticket-to-sale constraint. A retry is checkout-only, never a new provider charge.
- Preserve the initiating employee, terminal and selected receipt format; send committed invoice to the configured authorized workstation/printer, not the cashier or currently active cart unless explicitly configured. A browser fallback may need staff interaction. A print acknowledgement lost in transit may create physical duplicates; show ambiguous outcomes and allow audited reprint, never duplicate sales.
- A paid online order is not automatically fulfilled by payment confirmation; reserve goods and wait for actual fulfillment per DEC-047.
- Credit checkout exception, manual card authority, exact role grants, payment reversal/cancellation, reservation expiry, checkout price policy, printer routes, DTO/event schema and implementation tooling remain open for I–P/S. No implementation authorized.

## H.9 Batched planning
I/J, K/L, M/N, O/P, Q/R, S/T are proposed batches. Each specification and commit remains separately identifiable; drafts must not be treated as approved.
