# Native VM qualification — iteration 01

Decision: **HOLD for production, stable release and Marketplace publication.**
The implemented development scaffold passes the checks below; Azure features and the
complete 1.0 acceptance matrix remain unfinished. No public release or catalog submission occurred.

## Environment and runtime identity

- Authorized VM: `ubuntu@192.168.160.143`; Ubuntu 24.04.5, x86-64.
- GLPI **12.0.3**, official security-release archive verified with SHA-256
  `7be43a9b472db86506975ccef278e8f1f8164c556b399e057184dae9fdedce02`.
- PHP 8.3.6 (Ubuntu security build), MariaDB 10.11.14, Apache 2.4.58.
- Isolated site: `http://192.168.160.143:8088`; database `devopsbridge_lab`.
  Existing Apache port 80 was preserved. The lab vhost allows only loopback/local subnet.
- No pre-existing application database was present at inspection. No production data was used.
- GLPI mandatory requirements passed; database timezone data was loaded and enabled.
  This HTTP-only lab does not certify production HTTPS/session-cookie configuration.
- Workspace is unversioned. Acceptance is bound to the runtime manifest digest instead of
  an invented commit: **`4f21c63426659bb73e7684327ae325c7b1f572b42baac45de5e5bab6b990d514`**.

## Observed results

| Check | Result and scope |
|---|---|
| Native installation/activation | PASS through GLPI CLI from a single-root candidate archive |
| Loaded implementation | PASS; Reflection confirms ConfigTab came from installed plugin bytes |
| Disable/reactivate | PASS; schema marker and custom HTTP values preserved |
| Forced repeat installation | PASS; existing values preserved, no duplicate storage introduced |
| Uninstall/reinstall | PASS; only four owned config keys removed; core remained usable |
| Native runtime manifest | PASS; installed files match RUNTIME-SHA256SUMS |
| Domain logic | PASS: 40 synthetic checks on VM |
| Isolated adapter policies | PASS: 11 checks; native APIs stubbed, never labeled native acceptance |
| Compatibility guard | PASS: six cases, including rejection of GLPI older than 12.0.3 |
| PHP quality | PASS: PHPStan 2.4.0 level 6 for domain/provider/settings; level 1 for all GLPI adapters against actual 12.0.3 classes; PSR-12 via PHPCS 3.13.6 |
| Dependency tools | PASS: Composer 2.11.4 strict validation/advisory audit; npm audit found zero reported vulnerabilities in the locked QA dependencies |
| Secret scan | PASS: checksum-verified Gitleaks 8.30.0 source scan, redacted output; no Git history exists locally to scan |
| Packaging | PASS: seven tests, byte reproducibility, file hashes, unsafe entries/dependencies rejected, no developer tooling shipped |
| SBOM | PASS: CycloneDX 1.6 validated against cached official schemas with offline reference resolution |
| Native E2E | PASS: five Playwright 1.66.1 tests; Chromium 161.0.8219.4; anonymous/denied-profile checks, real save/invalid input, cross-origin POST rejection, keyboard, aligned controls, 390px portrait/844px landscape, Spanish/French, native light/dark themes |
| Installation paths | Native E2E passed under both plugins/devopsbridge and marketplace/devopsbridge; this is a local path test, not Marketplace approval |
| Translation build | PASS: GNU msgfmt --check, Spanish/French compiled catalogs, native rendering |
| Backup/restore | PASS: private SQL snapshot restored into devopsbridge_restore_lab; 447 tables and 303 config rows; canonical snapshot/restored dumps match byte-for-byte. Full application/key recovery qualification remains open |
| Workflow definition | PASS: YAML parse and candidate dependency checks; GitHub-hosted execution has not occurred |

## Failures retained and corrected

- Attempt 01 stopped at GLPI's native sensitive-area reauthentication. The test was fixed
  to confirm the existing password; no protection was disabled. Attempt 02 passed four tests.
- Attempt 03 opened the main preferences tab instead of native Personalization. Navigation
  was corrected using the source-verified Config tab. No product bypass was introduced.
- Attempt 04 used an exact label without GLPI's required-field marker; the selector was
  corrected while retaining the accessible label assertion.
- Attempt 05 found a real icon defect: a leading XML comment made MIME detection return
  text/html. Moving the comment inside the SVG restored image/svg+xml. Native E2E now
  checks both response MIME and successful browser decoding. Attempt 06 passed all five.
- Visual review found a translated required marker wrapping to its own line. A wider shared
  label column fixed it; attempt 07 passed all five on the final runtime layout.
- An initial restore comparison incorrectly compared a past snapshot with a subsequently
  modified live test database. The corrected comparison uses the frozen canonical snapshot
  and its restored dump; it passed. Original outcomes were not relabeled PASS.

## Distribution and evidence

`tools/package.mjs` builds `glpi-devopsbridge-0.1.0-dev.tar.gz`, SHA256SUMS,
RUNTIME-SHA256SUMS and sbom.cdx.json under `dist/`. These are unqualified QA candidates.
The builder normalizes timestamps/modes/ownership, rejects symlinks and excludes tools,
tests, dependencies, downloads, credentials and the non-publishable catalog draft.
Final candidate hashes are external to the archive in SHA256SUMS to avoid self-reference.

VM evidence is private under `/home/ubuntu/devopsbridge-lab/evidence/`: original E2E
attempts, result JSON/screenshots, native lifecycle log, PHP quality logs and private backup
snapshots. Database/key material must not be copied into the repository or release assets.
Only synthetic UI captures are included in the repository:

- [Desktop](../screenshots/configuration-desktop.png)
- [Mobile](../screenshots/configuration-mobile.png)
- [Spanish / dark theme](../screenshots/configuration-spanish-dark.png)

The user explicitly authorized disabling only the three newly installed default test
accounts normal, post-only and tech after testing. Administrator access remains active.
No existing account was silently removed; cleanup is performed after final qualification.

## Remaining gates

No authorized Azure organization/project identity was supplied: live connectivity and
User Story/Task creation were not attempted. Connection CRUD, credential persistence and
rotation, metadata discovery, durable writes/reconciliation and later phases remain backlog.
No business-object entity isolation, sync, webhook or change-gate acceptance is claimed.

PHP 8.4/8.5 native runs, MySQL, GLPI-in-Docker, broader OWASP/load/accessibility review,
public name confirmation, catalog-valid XML/URLs and external Marketplace approval remain
open. Basic keyboard/responsive tests are not a formal accessibility certification.
The default administrator credential still needs operator-controlled rotation before
any broader exposure; this lab is not a production deployment.
