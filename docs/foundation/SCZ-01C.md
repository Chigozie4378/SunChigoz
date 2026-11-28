# SCZ-01C — Business policies and operational rules

Status: Approved | Specification version: 1.0

| Decision | Approved policy |
|---|---|
| DEC-032 | Automatic daily opening with controlled closing and reconciliation. |
| DEC-033 | Lock closed days; authorized corrections through audited adjustments. |
| DEC-034 | E-commerce operates 24/7; fulfillment follows configurable business hours. |
| DEC-035 | Configurable tax engine with product and service-specific rules. |
| DEC-036 | Tax-inclusive customer prices by default, with configurable invoice breakdown. |
| DEC-037 | Registered customer tiers plus configurable quantity-based eligibility. |
| DEC-038 | Negotiated discounts within configurable limits; higher discounts require approval. |
| DEC-039 | Below-cost sales blocked by default; exceptional director approval required. |
| DEC-040 | Credit sales restricted to identifiable customers with approved credit eligibility. |
| DEC-041 | Configurable customer credit limits with exceptional approval. |
| DEC-042 | Partial and full debt settlement with repayment history. |
| DEC-043 | Traceable customer deposits separate from debts. |
| DEC-044 | Quotations with configurable validity and approved price revisions. |
| DEC-045 | Draft sales do not reserve stock by default; authorized explicit reservation supported. |
| DEC-046 | Unpaid preorders use configurable temporary reservations with expiry and authorized extension. |
| DEC-047 | Reserve goods on verified online payment; deduct physical stock on fulfillment. |
| DEC-048 | Configurable delivery zones, fixed rates and manual quotations. |
| DEC-049 | Separate installation equipment, materials, labour and transportation charges. |
| DEC-050 | Configurable installation deposits, milestone payments and final balances. |
| DEC-051 | Product-specific warranties with serial number tracking where applicable. |
| DEC-052 | Returned goods available for resale only after inspection and authorized acceptance. |
| DEC-053 | Refund via original payment method where practical, with authorized alternatives. |
| DEC-054 | Central configurable approval workflows with amount and permission limits. |
| DEC-055 | Director-only business settings, with explicitly delegated low-risk settings. |

## Operational interpretation
- Keep actual creation/payment/fulfillment timestamps distinct from operational and accounting dates. A closed operational day must not prevent online ordering or receipt of payment notifications. Handle late events without silently rewriting locked records; posting rules remain to be specified.
- Historical sales preserve price, discounts, taxes and other applicable terms. Tax rates and exemptions must be verified before production use; no tax rate is approved here.
- Customer advances and debt settlements are distinct from new revenue. All amounts and changes must be traceable. Exact accounting recognition and journal posting rules are deferred to SCZ-01P.
- A paid but unfulfilled online order is not available stock. A reservation must never exceed available stock. Temporary payment reservation expiry, late payment conflicts, partial fulfillment and cancellation are to be specified in SCZ-01M/P.
- Returned goods must be segregated until inspection. Refunds must be linked to original transactions. Statutory rights take precedence over company policy.
- Sensitive settings require effective dates and an audit trail. Approval workflows must be server-enforced; final authorization limits remain open.

## Git handover addition
DEC-056: For each subsequent stage/progress increment, supply a single-line Git Bash command appropriate for the actual files and existing repository. Where practical, supply the real files as well; never rely on empty placeholder files. This extends DEC-031.

## Open details
Actual business hours, close/late-posting rules, tax rates/exemptions, discount limits, below-cost valuation basis, price eligibility precedence, credit limits, quotation/reservation durations, delivery rates, milestones, warranty terms and approval thresholds remain pending in the relevant detailed subsections. No numeric defaults are approved by this document.
