# Iteration 01 report — 2026-12-19

Decision: **HOLD for production, stable release and publication.**

## Delivered

- Inspected initially empty workspace and parents; no pre-existing AGENTS.md found.
- Downloaded and inspected pinned GLPI 12.0.0 and official example sources.
- Verified core PHP 8.3–8.5, MariaDB 10.11+/MySQL 8.0+, native APIs and CSRF breaking changes.
- Recorded architecture ADRs, durable-operation/reconciliation design, complete versioned
  product backlog, two-week sprint sequence and requirements/Marketplace matrices.
- Added GPL-licensed plugin lifecycle scaffold, native administrative status tab, provider
  interfaces, read-only CLI connection POC and real parent-relation preview builder.
- Added offline tests, guarded lifecycle harness, initial CI, draft XML and multilingual groundwork.
- Added project policies and English documentation with Spanish installation/user guides.

## Executed evidence

Local command results: [iteration-01.txt](evidence/iteration-01.txt).
Local Markdown links were also checked: PASS across 28 documents. Catalog XML is
well-formed; accepted-schema/Marketplace validation has not been performed.

| Check | Result |
|---|---|
| Source GLPI revision | cd812fbc82eaa8d0356d0fb650842069c1c18f4e (12.0.0) |
| Source example revision | 20758a44a4cf0eeeca1150933f2a010d4d1686c6 |
| Portable PHP | 8.3.38 x64; official archive SHA-256 verified before execution |
| Offline tests | PASS, 27 checks; synthetic values; no network |
| PHP syntax | PASS, 16 plugin/tool/test PHP files |
| Composer 2.11.4 validation | PASS (`validate --strict`); no external packages locked |
| Composer audit | SKIPPED: no packages; advisory fetch during lock generation was network-restricted |
| Live GLPI lifecycle | NOT RUN: no configured GLPI/database lab |
| Docker lab | BLOCKED: installed CLI, engine pipe unavailable |
| Live Azure connection/create | NOT RUN: no authorized lab identity/project supplied |
| CI execution / Marketplace review | NOT RUN; no public repository or publication action |

## Limitations and risks

The scaffold is not the completed 0.1.0 scope: there is no connection CRUD, encrypted
secret persistence, metadata discovery UI or live auth acquisition. The administrative
tab is informational. The hierarchy preview is not a remote creation POC; no User Story
or Task was created, and no retry/idempotency claim has been proven remotely.

Installability follows inspected native signatures but remains unverified at runtime.
The lifecycle test harness itself needs lab validation. Broader 12.x compatibility is not
certified. Name availability, comparative plugin review, catalog acceptance and public
contacts remain unresolved. XML is deliberately a non-publishable draft.

The current HTTP POC is for trusted-DNS lab CLI use. Production requires additional egress/DNS
controls, shared transport abstractions, policy enforcement and integration qualification.
The CI is a baseline, not the complete requested release pipeline. Static analysis, standards,
SBOM, secret scanning, integration and E2E jobs remain open.

## Next iteration

1. Bring up disposable GLPI 12 labs on VM and Docker with both database engines; execute
   lifecycle/UI tests and record evidence before declaring the skeleton installable.
2. Implement entity-scoped connections and dedicated native rights with negative tests.
3. Implement native encrypted-secret/rotation adapter and Entra acquisition/refresh.
4. Test project/process metadata and scoped read connectivity in an authorized Azure lab.
5. Implement durable operations/correlation/locks before live parent/child writes; validate
   remote hierarchy and partial/uncertain/concurrent failure handling.
6. Add static analysis/standards tooling and expand CI as features become testable.

No production system was modified. No code, release, catalog entry or remote Work Item
was published. A running disposable lab and authorized Azure test access are prerequisites
for the outstanding integration evidence; credentials must not be sent through chat.
