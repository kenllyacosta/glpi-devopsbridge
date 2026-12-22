# Current release acceptance

The owner narrowed scope on 2026-12-21; docs/V1_SCOPE.md and docs/TRACEABILITY.md govern
current acceptance. Older status tables below are historical planning, not today's results.
The current exact-package decision is RELEASE_ACCEPTANCE_1_0_0.md in the repository root.
No GitHub Actions runs are used for this candidate, per owner instruction.

Run offline suites with Composer qa and supported PHP binaries. Native reproduction uses
tools/lab/container-qa.sh with the explicit candidate archive, engine and installation location.
It includes native-interrupted-upgrade.php (empty split-DDL checkpoint), native-recovery-keys.php
(verified disposable key only), lifecycle, real DB concurrency, rotation/restore and browser
checks. The main VM clone has separately guarded paths/database; never substitute production.

The isolated transport harness tools/lab/transport-qa.sh uses a pinned existing Docker image,
network none, only loopback with public-shaped fixture DNS, empty allowlisted environment,
read-only copied code and dummy certs, low CPU/memory/PID/file/disk/time limits and scratch-only
writes. It exercises actual SecureTransport without changing origin/TLS/SSRF policy. It has
no provider credentials or live egress. Its tests are not shipped in the install archive.

Source security audit, offline tests, synthetic transport, native integration and real Azure
read/write evidence are different validation layers. Do not relabel one as another.

---
# Testing and quality gates

CI also emits a separate `devopsbridge-qa-sources` artifact after its prerequisite gates.
It contains only Git-tracked tests/tools and Node test manifests, with archive SHA-256
and the source commit ID. Verify both and extract only canonical regular files/directories
under `devopsbridge-qa/` into a fresh private laboratory directory. Never extract this QA
transport into GLPI's plugin or web directories. It is not part of the installable package
or evidence that live external tests passed. Session/credential files stay outside it.

The native-input-limit E2E case submits more than 1,100 fields to the authorized VM's PHP parser. It must
reject the truncated save and preserve the template name/version, then accept a complete
legitimate edit. Run this case only in the disposable lab. GLPI's verified startup-error
listener rejects truncation before plugin controllers; no plugin marker is necessary.

The ten package tests include an independent standard-library archive/installed-byte
comparison and rejection of extra/missing/changed files and symbolic directory replacements.
This QA verifier requires Python 3.11+; Python is not a plugin runtime dependency.

The 27-check/no-tool results below are historical iteration-01 evidence. The current
suite has 438 PHP checks, including 62 gateway/navigation, 42 processor fault, 36 draft, 65 template
and 40 rejected-retry checks,
plus ten packaging/installed-inventory tests. It uses
PHPStan level 6 for domain/provider/configuration classes, PSR-12 for runtime PHP,
six compatibility guard cases, pinned-core adapter analysis level 1, locked development tools,
Composer advisory auditing and redacted Gitleaks scanning. Native outbox qualification
has 46 checks, including independent competing processes, encrypted payloads, fencing and audited rejected-child recovery.
See WORK_ITEMS.md and the root WORK_ITEMS_QA.md for exact tested candidates and limitations.

The NexTool comparison increment adds 46 field-rule/privacy/routing checks in
`tests/preflight.php` and a synthetic composed CLI preview. These are local domain
checks, not proof of native ticket/catalog/rule UI or live Azure behavior. The original
VM report is retained against its original runtime identity; qualify the new candidate
separately before claiming that its added code has run on the VM.
CI candidate packaging depends on PHP quality and secret checks and emits an unqualified
archive, runtime manifest, SHA-256 and schema-validated CycloneDX file SBOM. Native GLPI
results are in [VM_QA_REPORT.md](VM_QA_REPORT.md). Azure acceptance and external Marketplace
review remain separate open gates.

Playwright is pinned in package-lock.json. Its VM profile requires
`DEVOPSBRIDGE_DISPOSABLE_LAB=YES` and environment-supplied administrator/denied-profile
credentials; it only targets the authorized VM URL. Run `npm ci` and `npm run test:e2e`
after installing the pinned browser and Linux dependencies. Traces are disabled to avoid
capturing login credentials; screenshots and result JSON contain synthetic lab state only.

## Executed locally in iteration 01

- PHP 8.3.38 portable x64; official ZIP checksum verified against the PHP download page.
- `php tests/run.php`: **PASS, 27 offline checks**. Uses synthetic values only.
- Syntax validation: **PASS, 16 PHP files** in src/tools/tests plus setup.php and hook.php included in that total.
- These checks cover destination/path/header validation, title/reference validation, preview
  structure, explicit hierarchy link, deterministic output, auth headers and debug redaction.
