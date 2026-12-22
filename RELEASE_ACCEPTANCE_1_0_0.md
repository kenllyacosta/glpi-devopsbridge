# Release acceptance — prepared DevOps Bridge 1.0.0

Date: 2026-12-21, America/La_Paz; native evidence also uses 2026-12-22 UTC.

**GO for local technical acceptance of this exact candidate. HOLD for official stable
publication/catalog/Marketplace promotion.** The owner-approved functional scope is complete
for the tested package. Name/key confirmation, publicly reachable source/assets/downloads,
repository publication governance and external catalog/Marketplace acceptance are not qualified.
No public release, tag, push, merge, visibility change, external submission or GitHub Actions
execution was performed for this increment. A local version constant is not external approval.

## Exact source and distribution

- Product input commit: `69a3191b267e8f5c3fbd617de6b7701c849e6edc` (local branch feat/dashboard-marketplace).
- Archive: `dist/release-1-0-0-final-v3/glpi-devopsbridge-1.0.0.tar.gz`.
- Archive SHA-256: `984ff54b79e886c9a51e63d212a0154c29b3b4522576c1fe970193829357bc91`.
- Runtime manifest SHA-256: `f8e8d67eca6cc5d855cb8596cdef8b1de8bac569d64cfe834ab217dbf62b1f46`.
- 187 files under one devopsbridge root; 136 runtime manifest entries;185 SBOM components.
- Companions: SHA256SUMS, RUNTIME-SHA256SUMS, sbom.cdx.json and QA-METADATA.json.

A fresh Git export of the product commit and an independent Ubuntu build reproduce the
archive byte-for-byte. The two final manuals changed documentation only; the runtime manifest
is identical to the preceding 1.0.0 candidate. The new exact archive nevertheless passed VM
installation/readback and the entire four-cell native Docker matrix again. Evidence-only
files, QA harnesses, workflow files and catalog proposal XML are excluded by the package
allowlist. Later evidence commits do not change the package inputs. The SBOM's initial QA
candidate qualification marker is not a claim of public stable approval; this report is the
external qualification record and retains publication HOLD.

## Scope and requirement reconciliation

Included: entity-scoped connections/discovery, Entra ID/PAT; editable approved rich-text
parent/Task creation with mandatory Description; templates; existing/shared same-entity links;
child-only batches; durable intent/locks/fencing/retry/reconciliation; explicit authorization
renewal; retained manual hierarchy observations; bounded associated PR/run reads; local scoped
dashboard. See docs/V1_SCOPE.md and docs/TRACEABILITY.md.

Deferred by owner decision: Zabbix, bidirectional fields/comments, Service Hooks/polling,
full delivery ingestion, deployment approval gates and native routing/import-export/API
administration. None is advertised as implemented. No Zabbix code, schema, credential,
endpoint or dependency is shipped. Existing monitoring/security integrations are untouched.

## Executed acceptance

| Gate | Result | Evidence and practical scope |
|---|---|---|
| PHP logic | PASS |24 unique offline suites on PHP8.3.38,8.4.29,8.5.14; same final runtime manifest |
| Syntax/style/static analysis | PASS | Current PHP lints, domain PHPStan level6, pinned-native adapter level1, PSR-12; no blanket baseline hiding new findings |
| Dependencies | PASS | Composer validate/locked audit and npm audit; no reported advisories; no runtime Composer packages shipped |
| Secrets | PASS | Redacted current source scan and101-commit historical scan through69a3191; no findings; new manual/readback source also scanned |
| Native VM | PASS | GLPI12.0.3/PHP8.3.6/MariaDB10.11.14; installed1.0.0 active, schema0.1.8, exact187 files |
| MySQL/plugins | PASS | Final-v3 actual archive; lifecycle, outbox, recovery, observations, browser and exact installed bytes |
| MySQL/marketplace | PASS | Same final archive, MySQL8.4.13/PHP8.5.14 |
| MariaDB/plugins | PASS | Same final archive, MariaDB10.11.20/PHP8.5.14 |
| MariaDB/marketplace | PASS | Same final archive, native lifecycle/browser/storage and exact installed bytes |
| Upgrade/disable/uninstall | PASS | Additive split-DDL interrupted checkpoint resumed twice; all plugin rows preserved; deactivate/reactivate preserves; local-only uninstall/reinstall |
| Durable operations and authorization | PASS |150 real native DB outbox/link/batch/renewal checks per cell; independent contention/fencing and audit rollback; no Azure calls from fixtures |
| Recovery/backup/key maintenance | PASS, bounded | Native coordinated DB/key dump/rotation/restore; five populated secured groups;11 missing/truncated/mismatched-key rollback/quarantine/uncertain-reconciliation checks per cell and separate VM clone |
| Retained observations | PASS |44 native snapshot/scope/revision/audit/concurrency checks per cell; no ticket closure or comment import |
| Dashboard privacy | PASS | READMY sees only its one owned ticket despite>200 hidden candidates; hidden project options absent; shared parent deduplicated; unknown observations explicit |
| Native browser regression | PASS |19 selected final-v3 tests: connection/PAT, RBAC/entity/CSRF negatives, native forms, dashboard, icon, four listing links and persisted hierarchy;18 language/theme/viewport combinations |
| Rich text | PASS |39 native formatting/canonicality/XSS/media/privacy checks per cell; approved Description retained |
| Live Azure preservation | PASS |35 GET-only final checks; story2357,child2358,pipeline112/run3014; all18 authored fields across the approved pair preserved; sole run and main branch unchanged;0 remote writes |
| Azure Boards visual hierarchy | PASS, owner manual | Owner confirmed “Sí, la Task 2358 es hija de la historia 2357” after opening the actual pair and checking both directions. Automated visual controller initialization failed; not presented as Playwright PASS |
| Actual HTTP/TLS transport | PASS |28 local isolated TLS/hostname/redirect/body/header/deadline/JSON/retry/POST checks against production SecureTransport; no policy override, external route or real secret |
| Source security review | PASS, finite scope |14 source units, four reconnaissance assignments, three hunter waves, independent coverage critics and distinct clean final critic;0 confirmed or unresolved source-grounded candidates |
| Catalog XML | PASS structural |21 checks against unmodified official parser revision7efb0608eb2372a70417a4a66950b0098de8b4b0, including required/negative/version/URL-shape cases; no live approval |
| Reproducible packaging/SBOM | PASS |10 package adversarial tests; Git-export/Windows/Ubuntu equality; official CycloneDX1.6 schema and formats with offline references |
| Manuals/support | PASS | English/Spanish usage guides describe actual controls for story alone, story+Tasks, later Tasks, existing links and recovery; approved contact seguridad@aslan.com.do |
| GitHub Actions | NOT RUN | Owner explicitly requested local work without Actions; local results are not fabricated GitHub check statuses |
| Public URLs/name/live catalog/Marketplace | BLOCKED/NOT RUN | Repository remains private; no reserved key, public release assets, registration or external approval |

