# DevOps Bridge

<img src="logo.png" alt="DevOps Bridge logo" width="96" height="96">

Generic, modular integration of GLPI 12 with Azure DevOps Services, by ASOTECH.
Technical directory: `devopsbridge`. Namespace: `GlpiPlugin\Devopsbridge`.
License: GPL-3.0-or-later. Version: **1.0.1**.

Release qualification and publication status are recorded in `RELEASE_ACCEPTANCE_1_0_1_FINAL.md` in the repository.
Local QA archives are not approved distribution. Marketplace approval is not implied.
The proposed name remains provisional pending catalog confirmation.

The ticket tab explains exact-entity connection selection and displays local transfer
preparation checks. Parent-entity connections are not inherited. Readiness does not approve
or send data; review and explicit approval remain required.

The owner's revised [1.0 scope](docs/V1_SCOPE.md) retains current Boards/connection/manual
observation and delivery-read features, adds the [local dashboard](docs/DASHBOARD.md) and
finishes technical Marketplace preparation. Zabbix, automated/bidirectional synchronization,
Service Hooks, deployment approval gates and the other unfinished roadmap modules are deferred.
No deferred feature is required or advertised as available in the first stable release.

This iteration provides native lifecycle hooks, an administrative configuration tab,
provider contracts, a CLI connectivity POC, a validated JSON Patch preview builder,
entity-scoped connection creation/editing, encrypted credentials, Entra service-principal
authentication, explicit PAT fallback and a read-only connection test. Quality checks include
offline PHP assertion suites, packaging tests, PHPStan, PSR-12 and a gated PHP CI matrix.
Administrative discovery imports actual work-item types, fields, constraints and states;
native profiles now expose separate action rights. Ticket data transfer defaults to denied.
The ticket tab now provides a manually authored, editable preview, explicit transfer
approval, durable encrypted intent and sequential parent/child creation with verified
`System.LinkTypes.Hierarchy-Reverse` relations. Uncertain results require read-only
reconciliation; completed parents are never recreated after child failures. Native VM
tests have exercised real sandbox creation through both the processor and the web form.
The task-template increment adds literal definitions, entity/project/category/request matching,
an administrative editor, encrypted versioned storage and explicit draft application;
its native/final-artifact catalog, role/entity/CSRF, language/theme/mobile and real
child-creation checks passed in the disposable lab. The recovery increment adds an
explicit audited retry of definitely rejected items, preserving approved fields and IDs;
its native, final-artifact and real-child recovery checks passed. Successful ticket mutations
redirect to GET so a browser refresh does not process another child. GLPI's native startup
listener rejects truncated form submissions before plugin controllers; a dedicated native
regression checks template preservation and a subsequent complete edit. Existing-item
associations add explicit preview, separate LINK/UNLINK rights, same-entity canonical
sharing, preserved field ownership and confirmed local unlink. Creation reservations
serialize create/link contenders; migration holds unverifiable historical origins.
Its native matrix, exact VM artifact, minimum-role browser flow, read-only Azure hierarchy
and theme/alignment checks passed. The qualified Task-batch increment adds separately
approved child-only batches to an existing parent, preserving original IDs and approval
ownership; see [batch behavior](docs/WORK_ITEM_BATCHES.md).
Explicit authorization renewal preserves original approvals after credential/metadata
changes; its exact-artifact native, browser and sandbox hierarchy checks passed. See
[authorization renewal](docs/WORK_AUTHORIZATION.md).
A schema 0.1.8 candidate adds opt-in manual observation with separate SYNC rights,
encrypted versioned snapshots and actual Azure child progress. Native storage, exact VM
installation, HTTP roles/entities, independent sandbox reads and Spanish/French native
theme/mobile alignment and measured caption contrast passed for the runtime documented in
[observation qualification](https://github.com/kenllyacosta/glpi-devopsbridge/blob/main/OBSERVATIONS_QA.md).
That historical report preserves its original archive provenance and review limits;
current release status is recorded in the version-specific acceptance report above.
Synchronization and later roadmap modules remain pending; see
[association controls](docs/WORK_ITEM_LINKS.md).

GLPI remains authoritative for service management and change approval. Azure DevOps
remains authoritative for engineering execution. No ticket is closed automatically.

## Development

This candidate declares only the qualified GLPI 12.0.3 patch, with PHP 8.3–8.5,
curl and mbstring. GLPI 12 requires a 64-bit PHP installation,
its own mandatory extensions and MySQL 8.0+ or MariaDB 10.11+.
Native evidence now includes the traditional VM and four official-image Docker scenarios
covering MySQL 8.4 / MariaDB 10.11 and both plugin locations. This does not certify every
GLPI/PHP/database patch or imply approval of deferred features.

```sh
composer install
composer qa
npm ci
npm run test:package
php tools/connection-poc.php
```

The connection POC reads `DEVOPSBRIDGE_ORG`, `DEVOPSBRIDGE_PROJECT`,
`DEVOPSBRIDGE_AUTH` (`entra` by default, or `pat`) and `DEVOPSBRIDGE_TOKEN`.
Use an authorized disposable project and a short-lived token supplied through the
process environment. It only retrieves project metadata; it never creates items.
Do not put tokens in command arguments, committed files or shell history.

See [installation](docs/INSTALLATION.md), [architecture](docs/ARCHITECTURE.md),
[research](docs/RESEARCH.md), [backlog](docs/BACKLOG.md),
[traceability](docs/TRACEABILITY.md), [Marketplace matrix](docs/MARKETPLACE.md),
and [native VM qualification](docs/VM_QA_REPORT.md).
See [work-item creation and current limitations](docs/WORK_ITEMS.md) for this increment.

The [quality gates](docs/QUALITY_GATES.md) adapt the inspected ScheduledSend practices
from the first iteration. The native configuration uses aligned GLPI controls and an
original SVG mark; see [UI acceptance](docs/UI_DESIGN.md). Initial iteration evidence is
historical and retained in [the original report](docs/ITERATION_01_REPORT.md).

The [NexTool comparison](docs/COMPARISON_NEXTTOOL.md) adds safe field-rule and classification-
routing foundations with 46 local checks. Run `php tools/simulate-preview.php` from the
checkout for a synthetic, network-free preview. Native field-rule/routing editors,
polling/API and catalog CRUD remain open; see [preflight scope](docs/PREFLIGHT.md).

Español: [instalación](docs/es/INSTALLATION.md) · [uso](docs/es/USER_GUIDE.md).

## Roadmap

The following is the historical product roadmap. The revised 1.0 commitment is defined in
[V1_SCOPE.md](docs/V1_SCOPE.md); later modules, including Zabbix, are future enhancements.

| Version | Scope |
|---|---|
| 0.1.0 | Architecture, lifecycle, connections |
| 0.2.0 | User Story and real child Tasks |
| 0.3.0 | Templates and controlled bidirectional sync |
| 0.4.0 | Service Hooks and native automatic actions |
| 0.5.0 | Repos, Pipelines and evidence |
| 0.6.0 | Change approval and deployment gates |
| 0.7.0 | Optional Zabbix maintenance |
| 0.8.0 | Entity-scoped dashboard |
| 0.9.0 | Security qualification and Marketplace preparation |
| 1.0.0 | Stable only after all mandatory gates pass |

Future providers and Azure DevOps Server are outside the 1.0 commitment.
Release progression: dev → alpha → beta → rc → stable. Publication needs explicit authorization.
