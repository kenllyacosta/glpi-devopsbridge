# Ticket hierarchy increment — qualification record

Decision: **HOLD for stable/publication**. Development version 0.1.0-dev; schema 0.1.3.
This report records observed incremental evidence, not completion of the full roadmap.
Latest qualified runtime: `7c40974fcb27a7fe714b1c74c27ae13f5603d4c1`; see the final
candidate section below. Later test-only refinements do not change packaged runtime bytes.
Source: feature branch `feat/ticket-workitem-hierarchy`, initially based on
`138eee50f45bb0ce450609a23b0d5ae66dac86e5`; working changes require their own final CI run.

## Environment and evidence provenance

Authorized disposable Ubuntu VM; GLPI 12.0.3, PHP 8.3.6, MariaDB 10.11.14.
Native lifecycle/outbox tests use the separate `devopsbridge_catalog_lifecycle` database.
Real creates use only the explicitly authorized Azure sandbox and synthetic GLPI tickets.
No provider credentials, session cookies or database snapshots belong in this repository.
Original logs, failed attempts and screenshots remain in the private VM evidence directory.

The baseline private GitHub CI run
[50639768619](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50639768619)
passed PHP 8.3/8.4/8.5 checks, secrets, native lifecycle and candidate gates for the
preceding metadata increment. It does not qualify the later outbox/UI code.

## Observed results

| Check | Result and scope |
|---|---|
| Local PHP logic/negative suite | PASS: 315 checks, including 56 gateway, 42 processor fault and 24 draft checks; synthetic responses do not count as live integration |
| Domain PHPStan level 6 / PSR-12 | PASS locally; adapter analysis against native GLPI separately PASS on tested stages |
| Native encrypted outbox | PASS: 25 checks at initial outbox stage, including independent PHP contenders and stale fencing; expanded final suite needs rerun |
| Isolated lifecycle | PASS: repeated install preserves encrypted state, uninstall removes local tables, fresh reinstall succeeds; main lab was not uninstalled |
| Additive lab upgrade | PASS: existing connection 8 encrypted credential was preserved byte-for-byte |
| Live processor hierarchy | PASS: synthetic ticket 2, operation 1; parent 2329 and Tasks 2330/2331 verified using actual Hierarchy-Reverse relations |
| Repeat live invocation | PASS: same operation/IDs, all steps idle, no additional create |
| Native ticket UI authorization | PASS: anonymous/unauthorized and sibling-entity reads/writes denied; native CSRF and nonexistent-ticket checks |
| Native editable UI creation | PASS: synthetic ticket 3; parent 2332 and child 2333; add/edit/remove preview, explicit approval, invalid approval denial and desktop/mobile checks |
| Package / SBOM | PASS: eight package tests, deterministic single root, runtime manifest, official CycloneDX 1.6 schema validation on tested stages |
| Dependencies / secrets | PASS on tested stages: Composer audit and redacted Gitleaks source scan |

### Exact historical tested artifacts

`work-outbox-stage03`: archive SHA-256
`ba5b2fe32d7d2823303c2d8f7ee7ae98e6349153cd1b9ae8090703b466664b5d`;
runtime-manifest SHA-256
`b7257d125f8dd0661dffbe51fb1df14772451cbb90ea05131a423308bc4ae561`.
This stage produced the live processor hierarchy and repeat-invocation evidence.

`ticket-ui-stage02`: archive SHA-256
`e2d0cd1ae53df9917865129ac8f5d90d443d9f5da2ac090019a922294f5d298e`;
runtime-manifest SHA-256
`ee8eb12bd2e636567899ef08b2890d6cb56901853c86647cfa001ec9b61aeb80`.
This stage produced the real native-form parent/child demonstration. Subsequent
translations, quota, redaction and control refinements require a new final candidate.

## Failures retained and corrected

- Initial CLI login was not a tracked web session, so native session checks stopped the
  probe before data transfer. The probe now reuses a real browser-authenticated session;
  native session validation remains enabled.
- The probe initially imposed a shorter cookie-name bound than GLPI's actual SHA-512
  name. The test transport now accepts exactly GLPI's verified naming format.
- Initial editable preview required AreaId/IterationId values based on metadata alone.
  Live title-only creation demonstrated native provider defaults; these internal IDs are
  now protected fields and paths/defaults are left to Azure process validation.
