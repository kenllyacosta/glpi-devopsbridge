# Changelog

## 1.0.2

- Accept hyphens in Azure Boards field references during metadata import and field handling.
- Document fresh installation and upgrades in English and Spanish, including PHP-FPM environment overrides for the GLPI console.

## 1.0.1 — 2026-12-23

- Explain empty ticket connection lists with the ticket entity and the absence of parent-entity inheritance.
- Show local transfer preparation checks and corrective actions for permissions, activation, consent, metadata and types.
- Clarify draft, preview, approval and creation steps; update English/Spanish guides and troubleshooting.
- Translate the new guidance into Spanish and French and remove the obsolete development banner.
- Preserve explicit approval, exact-entity isolation, encrypted credentials and uncertain-outcome recovery.
- Preserve GLPI's full-structure entity selection during fresh permission checks without inheriting connection ownership.

## 1.0.0 — 2026-12-22

- Version the ticket workflow script by its content to invalidate outdated browser caches.

- Release Preview controls after cancelled submission and bound private draft saves to a 20-second deadline.

- Add Prepare/Review/Create guidance, destination summaries, inline validation and direct result links.
- Process approved batches asynchronously after one confirmation, with progress, pause and safe resume.
- Save private encrypted drafts with seven-day retention and stale-tab protection.
- Offer imported Area/Iteration suggestions with free entry and default supported states to New.

- Initialize new parent drafts from the ticket title and safe rich description, preserving technician edits.

- Distinguish disabled ticket-transfer consent from stale metadata and missing permissions.
- Maintain active-connection metadata through a bounded native automatic action.
- Refresh stale metadata on administrative save without changing transfer consent.

### Included stable scope

- Freeze the owner-approved Boards/connections/templates/manual-observation/delivery-read/dashboard scope.
- Complete source security review and isolated production-transport TLS/redirect/size/deadline fault checks.
- Add native interrupted additive-upgrade and missing/mismatched-key/quarantine recovery regression tests.
- Establish the approved public security contact and reconcile release acceptance evidence.
- Keep Zabbix, bidirectional sync, hooks/polling, deployment gates and routing administration deferred.
- Qualification and publication status are governed by the exact-package acceptance report; no Marketplace approval is implied.

## 0.1.0-dev — Development history

- Add a local permission-aware dashboard with entity, recorded-project and UTC-period
  filters, shared-parent deduplication, explicit unknown data and bounded/rate-limited reads.
- Adopt the owner's narrowed 1.0 scope; defer Zabbix and unfinished automation modules.
  Complete catalog proposal metadata and qualify its structure with the official parser.
- Restrict the declared GLPI patch to tested 12.0.3 rather than claiming untested updates.

- Add Homepage, Get help, Readme and Changelog links to the installed plugin listing,
  preserving official catalog links and using native translated labels and icons.

- Include the original PNG logo at GLPI's native plugin-list location, with runtime
  inventory/SBOM coverage and native route checks in both installation layouts.

- Import bounded project teams and complete Area/Iteration trees with verified project
  scope, pagination, duplicate/truncation checks and minimized administrator tables.

- Refine the original bridge/ticket/branch SVG mark and apply consistent native page headings.
- Group connection settings and align selector, template and Work Item form rows and actions.

- Use GLPI's bundled rich text editor for discovered HTML fields. Approval normalizes
  formatting with native sanitizers and excludes media, active content and resource
  styles. Outbound validation rejects payloads that no longer match their reviewed HTML.

- Require an explicitly authored, non-empty Description for every new parent and Task
  in native approval and Azure validate/create calls. Empty HTML and invisible-only
  content are rejected. Incomplete templates remain editable before approval.

- Added a native advisory ticket-mutex candidate with bounded nested ownership, primary
  database/physical-connection checks and safe cleanup. Isolated failure tests and native
  independent-process probes are wired into CI. No ticket hooks or field writes are enabled.

- Added field-reconciliation foundations with explicit directional maps, confirmed baselines,
  authority, revision and conflict holds. Added an isolated independent-process ticket-row
  locking experiment to native and Docker CI. These foundations do not enable field writes;
  native synchronization and its full acceptance remain pending.

- Added a schema 0.1.8 candidate for opt-in manual Work Item observations: GET-only scoped
  reads, minimized encrypted snapshots, per-item revision ordering, process-derived Task
  progress, independent SYNC/HISTORY rights and atomic guard/snapshot/history/audit controls.
  Native, VM, browser roles/entities, independent live reads and native theme/mobile
  qualification passed for the recorded runtime, including measured caption contrast.
  Exact archive provenance and remaining limits are recorded in OBSERVATIONS_QA.md.
  Bidirectional synchronization remains open.

- Added a schema 0.1.7 candidate for explicit authorization renewal after credential or
  metadata changes. It preserves original approvals and node evidence, uses GET-only
  parent verification and atomic guard/revision/audit controls, and never rearms uncertain
  POSTs. Exact-artifact native/VM/browser/live qualification passed; see AUTHORIZATION_RENEWAL_QA.md.

- Added a schema 0.1.6 implementation candidate for subsequent approved Task batches on
  a verified linked parent. It preserves one original creation, adds scoped approval
  idempotency, independent actor-owned batches, a completed parent reference and real
  child relations. Exact-artifact native, browser and live sandbox qualification passed;
  see APPEND_TASKS_QA.md. No parent create/tag update is submitted.
