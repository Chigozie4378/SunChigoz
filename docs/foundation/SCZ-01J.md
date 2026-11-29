# SCZ-01J — Roles, Permissions and Approval Workflows

Status: DRAFT / pending approval | Version 0.1.0 | Approved baseline DEC-001–118; SCZ-01I draft reviewed alongside this file.

## J.1 Identity and role principles
Initial roles Director, Manager, Digiter, Staff, Cashier, Accountant. Only director creates/edits/blocks staff, assigns roles and branch scope, manages sensitive business settings and grants permission exceptions. Director full business access subject to mandatory invariants, locks, audit and separation-of-duty policies; no bypass of genuine payment confirmation or journal balancing. Manager inherits eligible Staff and Digiter capabilities within assigned branches, not Director, Cashier or Accountant. Director toggles permissions at page/action level, but protected director-only actions cannot be delegated unless an earlier approved rule expressly allows it (e.g. selling price delegation, low-risk settings, warehouse management). One primary role per employee initially recommended, with explicit narrowly scoped grants; avoid privilege accumulation. Distinct service identities for background processing; no human account impersonation. Customers are separate from staff RBAC.

## J.2 Authorization model
Role-based permissions with branch, warehouse/register, ownership, action and field restrictions plus transaction-state rules (RBAC plus contextual policy). Deny by default, explicit denial overrides grants except immutable protected director capabilities as defined. No role-name-only or frontend-only checks. Permissions on routes, policies and owner services, including API, search, notification delivery, export, files, jobs and SSE. Server decides accessible branches from assignment, never browser branch input. User permission changes invalidate cache/version and active access; no stale SSE access. A role grants capability, not approval for any specific transaction. Director cannot grant protected authority indirectly via role edits. Manager role template composed from eligible permissions; deny/override rules reviewed when inherited templates change. Digiter company-wide public CMS scope separate from branch stock/sales. Accountant reporting scope assigned; default read financial data and propose/post authorized accounting entries after P definition, not alter source transactions. Cashier confirms payment through Payments services, not directly editing sales. Staff own sales history only by default; online/preorder and queue views appropriately scoped. Director may explicitly expand safe scope. Only authorized staff see cost and profit; public never sees internal cost.

## J.3 Provisional permission matrix
Y=default within scope; D=explicit director delegation/approval; R=read only; -=not granted by default; * = detailed N/P rules pending. Director column full access subject to mandatory business rules and distinct approval requirements.

| Operation | Director | Manager | Digiter | Staff | Cashier | Accountant |
|---|---|---|---|---|---|---|
| Employee accounts/roles/devices | Y | - | - | - | - | - |
| Branch creation/suspension | Y | - | - | - | - | - |
| Warehouse administration | Y | D | - | - | - | - |
| Catalogue operational product master | Y | Y | R | R | - | R |
| Public descriptions, media and CMS | Y | Y | Y | - | - | - |
| Group purchases and finalize | Y | Y | - | - | - | R |
| Correct finalized supplier receipt | Y | - | - | - | - | R |
| Selling price changes | Y | D | - | - | - | R |
| Cost prices/profit | Y | Y | - | - | - | R |
| Stock view | Y | Y | R* | R | - | R |
| Stock adjustments/transfers | Y | Y* | - | - | - | R |
| Create sales and drafts | Y | Y | - | Y | Draft only* | - |
| Own sales history | Y | Y | - | Y | R* | R* |
| All sales history within branch | Y | Y | - | D | R* | R |
| Update pending unconfirmed payment plan | Y* | Y* | - | Y* | - | R* |
| Confirm/reverse manual payment | Y* | - | - | - | Y* | R* |
| Cash register reconciliation | Y* | - | - | - | Y* | R* |
| Order/preorder fulfillment | Y | Y | - | Y* | - | R* |
| Credit eligibility/limits | Y | D | - | - | - | R |
| Returns/replacements | Y | Y* | - | D* | - | R |
| Refund approval/disbursement | Y* | D* | - | - | D* | R* |
| Accounting journal operations | Y* | - | - | - | - | Y* |
| Business policy management | Y | D (low-risk only) | - | - | - | - |
| Audit/security logs | Y | D (scoped) | - | - | - | D (financial) |

No matrix entry is a new approved grant. A Director must use authorized confirmation workflow and cannot assert money received without verification; high-risk self-approval restrictions below remain proposals. Cashier draft permission reflects original request; cashier may save a draft but not finalize POS by default. Digiter catalogue authority is limited to website attributes, media, brands/categories as approved; exact shared master edits in L/O. Staff may settle/return only if later explicitly approved; preserve manager access as originally required. Accountant/cashier details remain incomplete pending P.

