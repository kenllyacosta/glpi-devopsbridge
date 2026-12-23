# Product backlog

**Scope update, 2026-12-21:** [V1_SCOPE.md](V1_SCOPE.md) is the authoritative 1.0 scope.
The original sprint/commitment table below is retained as the historical product plan.
Zabbix and the other unfinished integration epics are deferred. Remaining 1.0 work is the
dashboard, qualification of current features and technical catalog/Marketplace preparation.

Planning baseline: two-week sprints, one small cross-functional team. Estimates are
relative story points (SP), not delivery promises. Re-estimate after live GLPI/Azure spikes.
P0 blocks foundational safety or release; P1 is committed 1.0 functionality; P2 is future.
Every story includes permission failures, entity isolation, translation and synthetic tests.

| Epic / version | Feature / user story | Tasks | Acceptance criteria | Depends | Priority | SP | Sprint |
|---|---|---|---|---|---|---|---|
| E01 / 0.1 | F01 / US01: maintainer verifies GLPI 12 APIs | Inspect pinned core/example, license, catalog; record ADRs | Sources and unresolved checks recorded | — | P0 | 5 | S01 |
| E01 / 0.1 | F02 / US02: admin installs, upgrades, disables and uninstalls | Lifecycle, migration harness, VM/Docker labs | Fresh install, repeated upgrade, disable preservation and local-only uninstall PASS on both engines | US01 | P0 | 8 | S01–02 |
| E01 / 0.1 | F03 / US03: admin manages multiple scoped connections | Models, RBAC, grants, native UI, audit | Nonadmin denied; inactive/revoked connections unusable; sibling entities isolated | US02 | P0 | 13 | S02–03 |
| E01 / 0.1 | F04 / US04: admin authenticates securely and rotates credentials | Entra acquisition/refresh, PAT fallback, GLPIKey adapter/rotation, TLS/SSRF | No plaintext secrets/logs; missing key fails closed; revocation and rotation tests PASS | US03 | P0 | 13 | S03–04 |
| E01 / 0.1 | F05 / US05: admin tests connectivity and discovers project metadata | Projects/teams/types/fields/states/paths/identities, paging/cache, safe errors | Custom process and required-field fixtures; no silent User Story fallback | US04 | P0 | 13 | S04–05 |
| E02 / 0.2 | F06 / US06: technician edits and approves ticket preview | Ticket tab, title policy, story/criteria editor, Tasks editor, privacy consent | Add/edit/remove children; no invented requirements; scope checked before preview and send | US05 | P0 | 13 | S06 |
| E02 / 0.2 | F07 / US07: worker creates one story with real children | Durable intent/outbox, locks, correlation, POST parent, persist ID, POST Tasks, verify relation | Hierarchy visible in Boards and confirmed through API; IDs persisted | US06 | P0 | 13 | S07–08 |
| E02 / 0.2 | F08 / US08: technician recovers partial or uncertain operations | Retry state machine, reconciliation, link existing, append Tasks, unlink local, history | Timeout/concurrent click does not duplicate; successful story/Tasks retained; ambiguous match blocks | US07 | P0 | 13 | S08–09 |
| E03 / 0.3 | F09 / US09: admin maintains reusable task templates | Six example categories, selectors, versioning, overrides | Entity/category/request/project templates selectable and editable; zero forced Tasks | US06 | P1 | 8 | S10 |
| E03 / 0.3 | F10 / US10: technician synchronizes controlled fields | State/priority/identity maps, revision conflicts, progress, private comments, loop suppression | Concurrent changes retained; no auto-close; comment privacy PASS | US08 | P0 | 13 | S11–12 |
| E04 / 0.4 | F11 / US11: admin receives authorized events | HTTPS auth, inbox, size/schema/scope/rate checks, dedup/replay/order | Duplicate/out-of-order/spoofed/oversized messages cannot mutate wrong entity | US10 | P0 | 13 | S13 |
| E04 / 0.4 | F12 / US12: admin syncs without public ingress | CronTask worker, scheduling, queue health, retention | Polling converges without webhook; bounded work and retry budgets | US10 | P1 | 8 | S14 |
| E05 / 0.5 | F13 / US13: technician consults code and delivery evidence | Repos branches/commits/PRs, builds/tests/releases/deployments, artifact links | Native story relationships shown; no automatic logs/artifact download | US10 | P1 | 13 | S15–16 |
| E06 / 0.6 | F14 / US14: release operator links native GLPI changes | Change tab, validation model, environments/windows/revocation | Authorized change linked to exact project/pipeline/version/environment | US13 | P0 | 8 | S17 |
| E06 / 0.6 | F15 / US15: pipeline blocks unapproved production deployment | Authenticated gate, fresh approval checks, bounded authorization, examples YAML/Classic/PS/Bash | Missing/expired/revoked/wrong-window/wrong-run approval denies; evidence recorded | US14 | P0 | 13 | S18–19 |
| E07 / 0.7 | F16 / US16: admin optionally controls Zabbix maintenance | Capability/config, approved host scope, maintenance with data collection, health/evidence/expiry | Zabbix absence harmless; narrow scope; failures handled; Wazuh unchanged | US15 | P1 | 13 | S20 |
| E08 / 0.8 | F17 / US17: manager reads segregated indicators | Native cards, source timestamps, entity/project/period filters, queue/connection health | All requested KPIs reproducible; counts do not reveal sibling entity data | US12, US13, US15 | P1 | 13 | S21–22 |
| E09 / 0.9 | F18 / US18: maintainer qualifies security and UX | PHPStan, standards, audit, secrets, OWASP negatives, accessibility, light/dark, translations | No unresolved high/critical; French/Spanish compiled catalogs; E2E PASS | All runtime stories | P0 | 13 | S23–24 |
| E09 / 0.9 | F19 / US19: maintainer builds catalog-ready reproducible archive | XML validation, logo/screenshots, pinned tooling/lock, SBOM/checksum, docs/recovery | One devopsbridge root; two builds identical; full catalog matrix PASS | US18 | P0 | 8 | S25 |
| E10 / 1.0 | F20 / US20: owner makes evidence-based release decision | beta/rc qualification, compatibility matrix, GO/HOLD report, explicit publication approval | All stable criteria PASS and owner authorization recorded | US19 | P0 | 8 | S26 |