- Kept pending approved batches visible without misreporting their normal processing
  state as disabled configuration; exact previews identify the existing parent.
- Hardened draft encryption failure handling and central-interface-only ticket rendering.

- Added existing-parent link previews and local unlink actions with separate native rights,
  canonical same-entity shared roots, encrypted minimized snapshots, audited versioned
  associations and a creation reservation preventing link/create races. Schema 0.1.5
  backfills trustworthy local origins and holds changed origins for review. Qualification
  passed for the association increment; see EXISTING_LINKS_QA.md. Synchronization remains open.

- Fixed ticket Work Item links to open the canonical Azure Boards card instead of the
  REST JSON endpoint. Provider GET and hierarchy-relation URLs remain unchanged.

- Qualified native lifecycle, encrypted template preservation, 46 outbox checks, browser
  controls/assets and exact installed bytes on official GLPI 12.0.3 / PHP 8.5.14 Docker
  images with MySQL 8.4.13 or MariaDB 10.11.20 in both plugin locations. CI packaging now
  depends on all four scenarios; the traditional VM remains independently qualified.

- Added a native PHP input-truncation regression, relying on GLPI 12's startup listener
  rather than a redundant plugin marker. Existing authentication, CSRF and validation apply.

- Redirected successful ticket mutations to GET so browser refresh cannot process the
  next pending child. Draft preview remains editable and requires explicit approval.

- Added an explicit confirmed retry for definitely rejected items, with bounded attempts,
  backoff, fresh permissions, fenced atomic transition and minimal native audit. Uncertain
  results and known remote IDs cannot be re-armed. Native/live recovery qualification passed.
- Qualified literal Task templates against the exact CI archive on GLPI 12.0.3, including
  scoped permissions, stale edits, native audit, mobile/translations/themes and live hierarchy.
- Fixed the template controller to let native GLPI redirect exceptions reach the kernel.

- Added the initial literal Task-template editor/catalog with connection/entity/project,
  category/request filters, encrypted definitions, CAS versions and native scoped history.
- Added six optional examples, idempotent example installation and editable draft application.
- Added 65 template/scope/privacy checks and official picklist/numeric allowed-value handling.
- Shared native field rendering preserves explicitly authored/custom values and renders
  boolean preview values unambiguously. Native template qualification passed in the isolated lab.

- Added the native ticket tab with aligned editable fields, child addition/removal,
  encrypted short-lived previews, explicit approval and immutable queued operations.
- Added schema 0.1.3 encrypted work-item outbox, unique ticket/connection intents,
  fenced leases, exact approved correlations and uncertain-result reconciliation.
- Added bounded Azure validateOnly/create/query/get operations with canonical project
  verification and real child hierarchy checks, without blind POST retries.
- Added fresh native ticket/profile/entity/group authorization before remote writes.
- Qualified synthetic sandbox parent/child creation and repeat invocation, including
  creation through the actual native form. Full 1.0 qualification remains HOLD.
- Avoided PHP 8.5 curl_close deprecation and preferred supported string protocol limits.
- Invalidated compiled Twig with native CacheManager during installation so fixed
  archive timestamps cannot leave previous form templates active after an update.

- Added authenticated discovery and scoped caching of project work-item types, field
  constraints/defaults/allowed values and states, preserving unknown derived fields safely.
- Added eight separate native profile permissions and default-deny ticket transfer policy.
- Added local diagnostics for inactive connections and unsaved credentials/settings.
- Qualified live read-only Azure discovery and isolated native schema 0.1.2 lifecycle;
  fixed schema-cache handling for same-process uninstall/reinstall.

- Added entity-scoped administrative connection creation/editing, blank-secret preservation,
  GLPIKey encryption/rotation registration, Entra client-credentials acquisition and PAT fallback.
- Added a bounded read-only project test, public IPv4 DNS pinning and native reauthentication.
- Added connection/authentication/HTTP negative tests and native connection UI/security tests.
- Schema 0.1.1 adds the connection table; uninstall removes local connections only.

- Initial GLPI 12 research and architecture decisions.
- Native lifecycle scaffold and restricted administrative information tab.
- Azure project connectivity CLI POC and child hierarchy preview generation.
- Offline validation suite, baseline CI and product planning documentation.
- Full-product lifecycle, provider/process matrix and E2E qualification remain pending.
- Adopted revision-bound ScheduledSend-style quality gates, locked PHPStan/PHPCS tools,
  redacted secret scanning and reproducible candidate packaging with SHA-256/SBOM.
- Added an aligned native HTTP settings form, configuration shortcut and original SVG mark.
- Added native VM lifecycle probes and Playwright configuration/authorization/CSRF tests.
- Qualified the scaffold on a real GLPI 12.0.3 VM, with native lifecycle, both plugin locations,
  responsive/theme/translation checks, a schema-validated SBOM and logical snapshot restore.
- Fixed SVG MIME detection and widened translated form labels following native visual QA.
- Compared NexTool's public module capabilities and added local field-rule/empty-policy,
  privacy-grant and classification-routing engines plus a synthetic dry-run CLI.
- Added explicit shared-link, action-right/API, safe catalog import/export and polling
  requirements to the 1.0 backlog; these native integrations remain pending.
