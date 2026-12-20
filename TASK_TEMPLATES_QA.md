# Task template increment qualification

Decision: **HOLD** for stable publication. This report qualifies an increment, not 1.0.
Historical failures remain retained in the private disposable-lab evidence directory.

## Initial candidate and observed failure

- Source: `66f0e7dd4b8bd92dcca2d6d5cf3619691b943939`.
- CI: [50651915296](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50651915296), PASS.
- Candidate archive SHA-256: `4b88348e983583d6c094caeecfbe7cef64b18363f44b002fa5a2537128ceb666`.
- Runtime manifest SHA-256: `dfe9ed9b0599dea9a85ae39e7c9e96b1231d3cc53ef36c1904404c6ad625f93e`.
- Native environment: GLPI 12.0.3 / PHP 8.3 / MariaDB 10.11 / Ubuntu 24.04 VM.
- Native catalog probe: PASS, 21 checks of encrypted CRUD, version conflicts,
  immutable ownership, atomic immediate audit, deactivation without fresh metadata,
  ciphertext preservation and idempotent optional examples. No remote writes in this probe.
- Evidence: `templates-ci-66f0e7d-native-catalog-attempt-01.log`.
- Synthetic fixture: assigned request ticket 6, minimum-privilege QA user 9.
- Browser attempts 01 and 02: FAIL before remote creation. Saving succeeded, but the
  controller caught GLPI 12's native `RedirectException` as a generic operation failure.
  Correcting a test's address-bar assumption did not fix the underlying defect.
- Evidence: `templates-ci-66f0e7d-e2e-attempt-01.log`,
  `templates-ci-66f0e7d-e2e-attempt-02.log`. These failures are not overwritten.

## Corrected candidate

Source: `cc75efcdfcbc9e0654e12eeb2dbb6a5388769303`.
Redirects now execute outside the mutation exception handler so the native kernel handles
them. Spanish/French template strings and plural forms are included with GNU msgfmt-checked
compiled catalogs. Native lifecycle checks also compare template ciphertext/version rows.

Local: 392 PHP assertions, domain PHPStan, PSR-12, syntax, 8 package tests, Composer Audit
and redacted source secret scan PASS.

- CI [50653689168](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50653689168): all six jobs PASS.
- CI artifact ID: `17377825515`; ZIP SHA-256:
  `1afc1304765bebc7b1908456d46cc9c0e8cb6f21ef14d2d2a1510aa643584154`.
- Archive SHA-256: `d94d6b2faeec0a565537d84f2d3db19c3d7d748377b759628487392e500d3e7c`.
- Runtime manifest SHA-256: `efcf604d0ed8803aeddabbf40adb8e72079496fa1a0e39e3003a479ce2c75b9c`.
- Independent Windows build from `git archive` matches CI archive/runtime bytes.
- Installed in the VM through native force-install/activation; installed runtime manifest PASS.
  Initial verification as `ubuntu` lacked access to the root/www-data directory; the
  second attempt verified all entries under the actual web-server account.
- Native catalog probe: 21 checks PASS against these installed bytes.
- Isolated database lifecycle: install/repeat/uninstall/reinstall PASS, including a seeded
  encrypted template with version 7 preserved byte-for-byte across repeated installation.
- Native encrypted outbox regression: 33 checks PASS, including independent contenders/fencing.
- E2E workflow: PASS, editor create/update, stale edit rejection, native CSRF denial,
  cross-entity read/write denial, creator without catalog permission, parent/manual Task
  preservation, template append/edit/remove, exact preview/approval and actual remote creation.
- E2E themes/languages: PASS, Spanish/dark and French/light/mobile, native responsive controls.
  A failed immediate resize measurement (77 px) was retained. The corrected test waits for
  GLPI's native sidebar transition; fresh mobile rendering and the settled transition have
  usable control widths. No style change or weaker width threshold was introduced.
- Read-back GET verification: ticket 6, creator 9, parent **2338**, children **2339/2340**.
  Each child has the actual reverse hierarchy relation to 2338. Titles and correlation tags
  match the reviewed intent; the private synthetic ticket body is absent. All remote work
  states remain `New`; local `Completed` describes creation/verification only.
- Ticket remains open; connection transfer policy restored to disabled; authorized default
  account states preserved. Orphaned local templates from failed runs were deactivated with
  native audit, retaining their records. No remote work items were deleted.

Private evidence names: `templates-ci-cc75efc-native-catalog.log`,
`templates-ci-cc75efc-installed-manifest-attempt-02.log`,
`templates-ci-cc75efc-isolated-lifecycle-attempt-02.log`,
`templates-ci-cc75efc-native-outbox.log`, `templates-ci-cc75efc-e2e-attempt-02.log`,
`templates-ci-cc75efc-languages-attempt-01.log`,
`templates-ci-cc75efc-native-hierarchy-attempt-02.log`, with synthetic screenshots retained.
The first independent read-back probe had an incorrect authentication namespace; this
test-only error was corrected and its failed log retained. It made no remote writes.

VM QA source SHA-256:

| Probe | SHA-256 |
|---|---|
| Combined E2E source | `3f8d8ebb5c2308b4774306e56942622b4d7bc48f131f6c11b467b20728ed6598` |
| Native catalog | `e60d8df59f2691e3415b23aab6e9e510d80741fba483ec2f694967a661e07989` |
| Native hierarchy verification | `6fce2ac6de65faa4c816664b8b2f0f4868acfe612e567fc86d0397771cfc2164` |

The two E2E cases were run separately to avoid creating another operation on the same
synthetic ticket. This is not reported as a single clean full-suite run.

## Remaining scope

The catalog never evaluates variables or approves a transfer. Templates append literal
Tasks to an editable draft, preserve the parent and existing Tasks, and require explicit
preview/approval. A technician needs ticket creation rights to select a matching template;
catalog management is separately authorized. Generic native model mutations are disabled.

Further stable gates include complete recovery/reapproval and existing-item links,
synchronization and polling, hooks, repositories/pipelines, native change approval gates,
optional Zabbix, indicators, full security/compatibility/UX matrix and catalog review.
Live Entra ID qualification and separate Azure Boards visual evidence remain unavailable.
No stable tag, public release or Marketplace submission is authorized by this report.
