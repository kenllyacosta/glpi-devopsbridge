# DevOps Bridge 1.0.1 — exact-package acceptance

Date: 2026-12-23. Decision: **GO for this exact patch in the existing private GitHub
repository**, under the owner's explicit publication instruction. **HOLD for public
catalog/Marketplace submission and approval.** No existing release asset is replaced.

## Immutable inputs and evidence

- Qualified source: `9ac93be4336d32d663ea008ac1114d38b7155da5`.
- [Successful CI run 51437709585](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/51437709585).
- Archive: `glpi-devopsbridge-1.0.1.tar.gz`, 199 installed files under one `devopsbridge` root.
- Archive SHA-256: `afa1a9b4a1a0948c31a897ee2f8dd9f1c17dd3acd76ee096035e5502f7df3868`.
- Runtime-manifest SHA-256: `d1853a3f11269c30b3b046e4c46836296f89d06a0a60e28d70bc7b655ef26960`.
- SBOM SHA-256: `291755dbb9d3f40257acefc66c8fe3a96c494435f1b90ca3902d6e0d9b1eb048`.

The downloaded CI candidate and independent Windows/Linux builds have the same archive
digest. Each native matrix cell built from the frozen revision and compared every installed
file against its candidate archive after browser tests. Its `installed-exact.txt` reports
199 exact files without extras or links. The four downloaded JSON browser reports each
record 11 expected, zero unexpected and zero skipped cases. Release-side QA-METADATA.json
binds the final merge, archive and evidence. Later report/notes-only changes do not alter
the allowlisted package; reproduce and compare it again before publication.

The builder's embedded QA-stage marker is preserved. This separate decision records
subsequent qualification without changing tested bytes. Tools, tests, dependencies,
private lab files, credentials and Git data remain outside the archive.

## Patch scope and boundaries

- **UX-ENTITY-01:** show the ticket entity and explain that parent/other-entity connections
  are not inherited. Empty selectors do not reveal other entities' connection names.
- **UX-READY-01:** fixed local checks and corrective guidance for permissions, activation,
  transfer consent, metadata and configured types. These checks neither send nor approve data.
- **AUTH-ENTITY-01:** preserve GLPI's server-side full-structure selector while refreshing
  the actor's actual grants. Explicit nonrecursive grants do not become recursive grants;
  revocation and exact ticket/entity/connection/project ownership checks remain required.
- **UX-GUIDE-01:** clarify draft/preview/approval/processing; update EN/ES guidance and
  ES/FR catalogs; remove the obsolete development banner and tolerate unnamed entities.

Inspected GLPI APIs: CommonDBTM scoped lookup, native entity fields/tree reconstruction,
Session profile reload/full-structure selection and the POST-only ChangeEntity controller.
Static adapter analysis and native execution use GLPI 12.0.3. No core source is modified.
No new endpoint, schema migration, remote write, inherited connection, automatic approval,
ticket closure, public comment or attachment transfer is introduced.

## Observed gates