S01 is in progress. The initial scaffold partially addresses US01/US02/US05/US06;
none is marked fully accepted solely because source files exist. Sprint dates are unassigned.
Capacity and live-service access are unknown; do not interpret S26 as a promised date.

US13 increment: GET-only pipeline run and PR summary adapters plus bounded native PR
artifact parsing have synthetic qualification. Native authorization/views and real delivery
evidence remain pending; see DELIVERY_READERS.md. No Actions run is required to execute
their Composer tests locally; no stable gate is waived while CI is unavailable.

## Sprint completion policy

The initial ticket creation increment now has a native tab, editable/approved draft,
encrypted durable intent, fencing/reconciliation and real sandbox parent/child evidence.
US09 literal templates now have exact-artifact native, UI, scope and live hierarchy evidence.
US06–08 remain partially accepted: existing-item links and subsequent Task batches have
exact-artifact native/browser/live evidence; blocked-intent reapproval and complete
recovery/rotation qualification remain open. See WORK_ITEMS.md and WORK_ITEM_BATCHES.md.
No roadmap version is accepted solely from this demonstration; later epics remain committed.

Each sprint produces reviewable code, tests, updated traceability and a demonstration
in a disposable environment. Failed or unavailable mandatory checks keep the story open.
Reserve time for review, security fixes and dependency updates rather than filling all
capacity with feature implementation. Re-plan at the end of each two-week iteration.

## NexTool comparison delta

Source and decisions: [COMPARISON_NEXTTOOL.md](COMPARISON_NEXTTOOL.md). These additions
do not imply that the competitor's advertised behavior was audited. Native features
below are committed 1.0 scope and require capacity re-planning; S26 is not a fixed promise.

| ID / version | User story and tasks | Acceptance criteria | Depends | Priority | SP | Target |
|---|---|---|---|---|---|---|---|
| US21 / 0.1–0.2 | Admin defines fixed/template rules, empty policy and variable grants; build engine, native editor and metadata binding | Four empty policies; required/type/list/read-only checks; private variables deny; stale metadata invalidates; remote validateOnly before send | US03–05 | P0 | 13 | S04–06; engine implemented now |
| US22 / 0.2 | Technician routes by classification/environment; build catalogs, scoped team/path rules and optional customer/project maps | Nearest unique route; explicit warned triage; inactive/foreign/ambiguous targets block; required customer blocks; no forced internal-IT client | US03, US05 | P0 | 13 | S05–07; resolver implemented now |
| US23 / 0.2 | Admin simulates a real authorized ticket and checks live configuration before sends | Exact fields/provenance/block reasons; native actor/ticket/privacy checks; reviewed snapshots; zero Work Items created by validation | US21, US22, US05 | P0 | 8 | S06–07; synthetic CLI implemented now |
| US24 / 0.2–0.3 | Several authorized tickets reference an existing story | Same entity/project only; one scoped active root; explicit field owner; no private cross-ticket comments; unlink local only | US08, US10 | P1 | 8 | S08–11; native association increment qualified; sync/owner reassignment pending |
| US25 / 0.2–0.4 | Operator uses granular rights and verified GLPI 12 API, including catalog import/export | Shared policy/use case; ticket+action rights; simplified UI hidden; import dry-run/diff/scoped transaction; no secrets/grants exported; replay/rate limits | US03, US07, US08 | P0 | 13 | S06–14; design adopted |
| US26 / 0.3–0.4 | Technician receives private completion notices with first-class polling | Configurable 5–60 minutes/default 15; terminal-state metadata; deduplicated notices; no auto-close; no public ingress required | US10–12 | P1 | 8 | S11–14; design adopted |

The 46 new local checks cover rules/privacy/routing foundations only. They do not accept
native UI/API/persistence/live-Azure portions of these stories.

## Future backlog (outside 1.0)

| ID | Story | Priority | Preliminary SP |
|---|---|---|---|
| FUT01 | Additional DevOps providers behind the same contracts | P2 | 21+ per provider |
| FUT02 | Azure DevOps Server compatibility | P2 | 21 |
| FUT03 | Opt-in artifact ingestion after data classification | P2 | 13 |
| FUT04 | Advanced forecasting and cross-provider analytics | P2 | 13 |

Automatic rollback is not committed. Any future deployment automation requires an
independent authorization/control design.
