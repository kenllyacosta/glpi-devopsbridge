# Ticket UX acceptance — 2026-12-22

Decision: **GO for the authorized lab UX patch**. Stable/public/Marketplace promotion
remains separate; no publication or GitHub Actions were performed.

Source: unversioned workspace on the existing feature worktree. This report binds
acceptance to the exact archive and runtime manifest, not to historical 1.0.0 evidence.

## Delivered scope

| Requirement | Implementation | Evidence |
|---|---|---|
| Prepare → Review → Create | Native Twig step guidance and explicit preview/confirmation | Native browser tests; real VM workflow |
| One confirmation for story and Tasks | Session-bound batch enrollment; sequential asynchronous requests use the existing durable processor | Browser sequencing plus real Entra creation of 2359 → 2360 |
| Saved drafts | Separate encrypted actor/entity/ticket/connection/mode storage; generation/version conflicts; confirmed discard; seven-day retention | Reload, connection switch, conflicting tabs, discard/recreate, DB encryption and native purge tests |
| Destination summary | Organization/project/team and area/iteration defaults remain visible; exact per-item overrides appear in preview | Native render and browser checks |
| Field-specific validation | Required indicators, fixed safe messages, accessible inline errors; edits invalidate the previous preview | Type/required/state unit cases and real browser validation |
| Useful results | Completed counts, progress bar, per-item IDs/status/error/links, pause/continue and Add Tasks shortcut | Seven browser cases in each container cell and real VM completion/reload |
| Selectable or manual paths | Imported Area/Iteration suggestions with editable native text inputs in connection and Work Item forms | Datalist/free-entry browser checks; actual Azure paths read back |
| Default State = New | Default only when present in the discovered process; editable valid state choices; unsupported processes require an explicit supported state | Unit cases for New/custom states; both real Azure items independently confirmed New |

Title and rich Description still initialize the new parent from the authorized
ticket. Existing edits are preserved and Tasks require their own authored descriptions.
English and Spanish user guides were updated; Spanish/French messages were compiled.

## Exact installed artifact

- Version: `1.0.1-dev`, unpublished local patch.
- Schema: `0.1.10`; new table `glpi_plugin_devopsbridge_ticketdrafts`.
- Candidate: `dist/ticket-flow-candidate-v7/glpi-devopsbridge-1.0.1-dev.tar.gz`.
- Archive SHA-256: `dac8fb44a2a5e6577cdd365e0b19e63e433b27b616f17a364f957508e6cc83f0`.
- Runtime-manifest SHA-256: `26f29c5b821791eeb9cc7c017b3bf8bd0d73766eb7072470c23820e5cd2c3655`.
- 198 archive/installed files; 196 CycloneDX file components.
- Independent Linux and Windows builds produced identical archives. All four
  container installations and the traditional VM matched the archive exactly,
  without additional files or symlinks.

Earlier candidates and the prepared immutable 1.0.0 archive were preserved.
The previous VM runtime is retained privately at
`/home/ubuntu/devopsbridge-lab/ticket-flow-runtime-before-v7`.

## Quality and native integration

- All **26 offline suites** passed on PHP **8.3, 8.4 and 8.5**; the new domain suite
  includes 22 progress, field-validation and process-state checks.
- PHP_CodeSniffer: no errors/warnings. Domain PHPStan level 6 and adapters against
  pinned GLPI 12.0.3: PASS. Composer validation and dependency audit: PASS, with no
  reported vulnerability advisories. Gitleaks found no secrets in the changed sources.
- Matrix: **MariaDB/plugins, MariaDB/marketplace, MySQL/plugins,
  MySQL/marketplace — all PASS**. Each used the same v7 archive and passed fresh/repeat
  installation, interrupted additive upgrade, deactivation/reactivation,
  uninstall/reinstall and the existing outbox/concurrency/security regressions.
- Each cell passed **seven Playwright tests**, including native form alignment,
  permissions, CSRF, scope denial, required/type errors, draft restoration, conflict
  protection, selection/free entry, New defaults and one-confirmation sequencing.
  Provider outcomes are stubbed only in the isolated browser sequencing case;
  that test does not claim actual Azure creation.
