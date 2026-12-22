# Requirements → implementation → tests → evidence

Source requirement IDs refer to sections 1–22 of the project specification.
The owner revised the stable scope on 2026-12-21: [V1_SCOPE.md](V1_SCOPE.md) supersedes
the original functional commitment below. Deferred epics remain future product requirements,
not missing 1.0 features. Security/QA/distribution requirements remain mandatory.
`DESIGN` means documented, not implemented; `PARTIAL` never means accepted.

| Requirement | Stories | Implementation / design | Required verification | Current evidence/status |
|---|---|---|---|---|
| R01 identity/license/i18n | US01, US18 | setup.php, composer.json, LICENSE, locales | catalog confirmation; language rendering | PARTIAL; name provisional |
| R02 mandatory analysis | US01 | RESEARCH.md, pinned ignored sources | source API review, competition/catalog confirmation | PARTIAL; findings recorded |
| R03 source-of-truth boundaries | US10, US14 | ARCHITECTURE ADR-002 | no auto-close; authority conflicts | DESIGN |
| R04 modular contracts | US01, US04 | src/Contract, src/Provider/Azure | unit contract tests | PARTIAL |
| R05 multiple connections/discovery | US03–05 | ConnectionRecord, MetadataClient; CONFIGURATION.md | live auth, all metadata/process types, scoped CRUD | Scoped CRUD and one real PAT/project discovery PASS; full catalogs/process/auth matrix pending |
| R06 ticket → parent/Tasks | US06–08 | TicketTab, TicketWorkPolicy, WorkItemDraft, WorkItemProcessor; WORK_ITEMS.md | preview edit, remote hierarchy, partial retry/concurrency | Initial native UI + real sandbox creation PASS; complete story scope still PARTIAL |
| R06.4 hierarchy | US07 | Azure WorkItemGateway and read-back verification | expanded relations GET and Boards UI | REST hierarchy PASS; separate Boards visual check pending |
| R06.3 reusable Task templates | US09 | TaskTemplate, NativeTemplateCatalog, native catalog/Ticket UI; TASK_TEMPLATES.md | encrypted versions/audit, scope, editor, draft preservation, real children | Exact cc75efc artifact native catalog 21 checks, lifecycle, E2E roles/entities/CSRF/mobile/languages/themes and actual children PASS; complete product remains HOLD |
| R06.5 process compatibility | US05, US06 | ADR-004 | Agile/Scrum/CMMI/Basic/custom | DESIGN |
| R06.6 idempotency | US07, US08 | NativeWorkStore, WorkItemProcessor; WORK_ITEMS.md | timeout after commit, crashes, lease expiry, parallel clicks | Unit faults, native contenders/fencing and repeated live invocation PASS; full recovery/reapproval still pending |
| R06.1 existing/shared links | US08, US24 | TicketLinkPolicy, NativeLinkStore, ticket guards; WORK_ITEM_LINKS.md | native RBAC/CSRF/entity isolation, create/link races, stale versions, unlink holds, migration | Schema 0.1.5: 89 native checks per CI environment, exact VM package, LINK-only browser flow, 25 independent native/live reads and native themes/alignment PASS; subsequent Task batches qualified separately; synchronization remains planned |
| R07 synchronization | US10 | HierarchyObserver, TicketSyncPolicy, NativeObservationStore; OBSERVATIONS.md | conflicts, private comments, loop prevention; manual observation roles/revisions | PARTIAL: schema 0.1.8 manual inbound runtime passed 138 offline + 44 native checks, exact VM install, SYNC-only HTTP/entity/native-origin controls, 40 independent native/Azure reads and translated theme/mobile layout with measured caption contrast. Exact archive provenance/review limits: OBSERVATIONS_QA.md. Field synchronization/comments/polling remain open |
| R06 subsequent Tasks | US07–09 | WorkBatchSchema, NativeWorkStore, child-only editor; WORK_ITEM_BATCHES.md | original parent preservation, partial failures, approval races, real child hierarchy | Schema 0.1.6: 117 native checks per environment, exact VM install/clone, live Tasks 2345/2346 under existing 2338, independent 35+27 reads and layout/access checks PASS; APPEND_TASKS_QA.md |
| R13 authorization renewal | US08, US18 | WorkAuthorizationSchema, NativeWorkAuthorization; WORK_AUTHORIZATION.md | immutable original evidence, stale/concurrent review, leases, audit rollback, native rights and live UI | Schema 0.1.7: 35 offline and 150 native checks per environment, exact VM/clone, browser renewal and 24 independent native/live reads PASS; full rotation/recovery remains pending |
| R08 webhooks/automatic actions | US11, US12 | WEBHOOKS.md | forged/duplicate/replay/order/rate and offline polling | DESIGN |
| R09 Repos/Pipelines | US13 | PipelineReader, RepositoryReader, ArtifactRelations, LinkedPullRequests, TicketDeliveries; DELIVERY_READERS.md | native links, artifact privacy, real service and native authorization/UI | PARTIAL: bounded GET-only run/PR adapters, PR artifact parser and native manual PR view; 182 synthetic checks. Native/current-head browser and populated real delivery qualification tracked separately; no automatic polling |
| R10 change approvals | US14, US15 | PIPELINES.md | fail-closed gate, revocation/window/run binding | DESIGN; no executable gate supplied |
| R11 optional Zabbix | US16 | ZABBIX.md | narrow maintenance + collection + expiry | DESIGN |
| R12 dashboard | US17 | BACKLOG.md, authority schema | KPI calculation, scoped count negatives | DESIGN |
| R13 security/privacy | US03, US04, US18 | guarded config, token adapter, fixed origin POC, security policies | authorization/IDOR/CSRF/XSS/SSRF/retention/rotation | Native config deny/CSRF/invalid-input and baseline scans PASS; full feature matrix pending |
| R14 native UX | US06, US18 | ConfigTab.php, native fields/Twig, icon, screenshots | native render, dark/light/a11y/mobile | Native config themes/languages/alignment/keyboard PASS; full accessibility review pending |
| R15 lifecycle/storage | US02 | native lifecycle/schema, encrypted connections/outbox/templates | install/upgrade/disable/uninstall, backup restore, both engines/layouts | Traditional VM and four Docker cells PASS for GLPI 12.0.3; exact database snapshot restore PASS; future migrations/application recovery pending |
| R16 catalog/package | US19 | devopsbridge.xml draft, MARKETPLACE.md | official parser/review, URLs, package/checksum | HOLD |
| R17 QA | US18 | logic/adapter/prerequisite/package/native probes, Playwright, TESTING.md | full unit/integration/E2E/security matrix | Implemented scaffold VM checks PASS; provider/full product matrix pending |
| R18 CI/CD | US18, US19 | .github/workflows/ci.yml | GitHub CI execution; artifacts/SBOM | Run 50660070595 PASS: PHP 8.3–8.5, native lifecycle, four Docker cells, audit/secrets, gettext, deterministic package/SBOM; full-product gates remain open |
| R19 documentation | All | root policies + docs/ + docs/es/ | installation rehearsal; editorial review | Initial docs present; future features explicitly planned |
| R20 planning | US01 | BACKLOG.md, this matrix | scope/dependency review | Initial planning complete |
| R21 stable acceptance | US20 | RELEASE_CHECKLIST.md, VM_QA_REPORT.md | all mandatory gates PASS, GO decision | HOLD |
| R22 first iteration | US01–08 | scaffold + research + native VM + durable ticket flow | live lifecycle/connectivity/create | Native initial lifecycle/connectivity/create PASS; complete product remains HOLD |

