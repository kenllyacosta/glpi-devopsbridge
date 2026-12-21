# Project team and classification catalog qualification

Development increment; stable 1.0.0 remains HOLD.
Source: `ce86a4cb0312e49b913ff594fa55ff44117d6bd1`.
Archive SHA-256: `732cb9cc0fa6f0820b620c9d12904a68d173dc6d88d77cd97e3cff9a6d2880e6`.
Runtime manifest SHA-256: `dd5848dfa601bb7e94915688c95ed08495e2813f9d799d57cceeacc68e5276bd`.
CI run: https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50802542039.

The native VM installation used the exact CI archive, with a coordinated private
main-database/encryption-key backup and native deactivate/install/activate commands.
All **166 installed files** match; the archive and three companion checksum/SBOM files
match an independent Windows build. Schema remains 0.1.8; no table migration was added.

**958 offline checks PASS**, including 61 bounded catalog cases and 26 process-metadata
cases. Checks exercise complete pagination, the exact 1,000-team/1,024-node boundaries,
excess/truncated trees, duplicate identities/paths, UTF-8, project mismatch, fixed-origin
request construction, minimization and snapshot invalidation. PHPStan, code style and
10 reproducible package tests pass. CI additionally qualifies native lifecycle, all four
MariaDB/MySQL and plugins/marketplace layout cells, dependency audit, secret scans,
compiled translations, archive checks and SBOM validation.

## Live sandbox

The installed native adapter passed **80 checks** against the authorized Entra sandbox:
**2 teams, 5 Area Paths and 28 Iteration Paths**. Normalized classification paths exclude
the classification-only structural segment. Catalog facts contain only allowlisted
identifiers/names/paths, and the native metadata cache reflects the imported snapshot.
The original connection was verified unchanged; only the dedicated QA connection's cache
was updated. No Work Items or permissions were changed by this read-only qualification.

Private VM evidence: `catalog-ce86a4c-install-attempt-01.log` and
`catalog-ce86a4c-live-attempt-02.log`. Attempt 01 failed during discovery with deliberately
redacted diagnostics. The original cause is **unclassified**; it is not retrospectively
labeled a specific network/provider fault. A QA-only fixed-code/HTTP-status diagnostic
was added, then the repeated GET-only import passed without changing runtime code or
credentials. Failed attempts remain retained. Failed discovery returns before the cache
replacement path; no partial routing catalog is deliberately saved.

## Scope limits

This adds routing facts to administrator process metadata and the approval snapshot.
It does not implement classification rule administration, team-specific defaults,
organization-wide project selection or assignable identity discovery. Existing connection
settings are not silently changed. Complete bidirectional synchronization, scheduled work,
webhooks, Repos/Pipelines, change approvals, optional Zabbix, dashboard and stable release
qualification retain their own open gates.
The full six-form browser matrix passed again on this 166-file candidate: 36
page/language/theme combinations at three viewports (108 combinations). A separate
administrator table test confirmed the exact 2/5/28 imported row counts, a blank
credential control and mobile containment. The first table assertion used an unsuitable
caption accessible-name locator; an exact HTML caption selector passed without runtime
changes. Both attempts remain private lab evidence.
A controlled rich-text creation regression then reused synthetic layout ticket 14,
verified to have zero existing operations before the first send. The real native editor
created operation 17, User Story **2355** and child Task **2356**. The preview rejection,
draft edits, sixteen authored field entries (including both Descriptions), duplicate
confirmation and concurrent processing checks passed. **37 independent native/Azure
readback checks PASS**, covering markup, field values, unique correlations, real parent
relationship and an open GLPI ticket. No assignee was invented; assignment remains a
separate pending identity fixture. No stateful creation was blindly repeated.

The dedicated QA connection was deactivated after readback, with transfers and manual
observation disabled. The original Entra connection was verified unchanged. Private
creation/readback/cleanup logs use the catalog-ce86a4c prefix in the VM evidence directory.