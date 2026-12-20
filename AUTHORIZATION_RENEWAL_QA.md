# Authorization renewal — qualification record

Date: 2026-12-20. Stable decision: **HOLD**. This record qualifies explicit renewal of
authorization for immutable pending operations, not completion of the stable roadmap.

## Exact candidate

- Implementation: `b205f336a95c233d5c002e111ca7a4ebd63b2bab`, schema 0.1.7.
- [CI 50676992159](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50676992159): all ten jobs passed.
- Archive SHA-256: `8606d25c570ace5d02a73d49ce66dd2fca6deb30cd187f92a4493b9978848564`.
- Runtime manifest SHA-256: `f4dbded5ddedb14bbf71ebb3b61bd59f6be5f587a36db844bf6fc3f95aacbddb`.
- Candidate ZIP SHA-256: `9e4a8f125b5da97825b94532ef61f40d43f7246158786729319beb5fc1b21ae1`.
- Separate QA source archive SHA-256: `0ceb4d5393ee7cea5db1534a1dbba7086f11dfbe2603ac2b8adcb895427528d4`;
  QA ZIP `d9b4b5750c53646184d2da5bf9b0f26594e90d4ea39f1fd797c31408fa96790d`.

The clean Windows build matched CI. The VM validated both ZIP inventories/checksums,
the candidate's embedded manifest/SBOM and the QA source commit. It staged a whole-directory
replacement, retained previous code outside plugin/web paths, installed/activated natively
and verified all **140 installed files**, including documentation, with no missing/extra/
modified files or links. A protected database/matching-key backup preceded migration.
QA sources and session/credential/evidence transports stay outside the release archive.

Final report revision `e3a9db04ed71eb54dc23d1813f738aed4a253c02` passed all twenty
push/PR checks (50678260145 and 50678263441) before PR 9 was merged. Its documentation-
inclusive archive SHA-256 is `3f85b79cf4f5e101e95c12e5db0fb9cf3e2fca868bc0fdec15f6598310b9fb86`,
ZIP `ccff17ae0aa8ec15db818ca1e1b29c424ad7252665a3b50e2379ae9c1b556826`, with the unchanged
runtime manifest above. A second protected backup includes the new remote-ID evidence.
The VM replaced the whole directory, reinstalled/activated, verified all 140 final files,
and passed all 86 read-only checks again; HTTP remained 200 and authorization revision 2
was preserved. Logs use `renewal-ci-e3a9db0`. Earlier browser evidence applies to the
identical runtime; no live creation was repeated for the documentation update.

## Observed results

| Gate | Result |
|---|---|
| Offline suite | PASS: 547 assertions, including 35 authorization renewal invariants |
| Quality/security baseline | PASS: domain PHPStan level 6, actual-core adapter analysis level 1, PSR-12, Composer audit and redacted secret scan |
| Distribution | PASS: ten packaging/verifier cases, normalized archive/checksums, CycloneDX schema, GNU PO/MO comparison and browser-script syntax |
| PHP matrix | PASS: 8.3, 8.4 and 8.5 |
| Native matrix | PASS: 150 checks per environment in native CI and four official Docker cells (MySQL/MariaDB × plugins/marketplace) |
| Native coverage | Original/effective fingerprint separation; legacy/repeated migration; payload/known-ID preservation; actor/entity/origin/root/type negatives; stale review; active leases; audit rollback; independent renewal contenders; reconciliation and renewed original-parent completion |
| Native rendering | PASS: explicit false/true/zero values and escaped stored HTML in the actual GLPI Twig renderer |
| Traditional VM | PASS: GLPI 12.0.3 / PHP 8.3.6 / MariaDB 10.11.14; exact candidate install/activation and file verification |
| VM disposable clone | PASS: repeat install/preservation, uninstall/reinstall and all 150 native operation/association/batch/authorization checks |
| Browser staging | PASS in 9.4s: original creator approves one Task under existing parent 2338 without sending it |
| Controlled credential change | PASS: lab-only GLPIKey envelope rewrap preserves the PAT plaintext in memory; old metadata/approval is held and requires current import/review |
| Browser renewal | PASS in 15.0s: old approval cannot process; LINK-only role denied; exact intent/known parent previewed; unchecked/cross-site/repeated confirmations denied; success redirects to GET; refresh does not send; explicit processing creates only child 2347 |
| Independent native/live reads | PASS: 24 renewal + 35 previous append + 27 association/access checks |
| Browser regressions | PASS: ten cases in 30.7s covering configuration, native PHP truncation, roles/CSRF, original hierarchy, templates, alignment, narrow screens, Spanish/French and light/dark themes |

Live operation **10** retains original parent **2338**, actor **9**, original fingerprint,
intent hash, encrypted fields, node IDs and correlations. Effective authorization is
revision **2**, reviewed by that actor. The parent reference has zero create attempts
and no outgoing fields. Child **2347** has one verified send, the approved title,
one Azure correlation result and a real reverse hierarchy to 2338. Previous children
2339, 2340, 2345 and 2346 remain linked. One successful native renewal audit was found.
The ticket remains open; content transfer was restored to zero and administrator language/
theme preferences were restored. Default account policy remains unchanged.

The two-stage live test uses private write-once markers and must not be rerun blindly.
The envelope rewrap is **not** live PAT revocation/replacement, Entra rotation or an
authenticated Azure Boards visual walkthrough.

## Preserved failures and review scope

The first staging invocation used an anchored Playwright grep that matched no full test
title. It ran no test and queued no operation. The corrected filter passed on attempt 02;
`renewal-ci-b205f33-stage-attempt-01.log` is retained. No runtime workaround was introduced.
Source review corrected boolean rendering before this candidate; older candidate results
do not qualify that template change.

Base64 terminal transport was rejected by automatic review because its input state/size
could not be reviewed safely. A readable, delimited translation staging command was used;
subsequent QA transfer uses a separate commit/checksum-bound CI artifact. No secret was
transferred in those files and no installed runtime file was patched during transport.

Security-audit guidance supported a focused read-only source review of action rights,
actor/entity/destination binding, replay controls, secret handling and escaped output.
This is not a full independent audit or OWASP completion claim. Functional acceptance
is the separately authorized disposable lab/CI work recorded above.

Private evidence uses prefix `renewal-ci-b205f33`: install attempt 01, stage attempts 01/02,
rewrap attempt 01, confirmation attempt 01, live evidence attempt 01, native clone attempt 01
and regression attempt 01, with separately preserved browser result directories.

## Remaining stable gates

Rejected-payload editing/cancellation and full recovery/rotation qualification remain
open, with field authority and synchronization, polling/hooks, native discovery/routing/
rules/API, Repos/Pipelines, change approvals, optional Zabbix, dashboard, full security/
accessibility/recovery exercises and Marketplace readiness. Live Entra and broader Azure
process evidence remain required. No stable tag/release or Marketplace approval has been
published. Report-only changes do not qualify new runtime code.
