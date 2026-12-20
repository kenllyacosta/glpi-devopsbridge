# Explicit rejected-item recovery qualification

Stable decision: **HOLD**. This is a bounded recovery increment; it does not implement
editing/reapproving immutable intent, credential/process rotation recovery or existing links.

## Scope

An authorized creator can confirm a retry only when a node has no known remote ID and a
definite pre-send or explicitly classified HTTP rejection. Twenty-claim and Retry-After
budgets remain enforced. The atomic native DB transition advances fencing, preserves
payload/correlation/attempts and writes a minimal native ticket history entry. A failed
immediate audit rolls back the transition. Uncertain outcomes, active leases and known
remote IDs cannot use this action. Re-arming itself makes no provider call; subsequent
processing validates again before sending.

## First candidate

- Source: `cb899039d3cd68648368fb8271d78c13fd025ff9`.
- CI [50655455560](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50655455560): PASS.
- Archive SHA-256: `509d39fb50172ee6df6626393003b30df0150ef658736df9eeaa4d2b95e05897`.
- Runtime manifest SHA-256: `11f82e0fe440572cf415ce0a396cf88be7c7cc3893a4a5ef6e8df0bf7694ee0b`.
- CI ZIP artifact 17377183758 SHA-256:
  `3b2c41fc752494995e71143c91b2f30f676c5f84ce89e07bad95df28223b521b`.
- Independent Windows rebuild matches; actual installed VM runtime manifest PASS.
- Local PHP assertions 432, PHPStan/PSR-12, package tests 8 and redacted secret scan PASS.
- Native outbox: 46 checks PASS in both CI and the isolated VM clone, including atomic
  retry/audit failure, revocation, foreign scope, immutable intent/correlation, preserved
  successful parent, duplicate re-arm denial and no additional local nodes.
- Native environment: GLPI 12.0.3 / PHP 8.3 / MariaDB 10.11 / Ubuntu 24.04 VM.

E2E attempt 01: **FAIL**. After creating the parent on synthetic ticket 7, browser reload
resubmitted the previous processing POST and created the already approved pending child.
The fault injector correctly refused to run because the child was no longer unsent.
There was one parent (2341) and one child (2342), but advancing on refresh is unacceptable.
No recovery PASS is claimed for this attempt and no remote work items were deleted.

Evidence: `recovery-ci-cb89903-e2e-attempt-01.log`,
`recovery-ci-cb89903-native-fault-attempt-01.log`,
`recovery-ci-cb89903-native-outbox.log`,
`recovery-ci-cb89903-installed-manifest.log`; failed browser evidence retained separately.

## Corrected candidate

Source: `6e3d2c445745cb87fd149613ac2432845e532072`.
Successful confirm/process/reconcile/retry actions now redirect to GET outside the exception
handler. Browser reload must remain read-only. Draft preview still requires explicit approval.

Independent rebuild archive SHA-256:
`3f6863f1054c1eb63e765c63c88813fa048f6801cfc55ce2fff4d4ddaa618056`.
Runtime manifest SHA-256:
`06056ee83c3527a333299afa7af379abc38b7f4130354b9b0b61a62cc1f335a5`.
CI [50656184941](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50656184941):
all six jobs PASS, including PHP 8.3–8.5, native lifecycle/adapter analysis, 46 native
outbox checks, dependency audit, secret scan, gettext catalog integrity and package/SBOM.
CI artifact 17378437003 ZIP SHA-256:
`d2e6a0daf5bf783f069100105d43a4b3c9f236da4db6350f24228cdf299dafa1`.
Its archive/runtime match the independent Windows rebuild above. Installed VM runtime
manifest PASS; VM native outbox 46 checks and isolated clone lifecycle PASS.

The fresh recovery fixture is ticket 8. Its test first verifies parent creation finishes
on a GET and a reload retains the unsent child. The orchestrator then injects a synthetic
failure in provider validation before any HTTP call, using the actual tracked creator
session, native policy, processor and store. The browser explicitly confirmed retry,
reject forged/unconfirmed/repeated re-arms and create only the pending child with the
same parent. The synthetic fault is not represented as a real Azure outage.

Native fault injector and recovery E2E: PASS, exit 0/0. Verified real parent **2343** remains
unchanged; child **2344** was created after explicit retry. Independent expanded GET/WIQL
reads verified exact titles, actual reverse hierarchy, correlation uniqueness and attempts:
parent claimed once, child twice (one synthetic validation failure, one real creation).
The GLPI ticket stays open, transfer policy is restored to disabled and the authorized
default account states are preserved. No remote work items were deleted.

Eight additional regression E2E cases passed as one run: native configuration/input/CSRF,
anonymous/denied and sibling-entity authorization, existing hierarchy without a duplicate
parent, aligned mobile controls and Spanish/French light/dark rendering. The recovery
case was run separately; this is not reported as a full-product clean suite.

Corrected evidence: `recovery-ci-6e3d2c4-installed-manifest.log`,
`recovery-ci-6e3d2c4-native-outbox.log`, `recovery-ci-6e3d2c4-isolated-lifecycle.log`,
`recovery-ci-6e3d2c4-native-fault-attempt-01.log`,
`recovery-ci-6e3d2c4-e2e-attempt-01.log`,
`recovery-ci-6e3d2c4-regression-attempt-01.log`,
`recovery-ci-6e3d2c4-native-hierarchy.log`, with retained synthetic screenshots.

VM test-source SHA-256:

| Probe | SHA-256 |
|---|---|
| Recovery E2E | `37facc478971cdfb8d028a0afb1d4e37af37763737f979c141a49462220aa911` |
| Native pre-send fault | `ac30ae31283a83089dd59ec97fd38c97f9a652e77a13cce63dbf6cd98d9efcc7` |
| Native outbox | `684297b93eb5c0f01f030bceb4da76b30e26dd8a455f092074f180413267592d` |
| Independent remote verification | `98d6687a23e266bed4f8428db1a078913116c37d000a16b94521e2c0337c098d` |

No stable tag, release or Marketplace submission is qualified by this report.
