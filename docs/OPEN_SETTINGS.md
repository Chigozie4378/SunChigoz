# Outstanding implementation settings and evidence

No deferred S/T or other subsection decisions remain. These items are not unapproved blueprint policies; they are implementation-level values, feasibility questions or evidence required before the relevant release. No default money amount, tax rate, actual credential, provider or purchase is authorized here. Owners below are proposed accountable roles; user may designate individuals later.

| Setting / evidence | Owner | Resolve by | Required output |
|---|---|---|---|
| Existing XAMPP, executable versions, PATH, ports, Windows services, repository status | Developer | SCZ-02A | Resolved: see environment/SCZ-02A_ENVIRONMENT_REPORT.md and SCZ-02B_COMPLETION.md |
| Supported PHP 8.5/8.4 and Laravel 13 patch versions, Composer, Node, package compatibility | Developer | SCZ-02B/C/G | PHP 8.5.13 NTS and Composer 2.11.3 verified; Laravel/Node exact patch and lockfiles pending C/G |
| MySQL 8.4 installer, data directory, unused loopback port, users | Developer | SCZ-02B/F | MySQL 8.4.13.1, separate service/data, loopback 3307 verified; dev/test users and schemas pending F |
| HTTPS local CA and virtual hosts, repo exposure through htdocs | Developer | SCZ-02E | Default-host repository protection is prerequisite to C; trusted host validation and final routing pending E |
| Company/site configuration, main branch/warehouse, terminal/register identifiers | Director | SCZ-02–04 | Validated initial configuration; no actual secrets in repo |
| Device certificate issuance, renewal, TPM, browsers, revocation, MFA, emergency recovery | Developer/director | SCZ-03 | Fail-closed feasibility proof and documented enrollment/recovery |
| Exact RBAC permission registry, scopes, separation exceptions and sensitive approval policy | Director | SCZ-04 and relevant feature | Reviewed grants; no default financial exception |
| Final six palettes, logo, fonts, photography, CMS shape controls, responsive prototypes | Director/Digiter | SCZ-05 | Approved design tokens and representative screen designs |
| Exact schemas, constraints, indexes, quantity precision by unit and numbering formats | Developer/director | Before each domain migration | Reviewed data dictionary, migrations, tests and compatibility |
| Landed cost classification, allocation exceptions, valuation rounding and cost corrections | Accountant/director | SCZ-07–09/R1 | Approved posting templates and reconciled scenarios |
| Stock adjustment thresholds, count policies, low-stock levels, expiry/extension durations | Director | SCZ-09/16–18 | Configurable, approved operational settings |
| Credit limits, exposure, due dates, discount limits, price floors and approval thresholds | Director/accountant | Before relevant R1 workflows | Approved per-scope policy with default deny |
| Receipt auto-selection rules, printer mappings, agent authentication and browser fallback | Director/developer | SCZ-16/R1 | Hardware proof and retry/reprint tests |
| Cash register floats, business-day closing, reconciliation exceptions and accounting periods | Director/accountant | Before R1 | Operating procedure, opening balances and tests |
| Applicable Nigerian tax treatment, revenue recognition, chart of accounts, financial and statutory retention, data protection/legal holds | Qualified accountant/legal adviser/director | Before applicable live operation | Verified current rules and approved accounting/privacy policies; no assumed tax rate |
| Provider merchant accounts, supported capabilities, webhook/authentication/reconciliation and sandbox | Director/developer | SCZ-17/R3 | Verified official contracts, controlled tests, live approval; no provider presumed integrated |
| Delivery zones/rates, order tracking, returns policy, warranty and service scheduling | Director | SCZ-18–19/R2–R4 | Customer-facing policies respecting statutory rights |
| Hosting provider, Linux release, DNS, TLS, staging isolation, resource sizing, backups and monitoring | Developer/director | Before staging/production | Verified capacity, encrypted off-server backup, restore drill, manual promotion |
| Security log/technical log retention (12 months/90 days provisional), legal holds and off-server audit checkpoints | Director/developer | Before R1 | Privacy/legal review, tamper detection and storage tests |
| Solar datasets, equipment specifications, formula validation, installation standards | Qualified solar professional/developer | SCZ-22/R4 | Versioned formulas and tested compatibility; no unsafe recommendations |
| AI vendor, privacy/retention, budgets, scoped retrieval and adversarial evaluation | Director/developer | SCZ-23/R5 | Approved data policy, no autonomous business writes, failure isolation |
| Representative dataset, concurrency, network, measurement protocol, p75/p95 budgets, accessibility, coverage and restore evidence | Developer/director | Each relevant gate; SCZ-24 consolidation | Recorded test evidence, no fabricated pass; 80% changed domain/service provisional coverage |
| Advanced service/warranty phase placement and public calculator release timing | Director | Roadmap review before dependencies | Explicit scheduling without changing early serial/warranty commitments |

Approved targets: database RPO 15 minutes and RTO 4 hours; initial production planning capacity 4 vCPU, 8 GB RAM, 100 GB; public p75 LCP <=2.5s, INP <=200ms, CLS <=0.1; management common read p95 <=1s, internal checkout p95 <=2s (excluding external payment/printing), connected notification delivery p95 <=3s. Targets are not verified results. Final approval of the blueprint does not waive these gates.
