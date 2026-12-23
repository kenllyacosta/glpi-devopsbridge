> Historical scope: the owner's later decision explicitly defers Zabbix and other unfinished epics. See docs/V1_SCOPE.md and DASHBOARD_MARKETPLACE_QA.md for current scope and evidence. This earlier report is retained without rewriting its historical acceptance results.

# Stable 1.0 acceptance reconciliation — 2026-12-21

Decision: **HOLD**. This is a reconciliation of committed requirements, not a reduced
definition of 1.0. The owner requested completion of the existing roadmap. No requirement
has been removed, marked optional beyond the original specification or accepted from a
mock alone. Development version remains `0.1.0-dev`; no stable tag or release was created.

The successful assignment/pipeline experiment is recorded in APPROVED_DELIVERY_QA.md.
The subsequent native associated-run increment is recorded in LINKED_PIPELINE_QA.md.
Earlier evidence remains historical; runtime changes require affected qualification again.

| Committed acceptance area | Implemented behavior | Work required before stable |
|---|---|---|
| Installation and distribution | Native lifecycle, versioned schema, allowlisted deterministic archives, checksum and CycloneDX | Final release bytes on declared complete compatibility matrix; upgrade/backup/restore rehearsal and release metadata |
| Connections | Scoped native administration, Entra/PAT, encrypted secrets, discovery, connection diagnostics | Complete process/custom-field/access matrix, live transport fault tests and full lifecycle recovery evidence |
| Ticket → Story → Tasks | Native rich editable preview, explicit approval, templates, real parent/child API verification, approved assignee and 18 authored fields | Remaining process, recovery and permission matrix; confirm every stable acceptance case against final runtime |
| Duplicate/partial/uncertain operations | Durable encrypted intents, locks, fencing, reconciliation and child-only retries | Complete crash/rotation/reapproval and historical mutation authorization qualification |
| Rules/routing/import/export | Pure field rules and routing foundations; native connection/project catalog discovery | Native rule and routing administration, server-derived ancestry/grants, real-ticket simulation, secure supported GLPI 12 API and import/export dry run |
| Bidirectional synchronization | Conservative pure field planner and manual encrypted hierarchy observations | Native mapping UI/storage, actual authorized field mutations, identity maps, private selected comments, completion notices, loop/conflict controls |
| Service Hooks and scheduled work | Design and existing operation primitives | Authenticated inbox/receiver, schema/scope/rate/replay/order controls, native automatic actions, retry/backoff and retention |
| Repos and delivery | Read-only PR/run adapters, native linked PR view and guarded associated-run view | Positive real linked PR/run fixtures, branches/commits/tests/releases/deployments, version/environment evidence and retention |
| Changes and deployment gate | Documented contract requirements | Native Change integration and authoritative validation/window/revocation checks; authenticated run-bound fail-closed endpoint and tested YAML/Classic/PowerShell/Bash consumers |
| Optional Zabbix | Design only; no mandatory dependency | Scoped maintenance preserving data collection, approval binding, health/expiry/cleanup evidence; absence must remain harmless |
| Dashboard | Requirements/backlog | All requested KPIs, provenance/timestamps, entity/project/period filters and negative isolation tests |
| UX and languages | Native Twig/components, original icon, ES/FR catalogs and focused light/dark/responsive QA | Complete user-flow accessibility and multilingual qualification for every remaining feature |
| Stable security review | Focused native authorization/privacy checks, static/style/secret/dependency controls | Whole-product threat/OWASP review, retention/restore and transport faults, full negative endpoint matrix; resolve all high/critical findings |
| Catalog and support | Draft metadata, license, documentation, logo and synthetic screenshots | Confirm key/name, finalize support/security/public URLs, validate current accepted catalog parser and version/download metadata; obtain ecosystem review separately |

## Execution order and evidence boundaries

1. Finish historical native mutation/authorization guards, then implement and qualify
   bidirectional field synchronization and private selected comments.
2. Add bounded native scheduled polling and secure Service Hook processing, including
   operational retention and recovery.
3. Complete linked development/delivery evidence and native Change/run-bound approval gates.
4. Complete optional Zabbix and scoped dashboard; finish native rules/API/import/export.
5. Run the complete security, process, language, database/runtime and deployment-mode matrix,
   then perform backup/restore and beta/RC qualification on the exact distributed candidate.
6. Finalize validated distribution/catalog metadata and issue GO only from complete evidence.

GitHub Actions remain unused at the owner's request. Local/VM/Docker qualification is
recorded explicitly rather than claiming a hosted workflow passed. No production systems,
Azure main branch, GitHub repository visibility or stable release assets were modified.

An agentless QA run succeeding is not proof of deployment approval, test-result ingestion,
production health or full Pipelines integration. A successful read-only hierarchy refresh
is not bidirectional synchronization. The open requirements above are implementation work,
not publication formalities; changing the version string cannot close them.
