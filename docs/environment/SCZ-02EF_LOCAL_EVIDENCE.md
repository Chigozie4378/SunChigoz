# SCZ-02E/F — Local execution evidence

Automated gates completed on 2026-12-03 against SCZ-02D baseline 06aea0de7856676c8223cd6abdecae78820a8978. See console output for exact PHPUnit totals. Manual legacy application smoke tests and reviewed commit/acceptance still required.

- Existing XAMPP Apache/MariaDB and MySQL listener ownership; original Apache guard and 72 access denial checks, legacy HTTP/HTTPS dashboards, selected runtime hashes and persistent PATH unchanged.
- Independent Apache process on loopback 8080/8443; PHP 8.5.13 CGI/FastCGI on 9001; both trusted HTTPS entry points, HTTP redirects, cookies and health/API contract verified; dedicated private paths/unknown hosts denied.
- MySQL 8.4.13.1 on 3307; separate dev/test schemas, distinct root-free runtime/migration users, TLS, actual Laravel database queue and rolled-back probes, cross-schema denial and absence of runtime DDL grants. Queue migrations only.
- Composer lock preserved; platform validation and online security audit passed; Pint, PHPStan and full offline PHPUnit suite passed.
- HF01: PowerShell baseline function alias conflict corrected. HF02: Laravel database config isolation restored and exposed test runtime credential rotated. HF03: Windows FastCGI handler separator corrected; local Schannel probes tolerate unavailable revocation distribution points, retaining CA and hostname validation.
- No production deployment, live payments, authentication, frontend dependency installation or existing database modification. R0 outstanding.
