# SCZ-02 — Laravel Core and Environment Setup: implementation entry plan

Status: SCZ-02A and SCZ-02B COMPLETE AND ACCEPTED; SCZ-02C scaffold technically verified and pushed (2026-11-30); SCZ-02D candidate prepared. Prerequisite fulfilled: explicit approval of consolidated SCZ-01 v1.0 on 2026-11-29 (DEC-244; FINAL_APPROVAL.md). A was read-only; B was separately authorized and accepted. Later steps beyond D remain planned. Target: foundation only, R0 prerequisite, not complete R0 or live trading. Work in short-lived feature branches with passing CI and reviewed PRs. SCZ-02C protection verified before and after scaffolding.

## Entry constraints
- Repository: existing `C:/xampp/htdocs/sunchigoz`; Git Bash path `/c/xampp/htdocs/sunchigoz`. Preserve history and any existing unrelated files. Verify actual branch/remote and worktree before edits. Never run `composer create-project` into a nonempty repo, `git init` over it, force-push, or overwrite existing application files without review.
- Keep XAMPP and MariaDB for existing projects intact. Inspect first; do not change PATH globally or replace services by assumption. Use separate supported PHP 8.5 runtime (8.4 fallback only if required by compatibility) and actual MySQL 8.4, separate data directory/service and unused loopback port. Do not reuse MariaDB data.
- Use same source code, independent configuration; private keys, .env, real records excluded from Git. Only public Laravel entry accessible; protect repo from default htdocs aliases. Local trusted HTTPS domains `sunchigoz.test` and `inv.sunchigoz.test`. Local/staging no live payments.
- Verify exact supported versions and official installation docs during SCZ-02, not assumed here. No speculative domain tables, real payments, full authentication, POS or product inventory implementation yet.

## Subsections and acceptance
| Step | Work | Exit evidence |
|---|---|---|
| SCZ-02A | Read-only Windows/XAMPP/Git inventory; inspect versions, ports, existing virtual hosts and services | Report of actual paths/versions/ports, repository state and isolation plan; no installation |
| SCZ-02B | Isolated PHP runtime and MySQL service, after review of A | Correct PHP CLI/web runtime, extensions, MySQL 8.4 identity and loopback access; existing projects smoke-tested |
| SCZ-02C | Initialize lean Laravel 13 in safe temporary directory or controlled scaffold merge | Reviewed diff preserves docs/history; pinned Composer lock, successful boot and baseline tests |
| SCZ-02D | Domain module registry, shared kernel, minimal contracts, exception/logging foundation | Boundary tests and documented example; no speculative empty directories or business tables |
| SCZ-02E | Local domains and trusted HTTPS; distinct entry points, host policies | Both hosts respond, wrong host/private paths denied; existing XAMPP projects unchanged |
| SCZ-02F | Environment configuration, isolated dev/test databases, minimal migrations and queue baseline as needed | .env.example without secrets; test DB distinct; actual MySQL integration tests, fail-closed environment guard |
| SCZ-02G | Vue 3, TypeScript, Vite, Tailwind foundation and frontend test/lint tooling | Reproducible npm lock/build, strict typing and baseline component; full themes in SCZ-05 |
| SCZ-02H | GitHub Actions, architecture/contract tests, secret/dependency scans, PR workflow | Passing applicable checks on isolated synthetic environment; verify protection capabilities and document fallback |
| SCZ-02I | Foundation acceptance, regression check, installation/runbook and rollback evidence | Recorded commands/results, environment manifest, safe rollback, outstanding risks and user acceptance before SCZ-03 |

## First approved task: SCZ-02A only
Final approval is recorded. Run only read-only diagnostics in SCZ-02A. Example single-line Git Bash preflight (no secrets requested, no files changed):

```bash
cd /c/xampp/htdocs/sunchigoz && git status --short --branch && git --version && printf '\n--- Runtime discovery ---\n' && (command -v php; php -v; php --ini; command -v composer; composer --version; command -v node; node --version; command -v npm; npm --version; command -v mysql; mysql --version; ls -ld /c/xampp/php /c/xampp/mysql /c/xampp/apache; true)
```

Review output before sharing; remove any private paths or information you do not want to disclose. Missing tools are diagnostic, not instructions to install automatically. In the next conversation also inspect listening ports, Windows services, Apache host configuration and tracked files without printing credentials. Do not paste .env, private keys, full database dumps or credential-bearing remote URLs. Exact commands for those checks and any installs will be based on actual findings, not guessed.

## Git handover and next chat
After applying and committing the final approval documentation, create a new chat inside SunChigoz Enterprise with the approved master ZIP or repository documentation and this request:

> Begin SCZ-02A only — read-only inspection of my existing Windows/XAMPP/Git environment according to the approved SunChigoz Master Blueprint v1.0. Do not install or modify anything yet. Provide safe diagnostic commands and use the output to prepare the isolated PHP/MySQL setup. Preserve existing XAMPP projects and repository history. Use the approved feature-branch and one-line Git handover workflow.

The first feature branch will be proposed as `feat/scz-02-environment`; create it only after SCZ-02A read-only inspection and review, when mutating work is authorized and main is clean/current. Do not create or switch branches during the read-only inspection. Actual branch protection and remote settings must be verified. R0 is not complete until subsequent authentication, RBAC, UI and applicable gate evidence pass. No real trading or live provider calls authorized.

## Current handover (2026-11-30)
SCZ-02A and B evidence is in environment/. Historical A instructions above are retained as history, not the current task. First verify scoped repository protection under default HTTP and HTTPS Apache hosts; no Laravel scaffold or private configuration until access protection passes. Then use isolated PHP/Composer, a temporary scaffold directory, controlled merge, reviewed diff and baseline tests. Preserve docs and Git history. SCZ-02C committed/pushed at 6800bfb; SCZ-02D candidate pending local verification.

## Current E/F implementation handover (2026-12-03)
SCZ-02D automated gates passed; operator authorized E/F. Use alternate loopback ports 8080/8443 for independently configured local Apache, plus isolated FastCGI 9001; preserve original XAMPP server and repository guard. Separate dev/test schemas and runtime/migration users; no business tables. Complete local verification and review before G/H/I.