- Processor fault tests exposed missing response-ID equality verification. Both normal
  read-back and reconciliation now reject a response for another ID.

## Open release gates

Final revision-bound CI/artifact rerun; expanded native outbox checks; final translations
and full E2E; actual Boards visual acceptance; live Entra/process matrix; HTTPS deployment;
explicit reapproval after connection/credential changes; blocked-intent recovery; link/unlink
and shared stories; templates/sync/hooks/cron; Repos/Pipelines/change approvals/Zabbix/KPIs;
complete retention/quotas/audit; Docker/MySQL/native environment matrix; full security review;
reproducibility and final Marketplace metadata/URLs/name review. The account's GitHub
repository remains private and no stable tag/release or Marketplace approval is claimed.

## Final candidate qualification for this increment

Source runtime: `7c40974fcb27a7fe714b1c74c27ae13f5603d4c1`.
GitHub CI [50647712003](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50647712003):
all six jobs PASS, including PHP 8.3/8.4/8.5, source/history secret scans, native lifecycle,
33 native encrypted outbox checks and the gated candidate/SBOM/package job.
Artifact ID `17375275324`; private draft PR
[1](https://github.com/kenllyacosta/glpi-devopsbridge/pull/1).

- Archive SHA-256: `9cfe6248d5ac234c63e01b951426906858214cdc4b179dab8befb98e73d7ae7f`.
- Runtime-manifest SHA-256: `e212c4b37e06a1bd8f38773206d1c3229dcc4fca777161a02f68b2e34ec59797`.
- GitHub ZIP SHA-256: `f85da66793c012c77556d0c3dac3b24dabc236a03167dd3064903c0a4d2e725f`.

The archive exactly matches an independent Windows build from that commit. The exact CI
archive was installed into the VM, installed through native `plugin:install --force` and
activated. All installed runtime manifest entries passed verification. Native checksums
of all three plugin tables were unchanged by the additive installation. The separate
disposable database passed the 33 outbox checks and repeated-install/uninstall/reinstall
again using these installed bytes.

Final-artifact browser evidence: 15 of 16 cases passed in
`hierarchy-ci-7c40974-full-e2e-attempt-01.log`; the remaining mobile assertion used a fixed
height that incorrectly included GLPI's 10px top/bottom label padding. Inspection confirmed
the label was one 20px text line, with the correct full-width mobile classes. The assertion
now checks text height after subtracting padding/borders and verifies adequate width.
The affected creation case then passed in `hierarchy-ci-7c40974-mobile-rerun-01.log`.
Thus all 16 cases have passing evidence on the same runtime; this is not represented as
a single clean 16/16 run. Original failures and screenshots were retained.

The native minimum-privilege case used a dedicated profile with native configuration,
plugin configuration and catalog rights all zero, and only plugin VIEW/CREATE granted.
The assigned technician created parent 2334, was blocked from creating the pending child
when CREATE was revoked, then resumed with the same parent after explicit restoration and
created child 2335. Connection administration remained HTTP 403. Ticket 4's corrected
editable form created parent 2336 and child 2337. Each child was verified by the provider
GET after create. Queue `completed` means creation/relationship verification completed,
not completion of the work in Azure Boards.

The stored connection's transfer flag was restored to zero. Synthetic GLPI tickets remain
open (statuses 1/2). Default administrator access is retained; temporary QA identities are
restricted to this disposable lab and must be disabled when ongoing QA finishes.

Final test sources: `tests/e2e/creator-permissions.spec.mjs` SHA-256
`44a377878ae8bcf173483131c7bdb0fce03360e81eb04632b50b4d2d5dccbd03`;
`tests/e2e/ticket-work-items.spec.mjs` SHA-256
`f4cd417f45cfeb48279e792efc54d4d12f6a8ed2a7c01b7aede03f54ddb9f589`.

Additional corrected failure: replacing fixed-mtime archives without executing installation
left an old compiled Twig template active. The installer now uses the verified native
`CacheManager::resetCompiledTemplates()` API. The final native installation cleared the
old template; computed classes/geometry and the corrected form flow verified the new one.
No GLPI core file was changed. The automatic desktop browser controller could not start
because its Windows sandbox helper failed; separate Azure Boards visual acceptance remains
NOT RUN. The provider API hierarchy evidence is unaffected.

This closes this increment's specific CI/artifact/native/browser checks. It does not close
the later functional/security/environment/Marketplace gates listed above; stable remains HOLD.
