# SCZ-02B — Runtime acceptance record

Accepted 2026-11-30 by the user following automated verification and manual smoke tests. SCZ-02A was accepted before B was authorized. Source: sanitized console outputs and explicit manual regression confirmation in the development conversation. Not an independent re-execution of Windows tests.

## Installed environment
| Component | Evidence |
|---|---|
| PHP | 8.5.13 x64 NTS; isolated INI; 19/19 extensions; CGI executable version checked; no startup warnings after HF04 |
| Composer | 2.11.3; PHP 8.5.13; exit 0; isolated PHAR |
| HTTP | Actual loopback PHP 8.5.13 cli-server request with matching configuration/extensions; not final Apache FastCGI |
| MySQL | 8.4.13.1 Community Server; authenticated VERSION_WITH_UPDATE() returned 8.4.13.1 (VERSION() returned 8.4.13) |
| Service | MySQL84SunChigoz; manual startup verified by guard; monitor PID 40160, listener PID 25504 at test time |
| Network | Exactly one dedicated listener 127.0.0.1:3307; SQL port and bind address match |
| Data | C:\sunchigoz-runtime\mysql84-data\ |
| Authentication | Temporary root password replaced; subsequent authenticated root@localhost query succeeded |
| Encryption | TLS_AES_128_GCM_SHA256; encryption demonstrated, not server certificate identity verification |
| X Protocol | Active mysqlx plugins = 0 |
| Legacy | Ports 80, 443, 3306 owned by expected XAMPP executables; dashboard HTTP 200; selected files, hosts, services, persistent PATH and Git baseline matched |

Preflight: Windows 11 Home x64, 11.83 GiB RAM, 51.41 GiB free at inspection, Visual C++ x64 installed; mod_proxy and mod_proxy_fcgi binaries present, mod_fcgid absent. Existing PHP 8.2.12 TS, Apache 2.4.58 and MariaDB 10.4.32 retained. PHP and Composer SHA-256 and MySQL MD5 plus detached GPG signature passed; pinned fingerprint BCA43417C3B485DD128EC6D4B7B3B788A8D3785C. GPG trust warning was expected in isolated keyring; fingerprint and signature guard passed.

## Regression and acceptance
User reported Emma Auto Inventory, Emma Auto Cashier, Emma Auto POS and other existing database-dependent projects working normally: “All are working, We can proceed now”. This is user-confirmed smoke testing, not an exhaustive functional or concurrency suite. Automated before/after selected baseline matched. No legacy data migration, application scaffold, production changes or persistent PATH changes were reported.

## Defect and recovery history
| Fix | Resolution | Actual evidence |
|---|---|---|
| HF01 | Official Oracle HTTPS signing key instead of keyserver | Key retrieved; agent issue remained |
| HF02 | Public-key verification without agent | Further Windows path issue identified |
| HF03 | Relative keyring filename | Good signature and pinned fingerprint PASS |
| HF04 | Remove redundant BCMath DLL directive; robust Composer output capture; absent-service failure handling | Windows parser and corrected capture passed; clean retry succeeded for PHP/Composer/HTTP |
| HF05 | Service-process tree listener verification and four-part binary version | Existing initialized DB resumed; loopback listener and full version verified |

The incomplete pre-HF04 runtime was quarantined at C:\sunchigoz-runtime-quarantine-20261130-054704; no data deleted. Do not delete or restore it as part of closure. No fresh installation of the fully combined local installer has been demonstrated: HF05 was exercised in resume/verify mode. The exact v1.0.1 + HF01–HF05 scripts can be archived locally with the closure export helper; no baseline, runtime archives, passwords, logs, private data or GPG working directories in that export.

## Decisions and settings
DEC-067/068/069, DEC-079/080, DEC-229–236 and DEC-244 remain binding. All 244 decision rows and 165 requirements preserved; no new policy IDs. Runtime directory C:\sunchigoz-runtime; PHP php85, Composer composer, MySQL mysql84, mysql84-config/my.ini, mysql84-data. Global PATH unchanged; use explicit executables and process-local environment. Initial planned buffer pool 256 MiB and 50 connections, LocalService, disabled named pipe/shared memory/local infile: not individually evidenced in final SQL output; verify if required. Root is not an app account. Separate dev/test users and databases remain SCZ-02F.

## Remaining safeguards
SCZ-02C authorized to begin by acceptance; first protect the repository against HTTP/HTTPS exposure under default htdocs before adding Laravel or .env. Confirm effective Apache config and narrowly scoped change, back up and test deny rules and existing projects; do not replace mod_php. Final local host routing, TLS trust and FastCGI are SCZ-02E. Framework exact patch/lockfiles, CI, remote protection, and R0 evidence remain pending. No real trading or production deployment.

The SCZ-02B rollback and verify scripts compare the original clean main commit and Apache hashes. After documentation commits or authorized Apache edits those original checks are intentionally stale; do not run the old rollback as a routine post-stage operation. A later rollback needs a reviewed stage-specific baseline and preservation of any new DB data. Original evidence remains valid for the time tested.
