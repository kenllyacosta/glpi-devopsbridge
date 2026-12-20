# Existing-story associations — qualification record

Date: 2026-12-20. Stable decision: **HOLD**. This record concerns US08/US24 association
controls, not completion of the product roadmap or Marketplace approval.

## Candidate identity

- Runtime implementation: `44da5bf74af5ebe9c5a4fa22e16aecd12b11989e`.
- Packaged documentation: `89b79eedcd9bb4c84994a127087de36dd4377c3b`.
- Expanded native test revision: `dff2aa6fd985649f539884d0f0739c544b772b30`.
- Final test-only/report revision is recorded by its subsequent CI run; no runtime edits
  were required for the VM UI qualification.
- Archive SHA-256: `4d1db03ea994231a7544a5902b54269796c81889a3d359ab3d55b343ac34f814`.
- Runtime manifest SHA-256: `b197b99789d863ebd24760827fbecab3b1b73b87d61f3a61e16bda619595ad45`.
- CI artifact ZIP SHA-256 (run 50665750543):
  `60fca826120bef239ef9cdf23d84d3fde36bd3fe629ead5969ff2871de6f73b8`.

The Windows build from a clean git archive of dff2aa6, CI 89b79ee and CI dff2aa6 produce
identical candidate archives/manifests. The VM received the 89b79ee ZIP, checked its four
allowlisted members and both independent hashes, staged a whole-directory replacement,
retained old code outside the web/plugin paths, installed and activated natively, then
verified all **131 installed files** with no extra/missing/modified files or links.
A protected database/key backup was created before migration. Secret material and browser
session/password transports remain outside the repository and release archive.

The final documentation revision 92a9a972b557b7320ca5ac64a802e41c0adc3814 was then built
independently and qualified through 20 successful PR/push checks. Its final archive hash
is `cb23b7b248fd26afaf76732bff8abfdcee503fc7fa72e9a6d7f71c97a1ea582a`, ZIP hash
`148e3392181d52c301f268f89e05565f72841e577c2c147eb3c5f27cbde332a1`, with the same
runtime manifest b197b997… . The VM replaced the entire directory again, reinstalled,
activated and verified all 131 final files; the 25 native/live read-only checks passed
again and HTTP remained 200. Earlier browser results apply to the identical runtime,
not to untested executable changes. The final CI is
[50667652760](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50667652760);
installation/read-back logs carry the `links-ci-92a9a97` prefix.

## Observed results

| Gate | Result / evidence |
|---|---|
| Offline suite | PASS: 483 checks, including 41 association invariants and a GET-only provider capability with no create/validate/query methods |
| Quality/security | PASS: PHPStan domain level 6, PSR-12, Composer audit and redacted Gitleaks; native adapter level 1 in CI |
| Reproducible distribution | PASS: 10 package/verifier tests, normalized archive, checksum, CycloneDX schema and PO/MO comparison in CI |
| PHP matrix | PASS: 8.3, 8.4, 8.5 in [CI 50665851364](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50665851364) |
| Native integration matrix | PASS: 89 checks per environment; native CI and four official Docker cells, MySQL/MariaDB and plugins/marketplace locations |
| Native matrix coverage | Encrypted minimized snapshots/key registry, same-entity sharing, a second exact-entity connection denied from taking a foreign-owned root, stale CAS, immediate audit rollback, unlink holds, three independent create/link contender pairs, historical backfill/idempotency/changed-origin hold, parent-type/origin/fingerprint negatives |
| Traditional VM install | PASS: native GLPI 12.0.3, PHP 8.3.6, MariaDB 10.11.14, exact archive installed/activated and verified |
| VM clone lifecycle/store | PASS on attempt 02: repeat install/preservation, uninstall/reinstall and 89 outbox/association checks against the installed implementation in `devopsbridge_catalog_lifecycle` |
| LINK/UNLINK-only browser flow | PASS: dedicated profile/user 10, assigned synthetic ticket 9; CREATE, CONFIGURE, CATALOG and native configuration/user/profile administration remain zero |
| Browser authorization/confirmation | PASS: no-content-transfer policy stays zero; configuration/create denied; cross-site POST denied; unchecked/repeated/stale confirmations rejected; another entity cannot read/mutate; successful mutations redirect to GET |
| Browser association behavior | PASS: preview existing User Story 2338, same-entity shared root, canonical Boards URL, local unlink, refresh safety, mobile overflow check |
| Existing UI regressions | PASS: 9/9 configuration, native PHP truncation, authorization/CSRF, themes/languages/mobile, template and original ticket hierarchy cases |
| Independent native/live read | PASS: 25 checks; one canonical root 2338 remains owned by original ticket 6, original association preserved, ticket 9 detached without a creation operation, one link/unlink audit, User Story and real children 2339/2340 unchanged, both tickets open, transfer policy zero and authorized default-account flags preserved |
| New-form themes/translations/alignment | PASS on attempt 02: Spanish dark and French light, native select/number input x/width alignment within 1px, mobile width/overflow and screenshots; administrator preferences restored to English/light |

No new Azure Work Item was created or deleted for this link qualification. Remote checks
use authenticated GETs on the explicitly authorized synthetic project only. This does not
constitute an authenticated visual walkthrough inside Azure Boards.

## Preserved failures and corrections

1. `links-ci-89b79ee-native-clone-attempt-01.log`: native CLI exited 128 before plugin
   installation because the older clone lacked `oauth.pem`/`oauth.pub` and its protected
   configuration directory was not writable for initial generation. After inspecting
   native `SecurityKeysAccess`, `ChangeOAuthKeyCommand` and `OAuth\Server`, generated only
   the missing clone keys using `security:change_oauth_key --no-interaction`, restored
   root ownership/group-readable protected files, then reran successfully. No main-instance
   OAuth key was rotated/copied and no GLPI/plugin code workaround was introduced.
2. `links-ci-89b79ee-themes-attempt-01.log` and preserved browser failure snapshot: the
   visual harness timed out selecting Language under the minimum-rights technician.
   GLPI 12's `Config::showFormUserPrefs`/native Twig intentionally omit that selector
   without native configuration UPDATE. Corrected the separate visual test to use the
   existing QA administrator's own language/theme preferences. The link-only role retains
   all original restrictions. No permission was added and no product control was weakened.
   Attempt 02 passed in 4.0s against the unchanged exact installed runtime.

Private VM evidence includes `links-ci-89b79ee-install-attempt-01.log`,
`links-ci-89b79ee-e2e-attempt-01.log`,
`links-ci-89b79ee-live-evidence-attempt-01.log`,
`links-ci-89b79ee-regression-attempt-01.log`, both clone attempts, both theme attempts and
separate browser result directories. Preserve earlier failures when appending evidence.

## Remaining stable gates

Adding Tasks to an existing parent, rejected-payload reapproval/cancellation, field/state
authority and synchronization, polling/hooks, expanded metadata/routing/rules UI/API,
Repos/Pipelines, native change approvals, optional Zabbix and dashboard remain open.
Live Entra authentication, broader Azure process coverage, complete security/accessibility
review, public metadata/name/support confirmation, Marketplace review and full stable
release evidence are also pending. No stable tag or release has been published.