Evidence must identify source revision, tool version, environment, command, timestamp,
redacted result and artifact location. No simulated tests may be labeled integration PASS.

NexTool-derived deltas US21–26 are traced in BACKLOG.md and COMPARISON_NEXTTOOL.md.
FieldRuleEngine/RoutingResolver and the synthetic CLI have 46 local policy checks;
native rules/routing wiring, full live validation, polling/API and catalog CRUD remain open.
The existing/shared-link increment is qualified separately; full US24 field synchronization
and explicit owner reassignment remain open.

Field synchronization prerequisites: `FieldReconciler` and associated typed maps/baselines
have 88 local checks. `tests/native-ticket-locking.php` has 18 storage-only VM checks and
is wired into native/four-cell Docker CI. See `FIELD_SYNCHRONIZATION_QA.md`. These checks
do not qualify native field mutation or close R07/US10; per-ticket revision, policy UI,
encrypted intent/baselines, revision-tested remote writes and live reconciliation remain open.

Native coordination candidate: `NativeTicketMutex`, `tests/ticket-mutex.php` and
`tests/native-ticket-mutex.php` add explicit advisory ownership and failure handling.
29 isolated checks pass; native/four-cell Docker qualification and exact VM artifact are
pending. `NATIVE_FIELD_GUARDS_DESIGN.md` records verified APIs and boundaries. No ticket
hook, edit revision counter, authorization grant or business mutation is introduced.
