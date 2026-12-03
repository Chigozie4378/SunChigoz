# SCZ-02A — Evidence-based isolation plan
Status: recommended implementation settings, pending authorization. No commands here install or configure anything.

## Settings
| Item | Proposed value |
|---|---|
| Repository | C:\xampp\htdocs\sunchigoz (unchanged) |
| PHP | Supported PHP 8.5 x64 NTS ZIP; 8.4 only for proven incompatibility |
| PHP location | C:\sunchigoz-runtime\php85 |
| INI / extensions | Independent php.ini and ext; explicit -c and verify scanned INIs; no shared DLLs |
| Composer | C:\sunchigoz-runtime\composer\composer.phar; isolated Composer home/cache; explicit PHP |
| MySQL | Community Server 8.4 LTS x64, official ZIP preferred for controlled side-by-side install |
| MySQL binary directory | C:\sunchigoz-runtime\mysql84 |
| MySQL configuration | C:\sunchigoz-runtime\mysql84-config\my.ini, explicit service defaults-file |
| MySQL data | C:\sunchigoz-runtime\mysql84-data, newly initialized only |
| Windows service | MySQL84SunChigoz, least privilege, initially manual start preferred |
| DB endpoint | 127.0.0.1:3307 after recheck |
| X Protocol | Disable if unused; otherwise bind loopback on distinct available port |
| DB names | sunchigoz_dev, sunchigoz_test (create in F; distinct credentials/guard) |
| PHP FastCGI | Candidate 127.0.0.1:9001, supervised external process if mod_proxy_fcgi selected |
| Local URLs | https://sunchigoz.test and https://inv.sunchigoz.test (E) |
| Alternative isolated Apache | Loopback 8080/8443 if shared Apache cannot be safe; URLs include port and require review |
| Node/npm | Existing baseline adequate; maintained pinned Node release in G, prefer 24 LTS isolated if needed |

All candidate paths must be checked for existing data before creation, and candidate ports checked with existing services operating. Do not overwrite anything, change global PATH, use MariaDB data, change existing ports or run an installer that reconfigures legacy services. New runtime patch versions and digests to be recorded in B/C/G. MySQL and FastCGI loopback only, no public firewall openings. Credentials generated/entered locally and never printed or committed. Use mysql CLI with explicit host/port and correct binary rather than assume bundled phpMyAdmin support. Dedicated DB runtime account and migration/admin account in F. MySQL runtime memory sized conservatively.

## Web isolation choice and prerequisite
Preferred: retain XAMPP PHP 8.2 mod_php for existing applications; route only SunChigoz public entry requests to separate PHP 8.5 FastCGI via verified compatible module/handler. Do not replace mod_php or load two PHP modules. Apache mod_proxy_fcgi does not launch PHP; supervised process lifecycle and explicit configuration required. If not feasible or acceptable with legacy Apache security risks, use separate supported Apache/PHP web runtime on unused loopback ports; no global changes. Even a separate web runtime cannot protect the repository from existing XAMPP default document roots by itself.

Critical sequencing safeguard (DEC-077/079/081/082 and SCZ-01F): before SCZ-02C introduces any private files, implement and verify narrowly scoped deny protection of the SunChigoz repository through existing default HTTP/HTTPS hosts, aliases, direct IP, alternative paths and inherited directory rules. Obtain explicit authorization before touching Apache; back up and hash affected config. Do not expose a PHP diagnostic file under htdocs. If protection cannot be verified, keep scaffold outside web roots until approved relocation or safe merge. E then opens only intended public directory/entry via correct hosts, validates unknown hosts and trusted HTTPS and retests defaults. No change of approved architecture implied.

## B preflight and execution order (after approval only)
1. Verify existing services/processes, proposed runtime paths and ports with normal XAMPP operation. Inventory FastCGI module binaries and active handlers/includes; review effective config with authorized safe syntax/module/vhost checks. Record hashes of legacy config and compare after work. Establish non-mutating existing-project smoke baselines with user, avoid real transactions.
2. Obtain official supported PHP/Composer/MySQL artifacts; verify publisher signatures/checksums as available, record manifest. Extract new runtimes outside htdocs. Never modify old directories. Explicit PHP and isolated config; verify binary and modules incl PDO MySQL/intl/zip/bcmath/gd/sodium. Test web SAPI using temporary isolated harness outside htdocs, not production or public diagnostic endpoint. Remove harness after test.
3. Initialize only new MySQL data dir, register uniquely named Windows service with explicit config; verify service identity and classic endpoint 3307; ensure X Protocol absent or loopback; prove real MySQL 8.4 version and separate data dir using authorized local connection. Do not change MariaDB configuration, data, users or service. Defer app database setup to F.
4. Validate coexistence (legacy PHP/Apache and MariaDB still function; new PHP and MySQL independent; verify no changed legacy config unless specifically authorized protection). Reconcile safe repository protection before C. Stop on errors and report actual test evidence.
5. Before any repository edits, verify live origin and branch protection/privacy where available; clean/current main; create authorized short-lived feat/scz-02-environment branch. No force push or create-project in nonempty repo. Preserve docs and history, CI and PR standards apply; no Git writes in A.

## Acceptance matrix
| Check | Status / stage |
|---|---|
| Actual environment inventory and report | A complete based on supplied output |
| Port and path recheck with XAMPP operational | B preflight pending |
| PHP 8.5 CLI, isolated INI, extensions, Composer | B pending |
| Separate PHP web SAPI probe | B pending |
| MySQL service, identity, data directory, loopback/X protocol | B pending |
| Existing projects baseline and coexistence | B pending; repeat E/I |
| Default host repo protection | Before C; full host tests E |
| Actual Laravel boot and tests | C pending |
| Trusted HTTPS, host isolation, no private files accessible | E pending |
| Dev/test DB credentials and actual MySQL integration | F pending |
| Node build/locks, lint/test | G pending |
| CI, remote/protection and release gates | H/I and R0 later |

## Rollback scope (design only)
B deployment/rollback commands will accompany the authorized implementation package. Stop/remove only the newly registered service and new FastCGI process as applicable; preserve new data unless explicitly disposable and approved. Restore only changed, backed-up Apache config files if relevant, validate syntax and recheck legacy services/projects. Never stop/delete existing MariaDB service, overwrite data directory, remove existing XAMPP or reset unrelated Git state. No rollback command required in A because no environment change was applied.
