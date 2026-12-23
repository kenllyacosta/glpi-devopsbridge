# Offline delivery increment — 2026-12-21

Decision: **HOLD for stable publication**. No GitHub Actions, push, PR, merge, tag or
release was performed in this iteration. This is partial US13 implementation and native
US10 prerequisite research, not completion of either story or the product roadmap.

## Source and exact local candidate

- Runtime source: `0e477073692842b69e2d44bab489efc272965165`.
- Additional test/design-only consolidation: `8bc0e49`; no distributed bytes changed.
- Version: `0.1.0-dev`; schema unchanged at `0.1.8`.
- Archive: `glpi-devopsbridge-0.1.0-dev.tar.gz`.
- Archive SHA-256: `a9c7526577db51ce70ff7f2cfc9be837327671bf3b502536f773ab302d472b29`.
- Runtime manifest SHA-256: `4c87cb030faa1bbf8833550c438d0d0e646688ddfe8f247169aa61cdbc79371e`.
- 174 distributed files, including documentation and embedded manifest/SBOM.
- Windows and Ubuntu package builds matched byte-for-byte. Hardened extraction checked
  regular files, unique safe paths, one root, bounded sizes and matching embedded companions.
- Native install used the entire extracted directory after coordinated database/key backup.
  Prior code retained outside the web root; no runtime source overlays or core changes.

## Implemented

1. `PipelineReader`: single bounded GET, exact pipeline/run identifiers, strict states and
   UTC timestamps, minimized run summary; implements the existing pipeline contract.
2. `RepositoryReader` and repository contract: single bounded GET, exact project/repository/PR
   identity, minimized title/status/draft summary. No identities or source content returned.
3. `ArtifactRelations`: bounded parsing of native Azure PR artifact identifiers, encoded
   separators handled once, deduplication, foreign project rejection and no URL fetching.
4. Composer QA integration, negative fixtures and a native installed-class provenance probe.
5. Native suspension/history proof consolidated: global suspension bypasses plugin callbacks
   despite an active plugin state. Same-second cycles require monotonic retained witnesses.
   Production field guards/hooks are still not implemented or enabled.

Exact contracts and official API references: [docs/DELIVERY_READERS.md](docs/DELIVERY_READERS.md).

## Observed validation

| Check | Result and scope |
|---|---|
| Full local PHP suite | PASS, 1,071 checks; new 113 use synthetic GET responses |
| PHPStan | PASS, configured domain level 6 |
| PHPCS | PASS, runtime PSR-12 rules |
| Composer manifest/lock | PASS, strict validation |
| Composer dependency audit | PASS, no reported vulnerability advisories at execution |
| Gitleaks | PASS, redacted current-source scan; no findings |
| Package tests | PASS, 10 reproducibility/inventory/path tests |
| Traditional VM install | PASS, GLPI 12.0.3 / PHP 8.3.6 / MariaDB 10.11.14 |
| Installed archive equality | PASS, all 174 files, no extras or links |
| Installed delivery fixtures | PASS, 113 checks with six actual installed class/interface provenance checks; synthetic transport only |
| Isolated clone repeat install | PASS, 12 native metadata/preservation checks |
| Native listing browser test | PASS, three languages, light/dark, mobile, Ajax/idempotency and other-card isolation |
| Isolated native suspension | PASS, 35 checks, exact original core setting restored |
| Real Azure delivery requests | NOT RUN; no real run/PR fixture selected and no permissions expanded |
| New delivery UI/authorization E2E | NOT RUN; no delivery native route or UI introduced |
| PHP 8.4/8.5 and four Docker cells | NOT RUN for this new revision; historical passes do not qualify these bytes |
| GitHub Actions | NOT RUN, explicitly excluded by owner for this iteration |

The first synthetic run uncovered PHP's raw date-parser exception for an invalid hour.
The reader now catches it and returns a fixed diagnostic without the response value or
chained raw exception. Corrected tests and analysis passed. No live credentials were used.

Private VM evidence is retained under `/home/ubuntu/devopsbridge-lab/evidence/`:
`delivery-v1-installed-exact.log`, `delivery-v1-native-attempt-01.log`,
`delivery-v1-metadata-attempt-01.log`, `delivery-v1-plugin-links-e2e.log`,
`delivery-v1-native-suspension.log`. Database/key backups remain private with mode 600.
No GLPI screenshots or secrets were exported. Browser language/theme preferences restored.

Connection 15 remains active with transfer and sync disabled; QA connections 16–18 remain
inactive with transfer/sync disabled. Native administrator `glpi` remains active; authorized
default `normal`, `post-only`, `tech` accounts remain inactive. No Azure items or credentials
were created/modified and no production system was used.

## Remaining gates

Delivery readers are provider capabilities with **no native endpoint, UI, persistence or
scheduled processing**. A project GUID is not authorization. Native callers must derive
and freshly revalidate actor/entity/ticket/connection/project access before reads and
before displaying or saving data. Native scope tests and real Azure delivery fixtures are
required before exposure. Run success is never treated as production deployment approval.

Continue native field revision/lifecycle coordination before bidirectional writes; then
qualify conflict authority, private comments and scheduled synchronization. Service Hooks,
complete Repos/Pipelines evidence, change approvals, optional Zabbix, dashboard and stable
security/catalog/recovery qualification remain open. No early 1.0 promotion or CI waiver.
