# SCZ-01B — Organizational structure, branches and warehouses

Status: Approved | Specification version: 1.0

## Organization
- One main branch and one default warehouse initially; one or more warehouses per branch as the business grows.
- One centralized product catalogue, customer profiles and company-wide debt accounts. One integrated company ledger with branch-level reporting.
- Central product prices with director-approved branch overrides. If no override exists, the central price applies.
- Employees and managers can operate only in branches authorized by the director. Director alone creates, suspends and configures branches; warehouse management may be explicitly delegated.
- Support both centralized and authorized branch-level purchasing, multiple independently accountable registers per branch, and a globally unique company-wide invoice sequence.
- Designated online-eligible warehouses contribute stock to the public storefront. Automatic fulfillment-branch recommendations support authorized manual overrides. Initially the main branch supplies all eligible orders.

## Inventory rules
Every warehouse belongs to a branch; stock is tracked by product and warehouse. Physical stock, availability, reservations and condition must be distinguished. Internal transfers require authorized dispatch and receiving confirmation, and approval for inter-branch transfers. In-transit stock remains traceable without double counting. Discrepancies must be flagged and resolved explicitly. Internal transfers do not create sales or new purchases. Detailed transfer policies, valuation and reservation rules are deferred to SCZ-01M.

## Access and reporting
Branch scope must be enforced on the server in addition to action permissions. Management reports must support branch-specific and consolidated views. A sales terminal, cash register and authorized device are distinct concepts. Branch selectors may be hidden when only one branch operates.

## Version control requirement
Every development stage and completed task must include meaningful GitHub version control guidance. Provide actual changed files, appropriate tests, commit message, and a one-line command where practical. Provide deployment and restoration guidance when applicable. The working repository identified by the user is `https://github.com/Chigozie4378/SunChigoz.git`, local path `C:\xampp\htdocs\sunchigoz`, Git Bash, branch `main` (reported by user; remote not independently verified).

Never commit credentials, private keys, production dumps, confidential records or generated dependencies intended to be restored from lockfiles. The private monorepo, feature branches, review rules, Conventional Commits and Semantic Versioning are proposed standards pending SCZ-01S; planning documents currently use the existing main branch.

## Approval references
DEC-016 through DEC-031 in `../DECISIONS.md`.