- Determinism is not remote idempotency. No connection was made to Azure.
- Composer 2.11.4: strict configuration validation PASS; generated lock contains no external
  packages. Audit reports "No packages - skipping audit", not a full application security PASS.
  Advisory retrieval during lock generation was network-restricted; this cannot attest GLPI dependencies.

## Reproduction

```sh
php tests/run.php
find src tools tests -name '*.php' -print0 | xargs -0 -n1 php -l
php -l setup.php
php -l hook.php
composer validate --strict
```

On Windows the local isolated runtime can be invoked as `.tools/php/php.exe` with
`-d extension_dir=.tools/php/ext -d extension=mbstring -d extension=curl`.
This ignored runtime is not a product dependency or release file.

## Mandatory matrix (current coverage)

| Suite | Required coverage | State |
|---|---|---|
| GLPI lifecycle | 12.0.3 + subsequently qualified patches; fresh install/upgrade/reinstall/disable/uninstall | Native 12.0.3 fresh/repeat/disable/uninstall PASS; future schema migrations not qualified |
| Runtime | PHP 8.3/8.4/8.5; MariaDB 10.11 and MySQL 8.0 | PHP 8.3 + MariaDB 10.11 VM PASS; remaining native combinations NOT RUN |
| Deployment | VM Apache/Nginx and Docker; standard plugin and Marketplace paths | Apache VM and both plugin locations PASS; Nginx/Docker NOT RUN |
| Azure auth | Entra service principal, rotation/revocation, limited PAT fallback | Real sandbox PAT read/create PASS; live Entra/rotation matrix pending |
| Metadata | Agile, Scrum, CMMI, Basic and custom required fields/states | One real User Story/Task project PASS; full process matrix pending |
| Hierarchy | parent ID persistence; each Task relation API/Boards UI; append/link/unlink | Initial API and native-form creation PASS; Boards visual/append/link/unlink pending |
| Faults | parent/child timeouts after commit; 429 Retry-After; concurrency/crash/lease expiry; ambiguous correlation | Synthetic processor faults and native contention/fencing PASS; complete live recovery matrix pending |
| Sync | per-field authority, revisions/conflicts, private comments, loop prevention, no ticket auto-close | NOT RUN |
| Events | auth/scope/limits, duplicates/replay/order; polling convergence | NOT RUN |
| Change gates | approval/window/environment/run/revocation, unavailable dependency denies | NOT RUN |
| Zabbix | optional absence, host scope, collect data, bounded expiry/cleanup | NOT RUN |
| Security | negative RBAC/IDOR/entity tests, CSRF/XSS/SQLi/SSRF/path traversal, retention, secret rotation | Native config RBAC/CSRF/invalid input PASS; source scan/audits PASS; full future-feature matrix open |
| E2E | configuration, preview/template edits, remote hierarchy/progress, denied profiles/entities | Initial native config/connection/ticket creation checks PASS; final-candidate rerun and complete workflow matrix required |
| Release | PHPStan, GLPI coding standards, audit, secret scan, SBOM, archive | Domain/native adapter PHPStan, PSR-12, audits, Gitleaks, schema validation and packaging tests PASS; catalog and full release review open |

`tests/glpi-lifecycle.php` is the original guarded testing-environment harness and remains
unexecuted. The executed probe is `tests/native-vm-lifecycle.php`, restricted to the named
disposable VM path/version; native CLI actions drive the lifecycle between probe phases.
The full catalog download/discovery flow remains untested. No test may target production.

CI includes PHP 8.3/8.4/8.5 syntax/logic, PHPStan, PSR-12, locked dependency audit, redacted
Gitleaks, native GLPI 12.0.3/MariaDB lifecycle and adapter analysis, candidate packaging and
checksum-pinned SBOM schema validation. Candidate packaging depends on PHP, secrets and
native checks. Actions are fixed to resolved commits. It has not run on GitHub because
the workspace has no configured public repository. E2E is executed on the VM; portable
E2E CI and the remaining provider/security matrix are still backlog work.

VM reproduction: `composer qa`, `GLPI_ANALYSIS_ROOT=/var/www/devopsbridge-lab/glpi composer analyse:native`,
`node --test tests/package.test.mjs`, and the guarded Playwright profile described above.
Use `tools/validate-sbom.py` with the official schemas and their CI-pinned checksums;
never substitute an online resolver accepting arbitrary references.

Keep redacted reports under a controlled evidence store keyed by tested revision. Capture
exit codes and environment; do not infer PASS from generated fixtures or workflow presence.
