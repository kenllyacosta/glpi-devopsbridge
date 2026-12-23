# Stable-scope requirements, implementation and verification

The owner-approved scope is docs/V1_SCOPE.md. Deferred features are future requirements,
not missing advertised 1.0 capabilities. This table defines acceptance coverage; it does not
mark a test PASS merely because an implementation exists. The exact candidate, hashes,
commands, environments, results and GO/HOLD decision belong in RELEASE_ACCEPTANCE_1_0_0.md
in the source repository. Prior increment reports remain historical evidence in Git.

| Requirement | Included implementation | Acceptance tests / evidence |
|---|---|---|
| R01/R02 identity, license, research | setup.php, GPL-3.0-or-later LICENSE, native namespace, pinned GLPI research, EN/ES/FR | prerequisites.php, native language/browser checks, official parser; catalog name confirmation external |
| R03/R04 system boundaries and modules | Contract interfaces, Azure provider, typed work/sync/link domains | run.php, work-items.php, work-processor.php; native ticket remains open |
| R05 scoped connections | ConnectionRecord, metadata/project catalogs, Entra/PAT, encrypted secrets | connections.php, metadata.php, project-catalog.php, native config/CSRF/entity browser checks, prior real auth proof |
| R06 ticket -> parent -> Tasks | TicketWorkPolicy, WorkItemForm/Html/Draft, Azure WorkItemGateway | work-draft.php, native-rich-text.php, hierarchy readback, approved Description/assignee/18-field QA |
| R06.3 templates and subsequent Tasks | NativeTemplateCatalog, WorkBatchSchema, child-only approved batches | task-templates.php, native-work-store.php, template/browser/recovery/live child evidence |
| R06.4 real hierarchy | System.LinkTypes.Hierarchy-Reverse, explicit parent and readback | work-items.php, hierarchy-observer.php; retained Azure QA IDs in acceptance report |
| R06.5 process differences | Discovered types/fields/states, explicit alternate parent mapping, no silent substitution | metadata/preflight/draft fixtures; live evidence is the authorized Agile project, not all custom processes |
| R06.6 idempotency and recovery | NativeWorkStore, lease/fence/intent, node-only retry/reconciliation | work-processor.php, rejected-retry.php, native-work-store.php, native-ticket-mutex.php, native-recovery-keys.php |
| R06 existing/shared links | NativeLinkStore, guard/root identity, distinct LINK/UNLINK rights | links.php, native-work-store.php, existing-link/browser/entity negatives |
| R07 included observation subset | Opt-in manual retained hierarchy, separate SYNC, no closure/comment import | observations.php, observation-reader.php, hierarchy-observer.php, native-observations.php, native browser rights |
| R09 included delivery subset | Bounded associated PR/run GET reads and typed minimized summaries | delivery-readers.php, linked-delivery.php, linked-pipeline.php, native-linked-delivery/render.php; positive synthetic vs real evidence distinguished |
| R12 dashboard | DashboardView, ActorAccess, typed Metrics, native Twig | dashboard.php, e2e/dashboard.spec.mjs, container/dashboard.spec.mjs, native READMY >200-hidden-row regression |
| R13 security/privacy | Native auth/CSRF/RBAC, current scope, native secret integration, fixed TLS origins, no telemetry | structured source security review, secure-transport-loopback.php, native authorization/rotation/HTML tests, audits/scans |
| R14 native UX | Native controls/editor/Twig/icon, dark/light and responsive layout | native browser languages/themes/viewports, keyboard/label association checks |
| R15 persistence/lifecycle | Schema 0.1.8, install/disable/upgrade/local-only uninstall | native-vm-lifecycle.php, native-interrupted-upgrade.php, native-key-rotation.php, native-recovery-keys.php; VM + four Docker cells |
| R16 distribution | setup/hook, current catalog proposal, deterministic one-root archive, checksum/SBOM | catalog-structure.php, package.test.mjs, verify-installed.py, official offline SBOM schemas; external listing approval separate |
| R17/R18 QA/build | Composer suites, static analysis/style, repeatable local QA orchestrators | PHP 8.3-8.5 offline; pinned native analysis; exact candidate matrix. GitHub Actions not run per owner instruction |
| R19/R20 docs/planning | English product docs, Spanish install/use, V1_SCOPE and backlog | guide rehearsal, requirement table, versioned evidence and release checklist |
| R21 stable decision | Frozen candidate with immutable evidence | RELEASE_ACCEPTANCE_1_0_0.md; no unavailable test silently becomes PASS |

Deferred: full R07 bidirectional fields/comments, R08 hooks/polling, full R09 delivery ingestion,
R10 deployment gates, R11 Zabbix and native routing/import-export/API administration. Their
existing foundations/design documents do not imply runtime availability.

Release limitations must distinguish offline fixtures from native integration, synthetic
provider responses from actual Azure reads/writes, and technical readiness from Marketplace
approval. A successful source audit is finite coverage, not a guarantee of zero defects.
