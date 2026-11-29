# SCZ-01A — Business identity, vision and application scope

Status: Approved | Specification version: 1.0.1 (SCZ-01R theme amendment)

## Identity and scope
SunChigoz is a single-company business platform, with a public storefront at `sunchigoz.com` and a secured management portal at `inv.sunchigoz.com`. The primary market is Nigeria; default currency NGN, business timezone Africa/Lagos, and language English. These locale defaults are working specifications. The project identifier is SCZ. The company will start with one branch and support future expansion; it is not a multi-tenant commercial software product.

The business sells solar, renewable energy and related electrical products to retail, wholesale and bulk customers. It provides installation and maintenance, office pickup, delivery and on-site installation. Full integrated accounting, warranty claims, serial numbers, repairs, internal AI and customer-facing AI are in scope. Future capabilities may be delivered in separate releases.

## Approved UI/UX requirements
- Premium, modern clean-energy technology appearance; responsive public and management interfaces.
- Six native selectable appearance modes in both portals: White & Blue, Blue & White, Green & White, White & Green, Dark Blue & White and Dark Mode. First colour dominates paired themes. Defaults: White & Blue management, Green & White storefront. Shared tokens; final palette and logo pending design review. DEC-227 supersedes DEC-011. Premium public pages including Home, About, Services and Contact use configurable shaped and coloured backgrounds (DEC-228).
- Custom modern management sidebar, not dependent on AdminLTE; expanded, compact and fully hidden states proposed. The selected sidebar state must persist across navigation, refresh and logout/login.
- Sidebar search filters authorized navigation links only. Separate navbar global search covers authorized application pages and records, with backend permission enforcement and no disclosure of restricted records.
- Shared modern date/calendar components and responsive record tables. Detailed layout, preferences and accessibility specifications are deferred to SCZ-01R.

## Architecture and scope boundaries
Logical divisions: Commerce, Inventory, POS, Finance, Energy, After-Sales, Intelligence, Administration. The modular monolith, PHP MVC / Mini Laravel, MySQL, and server-rendered public pages with interactive components are the working architecture direction, subject to detailed review in SCZ-01E. No coding authorized at this stage.

## Approval references
DEC-001 through DEC-015 in `../DECISIONS.md`. All ten submitted business choices and the additional UI requirements are approved. Proposed architecture, performance targets and detailed acceptance criteria are not yet finalized.
