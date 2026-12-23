> Historical increment: see RELEASE_ACCEPTANCE_1_0_0.md for the final prepared1.0.0 package and current GO/HOLD decision. Original evidence below is retained.

# Dashboard and distribution qualification — 2026-12-21

Decision: **GO for this development increment; HOLD for stable publication.**
The owner explicitly deferred Zabbix and narrowed the remaining functional scope to existing
features, the dashboard and technical catalog/Marketplace preparation. See docs/V1_SCOPE.md.
Earlier broad roadmap reports are historical; deferred epics are not functional blockers
under the revised scope. Mandatory security and distribution gates remain in force.

No GitHub Actions, push, merge, public release, visibility change or Marketplace submission
was performed for this increment. Version remains 0.1.0-dev. No external approval is claimed.

## Delivered behavior

- Native dashboard reachable from plugin configuration and the ticket tab for authorized
  central-interface users. Filters cover exact entity, connection, recorded project GUID
  and UTC ticket-creation period.
- Ten local metric cards, timing definitions, unknown-observation indicators and evidence
  timestamps. Shared parent Work Items are counted once. Completion uses retained process
  categories rather than guessed state names. Deployment/change metrics remain unavailable.
- Native ticket visibility is applied before the query limit, with a per-ticket check and
  final actor/entity/connection revalidation. No provider requests occur when opening it.
- Native controls, associated date labels, translations, light/dark themes and responsive
  desktop/tablet/mobile layout. Invalid filters fail without partial aggregate disclosure;
  bounded cohorts and authenticated-session request limits protect query cost.
- No shipped Zabbix implementation, schema, permission, secret or dependency. The uninstalled
  prototype was preserved privately outside the distribution. No Zabbix system was touched.
- Compatibility is deliberately limited to the qualified GLPI 12.0.3 patch; the core maximum
  constraint is exclusive (<12.0.4). Other GLPI 12 patches require additional qualification.

## Exact candidate

Archive: dist/dashboard-v5/glpi-devopsbridge-0.1.0-dev.tar.gz

SHA-256: 0e29be6ab1540ac63184837d54c81da6193ba963b3a7d1dae0b07192f29c6a13

Runtime manifest SHA-256: 385f853cae92b19cdc6d877cc44e09be0481fcf4270b6ea2c66e53fc3d9753ee

The complete archive reproduced byte-for-byte from current source at SOURCE_DATE_EPOCH=0.
187 installed files match exactly, with no extras or links. Its CycloneDX 1.6 SBOM has 185
file components and passed the locally retained official schemas without network retrieval.
The runtime manifest covers 136 executable/template/translation/asset files. Test harnesses,
lab data, tools and catalog proposal XML are excluded by the existing package allowlist.

## Validation

| Check | Result / evidence |
|---|---|
| Offline suite, PHP 8.3.38 / 8.4.29 / 8.5.14 | PASS, 24 unique entrypoints on each version, including 18 dashboard aggregation checks |
| Domain PHPStan level 6 and PSR-12 | PASS |
| Native adapter PHPStan against pinned GLPI 12.0.3 | PASS, dashboard-v5-native-analysis-attempt-02.log |
| Composer validation and locked dependency audit | PASS; no reported advisories |
| Packaging adversarial/reproducibility tests | PASS, 10 tests |
| Gitleaks current source | PASS, no findings; private redacted JSON report |
| Main VM GLPI 12.0.3 / PHP 8.3.6 / MariaDB 10.11.14 | PASS, v5 installed and available over HTTP |
| Native browser dashboard | PASS, 4 tests; 18 language/theme/viewport combinations; dashboard-v5-browser-attempt-01.log |
| Installed-class provenance and real-session DOM rendering | PASS, dashboard-v5-native-readback-attempt-03.log |
| Docker MySQL, plugins + marketplace locations | PASS both cells, dashboard-v5-container-mysql-*-attempt-01.log |
| Docker MariaDB, plugins + marketplace locations | PASS both cells, dashboard-v5-container-mariadb-*-attempt-01.log |
| Native READMY privacy regression | PASS in all four cells: one owned ticket visible despite >200 hidden candidate rows; hidden projects absent |
| Native lifecycle/outbox/rotation/recovery/UI/exact bytes | PASS in all four disposable cells, retained private logs |
| Existing real Azure QA evidence preservation | PASS, 35 GET-only checks, dashboard-v5-preservation.log |
| Final installed bytes and official SBOM schema | PASS, dashboard-v5-installed-bytes.log / dashboard-v5-sbom-schema.log |
| Catalog parser compatibility | PASS 21 checks, dashboard-catalog-parser-attempt-01.log; structural only |
| QA cleanup and availability | No dedicated QA containers/volumes remain; main lab URL returns HTTP 200 |

Private native evidence is retained under /home/ubuntu/devopsbridge-lab/evidence/ on the
explicitly authorized lab VM. No credentials, browser sessions or private screenshots are
included here or in the package. The preservation probe confirms the approved story/task,
18 authored fields, sole QA pipeline run and Azure main branch remain unchanged, with zero
remote writes. Existing positive linked-PR/run observation limits remain documented in
LINKED_PIPELINE_QA.md; synthetic populated rendering is not claimed as positive live linkage.

## Failures retained and resolved

The early v2 browser test exposed mismatched native date-input labels. The implementation
was corrected using inspected native macros and passed in v3/v4/v5. No core edit was made.
The final CLI readback initially assumed quoted HTML input IDs; GLPI's macro emits valid
unquoted IDs. The test now parses the DOM and passes; browser DOM checks already passed.
The first v5 static-analysis invocation could not write a shared /tmp PHPStan cache; a private
QA TMPDIR resolved this infrastructure issue and the second analysis passed. Historical
failure logs remain available rather than being overwritten.

## Marketplace and stable publication boundaries

The unmodified official catalog parser from glpi-project/plugins revision
7efb0608eb2372a70417a4a66950b0098de8b4b0 ran in a bounded, unprivileged, read-only,
network-disabled sandbox. Required metadata, multilingual tags, versions, URL shape and
negative cases passed. The XML remains an alpha development proposal, not final release
metadata. The existing icon, plugin-list links and synthetic screenshots remain shipped.

Outstanding publication work: confirm name/key with catalog maintainers; complete public
repository/contact/asset/download URLs and reachability; finalize stable metadata/version;
qualify the resulting exact stable package and issue a final GO/HOLD decision. External
catalog/Marketplace review and approval are still pending. Existing documented live transport
fault-injection and full product security-review gaps were not silently marked PASS by this
increment. PHP 8.4 has offline coverage, not a newly claimed native integration installation.

Future bidirectional sync, hooks/polling, deployment approval gates, routing administration,
full delivery ingestion and Zabbix are explicitly deferred, not required to complete this
revised functional scope. No stable release may be recommended merely by renaming this
successful development candidate.
