# Architecture and decisions

Status: accepted design for implementation; only components listed in README exist.

```mermaid
flowchart LR
    UI[Native GLPI tabs and Twig] --> APP[Application use cases]
    APP --> POLICY[RBAC, entity and privacy policy]
    APP --> DB[Native persistence and outbox]
    DB --> WORKER[GLPI automatic action]
    WORKER --> PROVIDER[Provider contracts]
    PROVIDER --> AZURE[Azure connector and HTTP client]
    AZURE --> AUTH[Authentication adapter]
    HOOK[Authenticated webhook ingress] --> INBOX[Durable event inbox]
    INBOX --> WORKER
    WORKER --> AUDIT[Redacted audit history]
```

## ADR-001 — GLPI-native modular monolith

Use native GLPI models, rights, tabs, Twig, migration tools and automatic actions.
No core changes, external framework, broker or proprietary developer backend.
Domain/provider services must be testable without GLPI. Contracts cover provider,
work items, pipelines, authentication and webhooks. Preview and live write contracts
will be separated when persistence lands; the initial work-item contract only builds previews.

## ADR-002 — Authority and privacy

GLPI owns ticket lifecycle and change validation. Azure owns development execution.
Authority is explicit per field: GLPI-only, Azure-only or manual conflict resolution.
Persist both source revisions and last applied values. Detect changes on both sides;
never overwrite a concurrent legitimate edit. Never map completion to automatic GLPI close.
Imported comments default private. Entity transfer policies default deny.

## ADR-003 — Durable intent before any create

Local transaction creates operation + immutable approved payload + task children.
Unique key `(connection, entity, source type, source ID, intent UUID, child UUID)` prevents
duplicate local intents. Lock using database atomic lease acquisition with an owner/fencing
counter, bounded expiry and heartbeat. Do not hold a DB transaction during network I/O.

Operation states: `draft → approved → ready → sending → succeeded`.
Transport uncertainty after sending becomes `uncertain`, never automatically `ready`.
Known validation failure becomes `blocked`; transient safely retryable reads use bounded
backoff, jitter and Retry-After. Persist parent ID before starting any Task.
Task states progress independently. Verified successful children are never resent.

Azure does not offer a generic create idempotency key. Configure a discoverable correlation
field (or a tested policy-approved marker), query it and confirm scope before retrying an
uncertain write. Missing/ambiguous correlation means manual reconciliation. Atomic uniqueness
is local; cross-system exactly-once is not claimed. Zero, one and multiple remote matches
must be explicit test cases. After Task create, GET with expanded relations must confirm
the parent and project. A failed verification is uncertain, not permission to recreate.

## ADR-004 — Metadata-driven preview

Cache schema per connection/project/type with expiry and revision marker. Discover process,
types, fields, required fields, states, paths and permitted identities. Default to User Story
only when supported. Scrum PBI, CMMI Requirement, Basic Issue or custom equivalents require
explicit administrator selection. Task types also require discovery. Validate required and
conditional rules remotely with validateOnly before approval. Schema changes invalidate preview.
Never invent role, benefit, acceptance criteria, story points or an identity.

## ADR-005 — Authentication and network boundary

Prefer Entra service principal/managed identity. PAT is an explicit limited lab/legacy option.
The current POC consumes an externally issued access token; it does not implement a token
acquisition/refresh flow. Production secrets use native GLPIKey and native rotation hooks,
with a separately tested adapter. Restrict Azure requests to fixed HTTPS service origins,
no redirects, validated certificates, bounded payloads/timeouts and sanitized errors.
Additional identity hosts require separately validated adapters, not arbitrary configurable URLs.

## ADR-006 — Tenant scope

Connections can grant an explicit set of GLPI entities. No implicit recursive grant.
An operation requires both the actor's current rights for the source entity and an active
connection grant for that exact entity/project. Worker authorization is re-evaluated at execution;
revoked access cancels/blocks pending work. Every search, count, export and dashboard query
must include the same scope predicate. Remote IDs alone never confer access.

## ADR-007 — Classification routing and safe field rules

Adopt the useful operational patterns identified in COMPARISON_NEXTTOOL.md. Routing is
an explicit entity/connection/project decision over server-verified classification ancestry.
Nearest unique rules take precedence. Unknown classification blocks unless an authorized
triage destination is explicitly configured, in which case the preview must show a warning.
Never silently bypass an inactive or unauthorized selected route. Customer mapping is
required only when the entity's policy says so; internal organizations need not invent clients.

FieldRuleEngine implements local fixed/template mapping and block/omit/empty/default policies.
Use normalized project metadata, reviewed local snapshot identity and approved variable grants.
Native preview must preserve actor/ticket checks, escaping/sanitization and explicit transfer
approval. Local success never substitutes for Azure validateOnly, durable intent or reconciliation.
Mapping/Routing are implemented domain foundations; native catalogs and ticket wiring remain open.

## ADR-008 — Shared remote items without cross-ticket disclosure

Allow multiple tickets to reference one existing story in the same authorized entity/project.
Enforce one active root per ticket/connection/project. Keep a canonical remote-item record and
scoped ticket links; no global single-card assumption across connections. Cross-entity sharing
is disabled in the 1.0 design, including when both entities happen to grant the same connection.

