# SunChigoz cumulative decision register

Status: SCZ-01A–E approved; SCZ-01F draft. IDs are stable and must not be reused. New entries append to the register; corrections should retain the superseded decision and its replacement. This is a conversation-derived baseline, not a verified copy of the GitHub repository.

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

## Pending decisions
SCZ-01F infrastructure choices, exact runtime patch versions and available ports, local/production hosting topology, backup and recovery targets, Git branching and protection, printer selection thresholds and hardware, detailed business limits and SCZ-01G–T remain open. No further approval is implied.
