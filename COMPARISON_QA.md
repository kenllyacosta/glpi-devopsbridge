# NexTool comparison increment: qualification record

Date: 2026-12-19. Decision: **HOLD for production and Marketplace publication**.

The [comparison](docs/COMPARISON_NEXTTOOL.md) distinguishes vendor-described
capabilities, implemented local foundations and pending native workflows. The vendor
module was not installed or audited. No vendor code or artwork was copied.

## Implemented and verified

- Normalized field rules: fixed values, restricted variables, four missing-value
  policies, required/type/list checks, snapshot consistency and provenance.
- Classification routing: nearest explicit ancestor, exact entity/project grants,
  optional customer requirement and explicit triage with a warning.
- Synthetic development CLI combining routing, field simulation and JSON Patch
  preview. It performs no network requests and never authorizes a remote write.
- Comparative architecture decisions and backlog for action permissions, shared
  links, polling, completion notices and simulated catalog import/export.

## Evidence and candidate identity

The candidate was built independently on Windows and the authorized Ubuntu VM with
identical archive bytes:

`dist/nextool-preflight/glpi-devopsbridge-0.1.0-dev.tar.gz`

SHA-256: `30d52ada63fa2c89eddf8bea40cfb5c07a52ffde45097df6973e450f52d2ac60`

Runtime manifest SHA-256:
`754e81bc53b4a8535d17f9e91b288558f59c3e06b0ec9de9aab4213bb843ba3a`

Installed and activated on GLPI 12.0.3, PHP 8.3 and MariaDB 10.11 in the isolated
VM lab at `http://192.168.160.143:8088`. Installed runtime checksum verification
passed. Native plugin-state probe and analysis against the installed GLPI core passed.

| Check | Observed result |
|---|---|
| PHP assertions, including 46 new preflight checks | 103 passed |
| Domain PHPStan and PSR-12 checks | Passed |
| Packaging tests | 8 passed |
| Native Playwright configuration and authorization cases | 5 passed |
| Cross-platform archive reproducibility | Identical SHA-256 |
| CycloneDX official schema validation | Passed |
| Gitleaks source scan | No leaks reported |

Private VM evidence includes `evidence/comparison-qa.log`,
`evidence/comparison-e2e.log` and `evidence/comparison-synthetic-preview.json`.
Earlier installation/uninstallation, backup and UI evidence is documented separately
in [the baseline VM report](docs/VM_QA_REPORT.md); its older runtime identity must not
be confused with this candidate. Earlier failed test attempts were retained.

After the final tests, native GLPI commands disabled only `normal`, `post-only` and
`tech`, as expressly authorized. A native User lookup confirmed all three inactive
and administrator `glpi` active. QA credential environment variables were unset.

## Limits and remaining work

The routing/rule engine has no native configuration persistence or ticket UI yet.
The synthetic simulator does not load real tickets or import Azure metadata.
Shared links, granular action rights, APIs, import/export, polling and completion
notices are architectural/backlog commitments, not accepted operational features.
Real Azure authentication, conditional-field validation, remote creation and verified
User Story-to-Task hierarchy were not exercised against an Azure organization.
Durable operations, reconciliation and concurrency control remain required before writes.

Native qualification covers this VM and GLPI revision only. Docker, MySQL, other PHP
versions, live Azure integration and full security acceptance remain pending. The lab
uses private-network HTTP; it is not production transport qualification. No publication
or production modification occurred. This project-review record is outside the runtime
package allowlist and does not change the qualified archive bytes.
