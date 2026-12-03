# SCZ-02D — Local execution evidence

Automated gates passed in the operator's Windows environment. Manual legacy smoke-test confirmation, review, commit and acceptance remain outstanding.

- Baseline: 6800bfbd47c59af8fd9876068b3e26c36c98e998; branch: feat/scz-02-environment.
- PHP 8.5.13 x64 NTS; Composer 2.11.3 verified by hash; Laravel 13.44.1 preserved.
- PHPStan - PHP Static Analysis Tool [32m2.3.7[39m; level 5 analysis (app and modules) passed.
- Composer platform, validation and online locked audit passed; existing locked packages preserved.
- Pint and full PHPUnit suite passed; refer to console for actual counts.
- Actual loopback HTTP /, /up and JSON 404 passed; unique correlation headers checked.
- 72 Apache denial probes, HTTP/HTTPS dashboard and expected database listeners passed.
- No database migration, npm installation, Apache changes, persistent environment changes, push or business workflow executed by this batch.