- Each cell passed **40 native rotation-preservation checks across six populated
  encrypted-field groups**, including the new draft payload. Existing key-recovery
  checks also remained green.
- Post-browser DB proof confirmed an actual browser-saved draft was encrypted,
  scoped and protected by generation/version. Native scheduled purge removed an
  expired draft while preserving the unexpired one. Provider connections were
  temporarily disabled only inside those disposable retention probes.
- The synthetic desktop screenshot was visually reviewed; measured Title/Area/
  Iteration input alignment differed by at most one pixel.

## Real Entra / Azure validation

Authorized traditional VM: GLPI 12.0.3 at the existing lab URL, active connection
`Prueba 02-02`, organization/project `kacosta/Aslan-Backlog-Central`.

The test used a new, explicitly synthetic local ticket **17** and one explicit
confirmation. The actual asynchronous backend created:

- User Story **2359**.
- Task **2360**, with the official parent relation to **2359**.

The real browser test passed in 11.3 seconds. It observed two processing requests,
100% completion, both links and no creation replay after reload. A separate
authenticated read-only verifier passed **20 checks** for fields, descriptions,
paths, New states, authorized assignee, exact hierarchy and one correlation match
per item. GLPI ticket 17 remained Incoming; it was not automatically closed.

The original connection and native metadata schedule were retained. The default
administrator remained active and normal/post-only/tech remained inactive. The
captured QA session was logged out using GLPI's native current-session cleanup;
private cookie transports and temporary probes were removed. Synthetic Work Items
remain as evidence; no existing Azure Work Items were modified or deleted.

## Security boundaries and operational limits

Each new endpoint action rechecks native session, ticket READ/UPDATE, plugin
VIEW/CREATE, exact entity/connection/project and transfer consent. POST-only actions
use native GLPI CSRF protection. No browser-provided actor/entity grants or approved
payloads are trusted. Status output excludes payloads and credentials.

Drafts are encrypted using GLPIKey, registered for native secured-field rotation,
and limited to ten per user with a global admission guard. Generation/version
comparison prevents stale tabs even after discard/recreation. Approval remains a
separate short-lived encrypted snapshot; later draft changes require a new preview.

Automatic start is one-shot after confirmation. After closing/reloading the page,
use Continue creation. Processing uses the current authorized browser session;
there is **no autonomous write worker running after the page closes**. Uncertain
outcomes stop automatic advancement and require reconciliation; rejected items
retain their existing explicit retry controls. Completed parents/children are preserved.

This is focused patch QA, not a new full-repository security audit or external
Marketplace approval. Chromium was the browser exercised. Retention, HTTP/input
budgets and pending authorization still apply. Public promotion needs its own
release review and authorization.

## Preserved failures and evidence

The first v4 browser attempt inherited a previous synthetic draft with a blank
Task; the test was corrected to start from an explicitly discarded fixture.
The v5 attempt exposed the old-preview interaction during asynchronous submission;
the UI now blocks that transition and the test waits for the new approval nonce.
The first v7 attempt needed explicit navigation waits and acceptance of the intended
before-unload warning. The successful repeat used the **same v7 archive**.

The first independent Azure verifier treated native iterator keys as zero-based;
GLPI keys rows by ID. The verifier now requests a sequential array. Only read-only
verification was repeated; no remote creations were retried.

Private VM evidence is under `/home/ubuntu/devopsbridge-lab/evidence/`:

- `ticket-flow-debug-v4.log`, `ticket-flow-v5-mariadb-plugins.log`.
- `ticket-flow-v7-mariadb-plugins.log` and `ticket-flow-v7-attempt2-matrix.log`.
- `ticket-flow-v7-attempt2-{mariadb,mysql}-{plugins,marketplace}.log`.
- `ticket-flow-install-v7.log`, `ticket-flow-live-v7.log`.
- `ticket-flow-readback-v7.log`, `ticket-flow-readback-v7-attempt2.log`.
- `ticket-flow-final-native-v7.log`, `ticket-flow-source-status-v7.log`.
