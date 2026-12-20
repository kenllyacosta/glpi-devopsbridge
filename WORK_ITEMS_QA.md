# Ticket hierarchy increment — qualification record

Decision: **HOLD for stable/publication**. Development version 0.1.0-dev; schema 0.1.3.
This report records observed incremental evidence, not completion of the full roadmap.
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
