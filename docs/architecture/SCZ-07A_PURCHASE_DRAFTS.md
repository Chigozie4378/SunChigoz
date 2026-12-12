# SCZ-07A — Supplier and purchase draft candidate

Status: proposed overlapping local implementation, not phase or release acceptance. SCZ-03/04, SCZ-05, SCZ-06, R0 and R1 remain open.

## Scope

- SCZ-06D: local image previews for single and bulk upload, bounded object URLs released on removal/clear; Gallery-only `img-src blob:`. Audited media metadata rename with stale-name guard; stable IDs, file digest, attachment relationships and original creation history unchanged. Media delegates Catalogue-owned association and existing catalogue event writes through `MediaAssociations`; reads are projections. No new media permission or file storage exposure. Current director-only Catalogue permissions retained.
- SCZ-07A: central supplier identity, name duplicate guard, editable contact details with version guard, branch-scoped purchase draft list/detail, ten-line keyboard-accessible entry grid. Catalogue `PurchaseProducts` owner read contract provides active stock-item lookup by SKU/barcode or name/model/brand suggestions. Exact SKU/barcode resolution rejects ambiguity. Product IDs and unit conversion snapshots stored with every draft line; one transaction, no partial writes. Billed quantities and unit costs stored as decimal(19,6); line amounts decimal(19,2), half-up per-line draft preview, no float arithmetic. Replayed identical request keys return success without a second draft; changed payload rejected. Same supplier invoice reference cannot be drafted twice in the same branch. No implicit product creation.
- Identity owns separate purchases.read/manage grants, provisioned to Director only in this candidate; explicit denies and live device-bound MFA session required. No repeated fresh TOTP for routine draft entry. Navigation is permission-scoped; every action separately authorizes.

## Deliberately not implemented

Draft editing/cancellation and larger/dynamic grid, inline catalogue creation and supplier selection autocomplete, invoice-level total/discount/tax, invoice attachments, physical receiving location and verification, short/damaged/billed/agreed quantity reconciliation, landed cost allocation, supplier cost trend review, controlled corrections, actual stock or accounting posting, supplier payable ledger/settlements, and Manager delegation. These require later slices and approved dependent owner contracts. There are no posting or settlement endpoints. No warehouse balance or ledger writes occur here. Drafts are saved snapshots in this slice, not legally posted invoices.

## Traceability

DEC-143/144 (exact product identity, unit snapshots); DEC-146/147 (billed capture only; receiving/reconciliation remains open); DEC-148–150 (not implemented); DEC-153 (not implemented); FR-PUR-001–009 remain open pending full requirements and acceptance. SCZ-06B inline purchase creation requirement remains open. Review supplier name uniqueness, invoice reference policy and monetary rounding with Director/accountant before operational posting.

## Acceptance

All original foundation and isolated MySQL integration gates remain mandatory. Confirm browser preview, rename persistence and existing attachments; supplier create/edit, search, draft input, replay, amount, audit, branch visibility and no stock/financial effects. Hosted CI and exact verified tree before commit. Test data only until release gates are accepted.
