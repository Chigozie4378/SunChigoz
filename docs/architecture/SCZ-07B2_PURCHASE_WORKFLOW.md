# SCZ-07B.2 — Consignment and invoice draft workflow

Baseline: `ff5745d332ff0cf71487e87436b20698ecaa2cde` (user-provided committed SCZ-07B.1 archive). Candidate, not formal acceptance.

## Scope and decisions

- FR-PUR-001: branch-scoped consignment with vehicle/description, arrival date and an active receiving warehouse from Organization's owner contract. Multiple supplier receipts may link to one group. Standalone invoices remain supported; earlier drafts are not inferred into groups. Group creation has a branch-scoped request key and digest.
- FR-PUR-003: use existing exact rounded billed line amounts, sum them, subtract an explicit invoice-wide discount and add an explicit additional tax amount. Do not add already-included tax again. No floating point. Reject negative or overflowing totals. These are invoice draft amounts, not liability or landed cost allocations. Per-line tax/discount, tax policy and allocation are still open.
- FR-PUR-008: drafts only; optimistic version check and transactional replacement of unposted lines; retain complete before/after snapshots in the purchase audit. Cancellation requires a reason, retains original lines, and makes the draft non-editable. No group finalization or reopening in this slice.
- Inline stock product creation uses Catalogue's owner validation and automatic/custom SKU allocator. The modal saves the product immediately, independently of the draft; cancelling the draft does not remove it. Existing purchase and catalogue write/read permissions are both required. Advanced attributes/content stay in Catalogue. No routine extra TOTP prompt. Current Director-only access is retained; manager operational grants remain open under earlier identity acceptance gates.
- The internal ID is the existing unique opaque public ID (displayed with SCZ- prefix when supplier reference is missing). Nullable supplier reference preserves the existing unique index for non-null references. Existing drafts keep their references, lines and request digests; new fields default to draft, zero adjustments, version one, no group and no invoice date. Legacy request digest compatibility is retained. A cancelled receipt reserves its external reference pending controlled correction policy.
- Date field uses a shared styled browser-native date control, not yet a universal custom calendar. The 250-row engineering bound remains; per-line adjustments will need a safe structured submission strategy. Groups and suppliers are loaded as existing branch/master lists; large-list pagination and more advanced table filters remain open.

## Migration and verification

Forward migrations 000031 and 000032. No destructive down migration; retain verified database backup. Test schema is migrated and the isolated integration fixture runs before development schema migration. State guard checks for partial column changes. Existing certificate, runtime, static boundary, PHPStan, PHPUnit, frontend, dependency and Apache probes retained.

Browser: create one consignment, save two supplier invoices (one without external number), inspect group history; use automatic and custom SKU inline creation; test tax/discount, edit, stale edit and cancel; confirm previous standalone draft remains readable and no stock, liability or accounting posting occurs. Verify denied Catalogue and Purchase write paths. Hosted CI and actual browser checks remain required.

## Not implemented

Physical receipt verification, supplier discrepancy reason, shared expense entry, actual receiving, group finalization/reopening, stock and financial posting, landed cost/pricing (08), line-level adjustments and system-wide custom calendar. R0/R1 remain open. No existing approved requirement removed.