A shared item has an explicit owning source for any GLPI-authoritative field. Reference links
do not overwrite its title/description/state from competing tickets. Unlinking the owner must
not silently appoint another owner; use Azure authority/manual review until an authorized
administrator makes that decision. Do not copy private comments between linked tickets.
Each ticket URL/back-reference and completion notice needs its own transfer/privacy policy.
Unlinking removes a local relation only; it never deletes the remote item or closes a ticket.

## ADR-009 — Polling, action permissions and portable configuration

Polling is a first-class no-public-ingress setup, with a proposed configurable 5–60 minute
interval (default 15), bounded work/backoff and per-project cursors. Hooks remain an optional
lower-latency input with polling reconciliation. These scheduling features are not implemented yet.

Separate view, create, link, unlink, sync, simulate, configure, catalog administration,
configuration import/export, audit and recovery rights as their use cases ship. Both UI and
verified GLPI 12 API controllers must call the same application policy/use case; no simplified-
interface visibility check can replace authorization. Never copy undocumented GLPI 11 API routes.

Import/export only versioned, allowlisted catalogs/mappings, never credentials or authorization
grants supplied by an imported file. Provide dry-run/diffs, scope/reference/cycle checks and a
native transaction before saving. Completion followups are configurable/private; terminal
states come from project metadata and never trigger automatic ticket closure.

## Planned persistence

All names start `glpi_plugin_devopsbridge_`; use GLPI key sign/charset/collation defaults.

| Table | Core data and constraints |
|---|---|
| connections | provider, name, organization, project ID, team ID, active, encrypted auth reference, credential version |
| connectionentities | connection/entity unique grant, transfer policy |
| profiles | native profile reference and plugin permission configuration |
| mappings | connection/project/type, field/state/priority authority and schema revision |
| tasktemplates + templateitems | entity/category/request/project selectors, versioned ordered child definitions |
| workitemlinks | entity, source type/ID, connection/project, remote ID/revision, parent link, last sync; unique scoped relation |
| workitems | canonical connection/project/remote ID, owning entity/source, source revision; shared local references use workitemlinks |
| classifications + classificationroutes | entity-scoped tree and explicit connection/project/team/path destination, optional triage policy |
| customers + customerprojects | optional organization-specific customer reference and approved projects per entity |
| fieldrules + metadatasnapshots | per-type source/empty policy, variable grant references, reviewed local metadata snapshot identity |
| operations + operationitems | approved payload, intent/correlation, lease/fence, attempt state, parent ID, next attempt |
| events | connection, remote event ID unique, source revision, receipt time, bounded redacted payload |
| synchistories | operation/event reference, direction, outcome, redacted diff, expiry |
| deployments | change, approved environment, pipeline/run/version, window, evidence links, revoked state |

The table above lists logical design names. Qualified increment schema 0.1.7 contains
`connectionrecords`, `workoperations`, `worknodes`, `tasktemplaterecords`, `remoteroots`
and `ticketguards`; other tables remain planned. Root identity excludes entity from its
unique key so a remote card cannot acquire a second entity owner. Ticket/connection guards
serialize approved creation, linking and unlinking with native transaction/CAS rules.
Only the original source ticket owns field authority; adding a local reference never
changes that owner. A detached owner holds future outbound synchronization pending explicit
reassignment. The additive backfill makes no provider call and holds unverifiable origins.
Versioned installation is additive/repeatable and preserves data on disable. Uninstall
removes these plugin-owned tables/configuration/rights, never remote items. Back up first.
Mapping/routing services still persist no data. See WORK_ITEMS.md for the implemented
interactive processor, encrypted intent, fencing, scope revalidation and recovery limits.

Schema 0.1.6 preserves original creation uniqueness while adding independently approved
child-only batches and immutable completed parent references. Schema 0.1.7 preserves the
original connection fingerprint/intent and adds a separately versioned effective approval.
Fresh claims/sends require that effective fingerprint; original identity and lease/fence
still permit outcome bookkeeping after revocation. Explicit renewal uses native ticket/
actor/entity rights, canonical GET-only parent verification and atomic guard/revision/audit
checks without rewriting node payloads or rearming uncertain results. See WORK_AUTHORIZATION.md.

## Stable scope and future work

All roadmap phases through dashboard and optional Zabbix are planned for 1.0 qualification.
Future: other providers, Azure DevOps Server, automatic rollback, artifact ingestion and
advanced analytics. No future feature may weaken GLPI authority or transfer privacy defaults.

## Ticket UX patch

The interactive ticket flow uses bounded same-origin POST requests to the existing durable
processor. Each request rechecks native actor/ticket/entity/connection access. Session-bound
batch enrollment starts only after explicit immutable approval or an explicit continue action;
GET cannot enqueue or start a remote write. Closing the page pauses requests while durable
intent remains. No synthetic system session or delegated administrator is introduced.

Editable draft storage is separate from approved work. Native DB builders enforce exact actor,
ticket, entity, connection and mode scope. GLPIKey encrypts payloads and SECURED_FIELDS registers
them for native key rotation. Generation/version compare-and-swap plus actor advisory locking
prevents stale tabs and discard/recreate races. Retention is seven days, purged by the existing
native metadata action. Static CREATE TABLE DDL in DraftSchema is schema-only, following the
native example; all draft business CRUD uses native query builders. No new runtime dependency.