The private machine-checked summary `final-1-0-0-v3-summary.json` binds each native log digest
to the archive/manifest and requires all four cells,19 browser tests,28 transport tests,21
parser checks,187-byte inventory and35 Azure checks before issuing PASS. Evidence is retained
under /home/ubuntu/devopsbridge-lab/evidence/ on the authorized lab. No credentials, keys,
real session files, raw pipeline logs or private screenshots are attached to the distribution.

## Security scope, isolation and limits

The reviewed executable baseline is e7cd798. Final src/front/Twig/public/hook files are
unchanged; setup.php changes only the version constant. An independent delta reviewer
confirmed that correspondence, coherent metadata/contact and exclusion of test harnesses.
SECURITY_REVIEW_1_0_0.md summarizes the structured audit; the private canonical ledger/findings
passed the strict Linux no-follow validators. No prior compatible structured audit existed.
Zero surviving findings is finite source coverage, not a zero-defect or deployed security
certification. No cryptographic protections or mathematical foundations were attacked.

TLS and catalog fixtures use cached pinned image inputs, empty allowlisted environments,
network-none namespaces, read-only source/toolchain/app-data mounts, unprivileged UID, dropped
capabilities, no-new-privileges, disabled IPC and explicit CPU/memory/PID/file/disk/time limits.
TLS uses only isolated loopback and dummy certificates. No dependencies or real credentials
were supplied. Functional GLPI integration uses separately authorized disposable databases;
it is not mislabeled as the source-audit sandbox. Audit checks themselves were source-only.

Actual Azure evidence is one authorized Agile project and identity; fixtures cover other
metadata/state/type cases, not a claimed live survey of all custom processes. Positive
populated associated PR/run rendering remains synthetic; real run reading and rejection of
an unrelated run are qualified. No code/log/artifact download is implied. PHP8.4 has offline
coverage, not an invented native installation. Only GLPI12.0.3 is declared compatible.

Recovery covers the documented plugin/database/key cases. It does not guarantee every native
core power-loss schedule or unconditional exactly-once behavior after local evidence loss.
A restored environment must remain isolated/transfer-disabled until remote commit windows
are reconciled. Retention/purge is an operator policy; no automatic per-record expiry is
advertised. Production deployments need their own HTTPS/proxy/egress/backup/identity controls.

Dedicated disposable Compose containers/named volumes were removed. The main authorized lab
remains available at http://192.168.160.143:8088/. The default administrator stays active and
normal/post-only/tech remain inactive as previously authorized. No production system, remote
branch, permission or deployment was changed.

## Retained failures and superseded candidates

Earlier date-label mismatch, test HTML quote assumptions, PHPStan shared-cache permissions,
fixture file permissions, unsupported test cURL constant and canonical field-order assertion
were corrected with original logs retained. The RC and initial1.0.0 archives passed their
own matrices; final-v2 was an uninstalled documentation intermediate. Only final-v3 with the
hash above is the current candidate. Runtime source did not change to hide failed tests.
Both native/browser Windows controllers failed to initialize; the user supplied the separately
labeled manual Boards result. No security barrier was bypassed and no automated result invented.

## Publication HOLD and remaining external steps

1. Confirm/reserve devopsbridge with catalog maintainers; indexed absence is not confirmation.
2. Complete the authorized public repository/governance path. Read-only GitHub metadata
   confirms the private repository/owner. Branch-protection inspection returned HTTP403:
   “Upgrade to GitHub Pro or make this repository public to enable this feature.” Neither
   branch protection nor required hosted checks is claimed verified or bypassed.
3. Establish and anonymously verify the public XML/logo/screenshots/readme/support/download
   URLs, matching the exact immutable archive. Prepared XML state=stable is a proposal,
   not proof that a stable download currently exists.
4. Finish the official catalog submission and Marketplace review. Retain their actual
   responses. Publication authorization remains conditional on applicable release gates;
   the owner's visual hierarchy confirmation is not a new release/visibility authorization.

MARKETPLACE_SUBMISSION_DRAFT.md and RELEASE_NOTES_1_0_0.md are prepared, not transmitted.
The bundled checklist is the release-gate template; this report records actual local results
without checking unavailable external gates or marking NOT RUN as PASS. No additional deferred
feature is required to close this owner-approved functional scope.
