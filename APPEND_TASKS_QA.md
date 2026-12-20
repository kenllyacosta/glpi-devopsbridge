# Existing-parent Tasks — qualification record

Date: 2026-12-20. Stable decision: **HOLD**. This increment qualifies adding Tasks
to an existing verified parent; it does not complete the stable product roadmap.

## Exact candidate

- Implementation: `df577a7d4c4331449ea4e8bab4222b12efbe52c0`.
- [CI 50671391795](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50671391795): all ten jobs passed.
- Candidate archive SHA-256: `de47a85247d16c3a061ab40a8220cce1890267508077eb9ef07ba3c302abbdb7`.
- Runtime manifest SHA-256: `81b427dea95a8aaac70b2c26d063011c3129be5413cf9bbf6211e7dd93e9b10e`.
- Downloaded artifact ZIP SHA-256: `6ee9b8e83b7248846956d502e650db763331d1ca4e1063f58e7da87510b3eca1`.

An independent clean Windows build matched CI. The VM checked the ZIP members, embedded
manifest/SBOM and archive hashes before replacing the entire plugin directory. Native
installation/activation and independent verification of all 134 installed files passed.
The previous code and a protected database/key backup remain outside web/plugin paths.

Final report/test revision `c33d4e3112b789991aaa0218a56a9f11400111fb` passed all twenty
push/PR checks (runs 50674462315 and 50674487732). Its documentation-inclusive archive
SHA-256 is `c9a29a7743764b8d7b5512e67873ed267f25121bbc8d4d5c8575ea9f28412e7f`, ZIP
`5694c50a389db2216303f809be4bd7fd72d85f4577ec9b9133ec6dc64fe1a764`, with the unchanged
runtime manifest above. The VM replaced the whole directory, installed/activated, verified
all 134 final files and passed the 35+27 read-only checks again; HTTP remained 200.
The identical runtime carries the earlier browser evidence. Two verification-command
failures were retained: reversed verifier arguments stopped staging before deactivation;
then the www-data verifier could not traverse the private source directory after successful
installation. Copying the verifier to protected root:www-data storage resolved access.
The successful verification log is `append-ci-c33d4e3-verification-attempt-03.log`.

## Results

| Gate | Observed result |
|---|---|
| Offline tests | PASS: 512 assertions, including child-only approvals, existing-parent identity/type verification and recovery invariants |
| Quality/security | PASS: domain PHPStan level 6, native adapter analysis, PSR-12, Composer audit and redacted secret scan |
| Distribution | PASS: ten packaging/verifier cases, deterministic archive/checksums, CycloneDX schema and compiled translation checks |
| PHP matrix | PASS: 8.3, 8.4 and 8.5 |
| Native integration | PASS: 117 checks per environment in native CI and all four Docker combinations of MySQL/MariaDB and plugins/marketplace installation |
| Traditional VM | PASS: GLPI 12.0.3, PHP 8.3.6, MariaDB 10.11.14; schema 0.1.6 install/activation and exact-file verification |
| VM disposable clone | PASS: repeat install/preservation, uninstall/reinstall and 117 native operation/association checks |
| Live browser flow | PASS: minimum CREATE-only technician, editable child rows/template, exact preview, explicit confirmation, cross-mode/CSRF/repeated-confirmation denial and refresh safety |
| Live Azure hierarchy | PASS: operation 9 adds Tasks 2345 and 2346 to existing User Story 2338 on synthetic ticket 6 |
| Independent evidence | PASS: 35 native/live checks plus 27 association/access checks |
| General browser regression | PASS: nine cases covering configuration, authorization/CSRF, native PHP input truncation, themes/languages/mobile, templates and original ticket hierarchy |
| New editor layout/access | PASS on attempt 02: Spanish dark/French light, desktop row alignment within 1px, mobile widths over 200px within 390px viewport, and LINK-only creation denied while transfer is enabled |

The independent Azure checks verified each new child has exactly one correlation match
and a real `System.LinkTypes.Hierarchy-Reverse` relation to 2338. The original parent
and children 2339/2340 remain; local root ownership stays with ticket 6. Sequence zero
is a completed reference with no outgoing parent fields and zero create attempts.
No parent creation/update or remote deletion was submitted. Azure may increment the
parent revision when adding child relations. The ticket remains open. Content transfer
was restored to zero and administrator language/theme preferences were restored.

## Preserved failure

The first new layout case measured a mobile input at 193.859375px while the native
responsive layout was transitioning, below the unchanged 200px test threshold. Nine
other regression cases passed. Failure screenshots/logs were retained. The harness now
polls the same width and viewport limits before recording geometry; no runtime style,
permission or assertion threshold was changed. Attempt 02 passed in 10.8 seconds:
recorded input widths ranged from 226.671875px to 272.3125px, with right edges at 328px.
This is viewport timing evidence, not a comprehensive accessibility audit.

Private VM evidence uses prefix `append-ci-df577a7`: installation, E2E attempt 01,
live evidence attempt 01, native clone attempt 01, regression attempt 01 and layout
attempt 02 logs, with separate preserved browser result directories. The live creation
test is deliberately not rerun on this used ticket. No secrets or session transports
belong in the release archive.

## Remaining stable gates

Credential-change reauthorization, rejected-payload editing/cancellation, field authority
and synchronization, polling/hooks, expanded discovery/routing/rules UI/API, Repos and
Pipelines, change approvals, optional Zabbix and dashboard remain open. Live Entra,
broader Azure processes, complete security/accessibility review, Marketplace metadata
and full stable qualification are pending. No stable release or Marketplace approval
is claimed. Test-only/report changes after this candidate do not qualify new runtime code.