| Gate | Result and scope |
|---|---|
| PHP logic/syntax | PASS: 28 unique suites and 216 syntax checks on local PHP 8.3.38, 8.4.29 and 8.5.14; hosted PHP matrix also green |
| Analysis/style | PASS: domain PHPStan level 6, actual GLPI 12.0.3 adapters level 1, PSR-12 |
| New negative cases | PASS: 14 isolated readiness checks and 10 entity-selection/revocation checks; these are explicitly stubbed, not native acceptance |
| Native host | PASS: hosted native lifecycle, actual-core adapter analysis, encrypted outbox/observations, independent contention, key rotation/recovery and rich text |
| MySQL/plugins | PASS: exact installed candidate, lifecycle/recovery, 11 browser cases, zero failures/skips |
| MySQL/marketplace | PASS: exact installed candidate, lifecycle/recovery, 11 browser cases, zero failures/skips |
| MariaDB/plugins | PASS: exact installed candidate, lifecycle/recovery, 11 browser cases, zero failures/skips |
| MariaDB/marketplace | PASS: exact installed candidate, lifecycle/recovery, 11 browser cases, zero failures/skips |
| Native security/recovery | PASS: fresh/repeat/interrupted install, disable preservation, uninstall/reinstall, explicit native roles, current scope, cross-origin denials, concurrency, encrypted drafts and coordinated database/key restoration |
| New native UX | PASS: child-entity empty selector, forged parent-connection exclusion, five readiness checks, banner absence, EN/ES/FR headings, mobile overflow and preference restoration |
| Distribution | PASS: ten adversarial/reproducibility tests on Windows/Linux and CI; matching cross-host archive; exact installation verification in both locations |
| Catalogs/SBOM | PASS: GNU msgfmt check/format and shipped-byte comparison; CycloneDX 1.6 validated with hash-pinned official schemas and offline reference resolution |
| Dependencies/secrets | PASS within scope: Composer strict validation and locked advisory audit; no runtime dependency packages; redacted current-source and 115-commit history scans; hosted secret job green |
| Focused source review | PASS within changed scope: actor/profile/entity refresh, fixed readiness output, scoped connection read, template escaping and unchanged explicit transfer approval; no confirmed high/critical finding identified |
| Original traditional lab VM | NOT RUN for this patch: documented SSH endpoint did not respond. Hosted native and four disposable container cells are the fresh integration evidence |
| Live Azure writes/TLS fault campaign | NOT RUN for this patch: no provider/transport/write implementation changed and no new live write was authorized. Earlier results remain historical, not fresh patch results |
| External publication | NOT APPLICABLE to this private GitHub patch; catalog reachability, reservation and Marketplace approval remain separate |

Fresh npm advisory auditing is not claimed. Its locked browser tooling is QA-only and is
excluded from the plugin. No whole-application, deployment or cryptographic-primitive
security certification is claimed by this focused review.

## Preserved failures and corrections

- Windows distribution attempts without Python could run only eight of ten tests.
  With the user's Python on PATH, all ten passed; Linux and final CI also passed all ten.
- Initial Node 18 could not run the pinned Playwright. A checksum-verified Node 24 runtime
  and the pinned browser were prepared for local QA. GNU gettext detected that the first
  polib-built MO files were not its canonical bytes; the shipped files were rebuilt and checked.
- An exported secret scan inside an allowlisted scratch directory scanned zero bytes and
  was rejected as evidence. Actual root-source and Git-history scans subsequently inspected
  about 1.99 MB and 2.08 MB respectively with no findings.
- The first local Docker run on a Windows-mounted filesystem failed the protected SQL
  snapshot permission check. A Linux filesystem run reached browser checks. None of these
  partial runs qualified a release; their logs remain in ignored local evidence.
- [CI 51433276918](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/51433276918)
  preserved an inaccessible child fixture. The native POST entity selector and a real
  child-entity profile assignment replaced the insufficient setup.
- [CI 51435230829](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/51435230829)
  and [51436406064](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/51436406064)
  preserved selector errors. Source inspection showed that CLI Entity model input was
  filtered by interactive rights, leaving the fixture name unset. The guarded storage
  fixture now asserts its persisted name and refreshes native tree metadata. The earlier
  unnamed-root hypothesis is not retained as a confirmed GLPI core defect.
- A separate isolated regression demonstrated loss of full-structure selection during
  profile refresh. A shared native-selection snapshot fixes it; ten selection/revocation
  checks and the final four native browser cells passed without relaxing ownership checks.
- Obsolete schema download URLs returned 404. The official 1.6 schemas are now pinned to
  upstream commit `55343ba19dee1785acf1ce9191540d5fd7b590db` with verified digests.
- Duplicate/outdated CI runs were cancelled; cancellation is never counted as PASS.

Historical release reports remain unchanged. This is a fresh decision for the archive
above, not an inherited GO. Compatibility remains GLPI **12.0.3**, PHP 8.3–8.5 and the
qualified MySQL 8.4/MariaDB 10.11 configurations. No production deployment was performed.
