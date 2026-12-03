# SCZ-02C — Laravel initialization evidence

Status: automated foundation checks passed locally; source committed and pushed at 6800bfb. Manual preview/legacy smoke-test confirmation and formal acceptance pending.

- SCZ-02A/B accepted; SCZ-02C.1 repository guard applied and 72/72 probes passed before scaffold.
- Skeleton: laravel/laravel 13.11.0; actual framework: 13.44.1; PHP 8.5.13 NTS; Composer 2.11.3.
- Exact dependency resolutions recorded in composer.lock; Composer platform checks, locked audit, Pint, PHPUnit and real loopback HTTP / and /up passed in temporary and integrated app.
- 72/72 Apache denial probes repeated after integration; HTTP/HTTPS dashboards and expected listeners 80/443/3306/3307 checked.
- No .env persisted, no database created/migrated/seeded, no npm installation, no application accounts, no real transactions. Database connection deliberately unconfigured until SCZ-02F. Temporary APP_KEY scoped to each command.
- Original README, docs and Git history preserved. Starter migrations and automatic setup hooks omitted to prevent premature DB activity. Starter frontend files retained as placeholders until SCZ-02G; no frontend dependency lock yet.
- Temporary loopback-only foundation page uses plain Blade; no final branding, host routing, login or business functionality. Final FastCGI and HTTPS remain SCZ-02E.
- 244 approved decisions and 165 requirements unchanged; R0 outstanding.

Recovery: batch v1.0.1 corrected PHP_ZTS numeric detection; Composer audit initially failed on DNS resolution, then v1.0.2 resumed the installed scaffold and reran all mandatory online audit, platform, Pint, PHPUnit and HTTP checks. Both PHPUnit runs: 4 tests / 8 assertions; Pint: 23 files; zero advisories reported; 72 denial probes passed. No checks bypassed.
