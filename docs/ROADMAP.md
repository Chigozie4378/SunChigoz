# SunChigoz 25-phase development roadmap

Approved phase order is preserved; delivery gates are not strictly sequential phase completion. Required dependencies may be implemented earlier in narrowly scoped slices (e.g. accounting/cashier before R1). Tests run throughout. No phase implementation authorized by this file.

| Phase | Scope | Controlling subsections | Release gate |
|---|---|---|---|
| SCZ-01 | Requirements and system blueprint | A–T | Planning |
| SCZ-02 | Laravel core and environment setup | E–H,S,T | R0 |
| SCZ-03 | Authentication and authorized devices | I | R0 |
| SCZ-04 | Roles and permission management | J | R0 |
| SCZ-05 | Shared design system and application layout | R | R0 |
| SCZ-06 | Product catalogue and master data | L | R1 |
| SCZ-07 | Supplier and purchase management | L | R1 |
| SCZ-08 | Landed cost and pricing | L,M | R1 |
| SCZ-09 | Stock and inventory | G,M | R1 |
| SCZ-10 | Customer and supplier relationships | B,N,P | R1 |
| SCZ-11 | E-commerce layout and navigation | O,R | R2 |
| SCZ-12 | Dynamic CMS | O,R | R2 |
| SCZ-13 | Product discovery, listing and details | L,O,R | R2 |
| SCZ-14 | Cart and customer accounts | I,O | R2 |
| SCZ-15 | SEO and optimization | O,R | R2 |
| SCZ-16 | POS and draft sales | N,P | R1 |
| SCZ-17 | Payment engine and simulator | G,H,N,P | R1 simulator/manual; R3 live |
| SCZ-18 | Orders, preorders and unified sales history | M,N,O,P | R2; R3 paid |
| SCZ-19 | Debits, returns, refunds and replacements | M,N,P | R1 minimum; R4 expansion |
| SCZ-20 | Cashier and accountant | P | R1 minimum; R4 full |
| SCZ-21 | Role dashboards and real-time notifications | K,Q,R | R1 basic; R4/R5 expansion |
| SCZ-22 | Solar calculator | Q | R4 |
| SCZ-23 | Artificial intelligence | Q | R5 |
| SCZ-24 | Comprehensive testing, security and optimization | I,K,R,S,T | Continuous; all gates |
| SCZ-25 | Deployment | F,S,T | All gates; controlled promotion |

## Release milestones
- R0: isolated environments, security, core contracts, organization, UI and CI.
- R1: internal pilot, manual payment/cashier, stock/costing, accounting controls, receipt formats, basic warranty/serials and reconciliation. No real transactions before required evidence.
- R2: public storefront, CMS, accounts, preorder/pay at office and fulfillment. No live online payments.
- R3: verified live payments, reconciliation, refunds and recovery.
- R4: full financial interfaces, staff solar calculator then public basic, service and warranty expansion.
- R5: customer/internal AI and advanced analytics.

Full installation/maintenance/warranty workflows are future scope; exact phase placement remains open. SCZ-24 consolidates testing, not the first time tests occur. SCZ-25 is deployment discipline, not permission to skip earlier staging or acceptance.
