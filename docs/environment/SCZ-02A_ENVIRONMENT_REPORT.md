# SCZ-02A — Actual environment inspection report
2026-11-29 | Evidence supplied by user, full diagnostic sections 01–07 | Baseline: Master Blueprint v1.0

## Observed evidence
| Component | Actual result | Disposition |
|---|---|---|
| OS | Windows 11 Home x64, version 10.0.26200, build 26200 | Suitable candidate |
| CPU | AMD Ryzen 7 PRO 5850U, 8 cores/16 logical processors | Suitable |
| Memory | 11.83 GiB | Sufficient for foundation; bound DB memory |
| C: free | 51.41 GiB | Sufficient initially; recheck before download |
| VC runtime | x64 and x86 v14.50.35719.00, installed | Prerequisite present; verify binary startup |
| XAMPP | C:\xampp, control file version 3.3.0.0 | Preserve |
| PHP CLI | C:\xampp\php\php.exe, 8.2.12 x64 ZTS, INI C:\xampp\php\php.ini, ext C:\xampp\php\ext | Cannot run Laravel 13; no in-place upgrade |
| PHP modules | Laravel required modules detected; PDO MySQL, BCMath, GD present; intl, zip, sodium absent | New independent runtime to satisfy requirements |
| Apache | C:\xampp\apache\bin\httpd.exe, 2.4.58 Win64 VS17 | Preserve existing module and configuration except narrowly authorized future protection/routing changes |
| MariaDB | C:\xampp\mysql\bin\mysqld.exe, 10.4.32 x64; my.ini in bin, port 3306, data C:/xampp/mysql/data | Preserve; never reuse data directory |
| MySQL 8.4 | Not found by diagnostic discovery | Install separately only after B approval; discovery is not exhaustive |
| Composer | 2.7.6 via C:\ProgramData\ComposerSetup\bin, invokes PHP 8.2.12 | Use isolated verified Composer PHAR with explicit PHP |
| Node/npm | 22.18.0 x64, npm 10.9.3, C:\Program Files\nodejs | Vite minimum met; pin maintained release in G |
| Git | 2.43.0.windows.1 | Functional; assess supported security patch in H or before network use |
| Hosts | No active sunchigoz.test or inv.sunchigoz.test mapping | E |

No matching relevant services or processes were returned; no Apache/MariaDB listeners were observed. This is consistent with XAMPP stopped at inspection; it does not prove all services are absent or that ports remain free. No start, stop, SQL connection or live smoke test performed.

## Apache static evidence
- Main httpd.conf: Listen 80, ServerName localhost:80, DocumentRoot C:/xampp/htdocs, directory Options Indexes FollowSymLinks Includes ExecCGI, AllowOverride All, Require all granted.
- SSL config included; Listen 443, default SSL vhost document root C:/xampp/htdocs.
- httpd-xampp.conf loads PHP 8 TS DLL and php8apache2_4.dll, PHPINIDir C:/xampp/php. Do not load second PHP module in same process.
- rewrite and ssl directives present. FastCGI/proxy FastCGI load directives not returned; module binary presence and effective configuration not verified.
- httpd-vhosts.conf is included; no active vhost declaration from that file was returned. Original template examples do not prove effective vhosts. Static inspection includes inactive files, so it is not equivalent to httpd -S/-M.
- Risk: repository and .git already under default document root. Future .env, private source/storage may be exposed absent scoped denial; exposure not tested. Protect repository before application scaffold; verify both default hosts and alternate routes in E.

## TCP snapshot
No reported listener or excluded range overlaps candidate ports 80, 443, 3306, 3307, 33060, 33070, 5173, 8000, 8080, 8443, 9001, 1025, 8025. 80/443 reserved logically for XAMPP; 3306 configured for MariaDB. 3307 and 9001 are candidates only. Recheck with legacy services running before binding; no active bind test in A. Existing excluded ranges were high-numbered (50000–64698, noncontiguous).

## Repository
- Root C:/xampp/htdocs/sunchigoz; branch main tracking origin/main.
- HEAD and cached origin/main: fca49273e628021dfc3dd75bd6bd930c3a0da474.
- Expected origin fetch/push https://github.com/Chigozie4378/SunChigoz.git matches.
- Status showed no modified/untracked entries. Tracked files: README plus 28 documents (8 supporting documents, 20 foundation specifications). Root .git, docs, README.md. Laravel scaffold, .env, .gitignore, package manifests, lockfiles, CI and dependency dirs absent.
- No live GitHub fetch, authentication, privacy setting, remote HEAD or branch protection verification. Cached origin is not live synchronization proof.

## Official verification (2026-11-29)
- Laravel 13 supports PHP 8.3–8.5: https://laravel.com/framework/docs/13.x/releases and https://laravel.com/framework/docs/13.x/deployment
- PHP Windows x64 NTS for CLI/FastCGI; compatible VC runtime: https://www.php.net/manual/en/install.windows.manual.php and https://www.php.net/downloads.php?os=windows&version=8.5
- Apache proxy FastCGI handler and external process management: https://httpd.apache.org/docs/2.4/mod/mod_proxy_fcgi.html
- MySQL Windows support, VC prerequisite and independent services: https://www.mysql.com/support/supportedplatforms/database.html ; https://dev.mysql.com/doc/refman/8.4/en/windows-installation.html ; https://dev.mysql.com/doc/refman/8.4/en/multiple-windows-services.html ; https://dev.mysql.com/doc/refman/8.4/en/x-plugin-options-system-variables.html
- Composer distribution: https://getcomposer.org/download/
- Vite baseline Node 20.19+/22.12+: https://vite.dev/guide/ ; Node lifecycle: https://nodejs.org/en/about/previous-releases

## Test evidence and limitations
Completed: actual diagnostics returned all seven sections without reported execution errors; Windows hardware/runtime, configured database port, listener/exclusion snapshots, local Git and scaffold presence inspected. Blueprint entry and SCZ-01E/F reviewed. Assessment is feasible, not an installed-environment acceptance. No app, web SAPI, MySQL login, simultaneous operation, effective Apache config, GitHub remote, or existing-project regression tests run. These are required at the appropriate future stages. No environment or repo edits performed by this package.