## J.4 Permission registry and director interface
Stable keys e.g. `staff.create`, `devices.approve`, `roles.assign`, `purchases.finalize`, `purchases.correct_finalized`, `pricing.retail.update`, `inventory.adjust.request`, `inventory.transfer.dispatch`, `sales.create`, `sales.view_own`, `sales.view_all`, `payments.plan.update`, `payments.manual.confirm`, `payments.manual.reverse`, `cashier.register.close`, `refunds.approve`, `refunds.disburse`, `accounting.journal.post`, `reports.profit.view`, `cms.publish`, `audit.view`. Module registry owns codes and descriptions; migrations seed new permissions as denied until approved. Group by module/page/action, show effective grants and inherited sources, branch scopes, protected actions and pending changes; action-level toggles and impact preview, audit diff, reason, fresh MFA. Page view does not imply create/edit/delete/export or underlying field access; disabling page permission blocks page but service capabilities separately defined. Sidebar/global search/notifications adapt to effective grants, never security boundary. No automatic broad wildcard grants for new permissions. Role changes cannot deactivate last active director without an approved succession procedure.

## J.5 Approval workflows
Central approval engine with action type, source entity and version, requester, amount/currency, branch, applicable policy version, required approver permission, threshold, reason, evidence references, expiry, approved/rejected/expired/executed state and audit. Approval binds to exact payload/version; changed amount/branch/items invalidates approval. Approval and execution are separate; revalidate current permissions, resource state, funds and locks under transaction. A single approval is consumed once. High-risk financial/stock/permission changes should separate requester and approver, prevent self-approval where two authorized people exist; for initial single-director business, explicitly define permitted exceptional owner decisions requiring fresh MFA, reason and audit; no hidden bypass or fake second approver. Director-only below-cost and finalized purchase correction preserved. Approval does not prove a bank transfer or physical receipt of cash. No staff-side reduction of confirmed payments; cashier reversal only within approved rules. Gateway-verified payment not reversed by status toggle. Closed-day corrections through audited adjustments. Thresholds and final maker-checker roles in K/N/P.

Example workflow: staff requests discount beyond limit -> system records price/amount/version -> eligible manager/director evaluates -> approval bound to transaction -> checkout revalidates and consumes approval -> accounting/stock post normally. If price or quantity changes, approval invalidated. Refund workflow separates approval and actual payout, with recovery and reconciliation. Inventory transfers require dispatch/receive and inter-branch approval per DEC-023. No approval permits negative stock or unbalanced journal.

## J.6 Proposed data and test plan
Roles, permissions, role_permissions, user_roles (schema can support future multi-role without enabling it), user_branch_assignments, optional explicit scoped user grants/denials, approval_requests/actions, permission change audit, policy versions; separate device/identity and cashier ownership. Use explicit constraints, no stored plaintext credentials. Tests: role/branch/field denial, direct ID/API/SSE/export authorization, manager cannot inherit cashier/accountant/director grants, Digiter cannot edit financial data, staff cannot see another staff's sales unless explicitly granted, direct permission change takes effect, protected rules cannot be delegated, stale approval invalidated, duplicate execution blocked, requester/approver separation, cashier cannot alter verified provider transactions, system jobs cannot act outside their narrow purpose, director cannot bypass business invariants. No implementation/test execution yet.

## J.7 Decisions pending (recommended first)
J1. Role assignment: one primary role plus narrowly scoped director-granted exceptions; protect excluded roles / multiple roles with explicit conflict/deny rules and protected-role separation.
J2. Manager inheritance: Staff and Digiter eligible permissions only, branch scoped, director can restrict/delegate permitted actions; never automatically inherit Cashier/Accountant/Director / standalone Manager template with equivalent eligible permissions, no live inheritance.
J3. Permission control: director page/action/field/scope controls, deny by default and protected non-delegable capabilities / same with only role-level configuration initially, user exceptions deferred.
J4. Staff history: own completed sales and assigned pending tickets/orders, authorized branch scope / all branch sales read-only with sensitive fields masked (would revise own-history baseline).
J5. Cashier authority: confirm/reverse eligible manual payments and manage assigned registers; save draft only, no independent POS checkout / same without draft creation (would revise original cashier draft requirement).
J6. Approvals: maker-checker for sensitive operations with documented single-director exceptions where permitted, fresh MFA and audit / strict distinct requester and approver for all high-risk actions; requires sufficient personnel before use.
J7. Accounting access: scoped financial reads and authorized accounting operations, never rewrite source sales/payments/stock; detailed P rules pending / read and propose only initially; director posts approved accounting adjustments until P implementation.
J8. Permission changes: immediate scope revalidation, session/token invalidation where required, fresh MFA for sensitive changes, audit and last-director protection / same plus second-person review for high-risk privilege grants when feasible.

Open: exact role matrix, user exceptions, refund/disbursement/credit/cashier/manual card authority, reversal/closing rules and thresholds; no credit exception approved yet; detailed role dashboards, customer privacy, account recovery and audit retention pending I/K/N/P/T. All J options and matrix are draft except established A–H decisions.

Reference: OWASP Authorization Cheat Sheet https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html ; Laravel 13 authentication https://laravel.com/framework/docs/13.x/authentication ; OWASP transaction authorization https://cheatsheetseries.owasp.org/cheatsheets/Transaction_Authorization_Cheat_Sheet.html .
