# Metadata refresh correction — 2026-12-22

## Observed cause

The authorized lab connection `Prueba 02-02` (15) was active, had a valid
509-second-old catalog and supported both configured Work Item types. Its
`allow_ticket_transfer` flag was **0**. The old combined warning incorrectly made
metadata expiry and missing permissions appear equally likely.

Transfer consent remains 0. An administrator must explicitly authorize it using
**Allow approved ticket data transfers** before creating Work Items. Discovery or
activation does not authorize exporting ticket data.

## Correction

- Explain inactive connection, missing transfer consent, expired/unavailable catalog
  and unsupported types separately, after native ticket/entity/creation checks.
- Discover stale metadata when an authorized administrator saves an active connection.
- Register the native `RefreshMetadata` action at a 900-second interval. Refresh
  active catalogs after 2700 seconds, retaining the existing 3600-second expiry.
- Use a separate native advisory lock namespace, fresh connection/execution checks
  before and after requests, at most 64 requests per discovery and a shared
  60-second scheduled-run budget. Attempt at most three connections per run,
  ordered by their last attempted refresh. Failures never extend cache validity.
- Use the same guarded transport for Entra token acquisition and catalog GETs.
  Preserve the approved catalog snapshot when discovery returns identical metadata.
- Keep interactive Catalog rights separate from the purpose-bound system action;
  never fabricate an administrator session. No Work Item mutations or ticket-data
  transfers run in this background action.
- Preserve administrator scheduling choices on repeat installation; native GLPI
  cleanup unregisters the action on uninstall. Add schema field
  `metadata_attempted_at` and schema marker `0.1.9`.
- Update English/Spanish guidance and compiled Spanish/French translations.

## Exact installed candidate

Version: `1.0.1-dev` (local QA patch, unpublished).

Archive: `dist/metadata-refresh-1-0-1-dev-v2/glpi-devopsbridge-1.0.1-dev.tar.gz`

SHA-256: `a05bb2e010d8f303b6adecbfe191d2482716d3982c99a85509e8192b08a34892`

The Linux build and an independent local Windows rebuild produced identical
archives. The 191 installed files in both the container and authorized VM matched
the archive exactly, with no additional files or symlinks.

The prepared immutable 1.0.0 archive and its historical acceptance report were
not overwritten. This patch does not inherit its release decision or Marketplace
approval. No GitHub Actions, push, merge, publication or Azure Work Item writes
were performed for this correction.

## Validation

- All 25 offline suites passed on PHP 8.3, 8.4 and 8.5. New targeted coverage:
  16 freshness/transport authorization/budget checks and 31 mutex checks,
  including independent ticket/metadata lock namespaces.
- PHP_CodeSniffer: PASS, no errors or warnings. Domain PHPStan level 6 and
  adapters against pinned GLPI 12.0.3: PASS. Composer validation: PASS.
  Gitleaks scanning the changed/new code: no leaks found.
- Isolated MariaDB/plugins container: install, interrupted upgrade, repeat install,
  deactivate/reactivate, uninstall/reinstall, durable outbox, associations, locking,
  encrypted data preservation, key rotation/recovery, rendering and dashboard
  regression checks passed. Fourteen native scheduler checks passed, including
  rejected direct access, preservation of administrator scheduling and execution
  with inactive connections. Three native browser tests passed.
- VM: native scheduled renewal with the existing Entra connection passed. The
  credential, activation, transfer consent, observation flag and approved catalog
  snapshot were preserved.
- VM: Playwright authenticated through native login and sensitive-area
  reauthentication, verified consent remained disabled, and confirmed the ticket
  displayed the specific transfer-authorization warning. PASS.

Private VM logs:

- `/home/ubuntu/devopsbridge-lab/evidence/metadata-refresh-container-v2.log`
- `/home/ubuntu/devopsbridge-lab/evidence/metadata-refresh-container-v2-browser-fixed.log`
- `/home/ubuntu/devopsbridge-lab/evidence/metadata-refresh-install-v2.log`
- `/home/ubuntu/devopsbridge-lab/evidence/metadata-live-v2.log`
- `/home/ubuntu/devopsbridge-lab/evidence/metadata-browser-v2-reauth.log`

Preserved failed attempts: the first container browser run used root's empty
Chromium cache, and the first focused VM browser test omitted native sensitive-area
reauthentication. Both test-environment issues were corrected and rerun successfully;
neither failure is represented as a pass.

## Scheduling and limits

The lab has a dedicated `/etc/cron.d/devopsbridge-metadata-lab` entry running the
named native action as `www-data` every minute; GLPI controls its actual 15-minute
frequency. The cron daemon is active. The action uses CLI mode and respects native
disabled/running states. It does not invoke other GLPI automatic actions.

Observed end-to-end host scheduling: the native `next_run` field was made due for
this action only. Host cron launched it at **2026-12-22 12:09 UTC**; at 12:09:25
the catalog was 18 seconds old, its fingerprint remained valid, both Work Item
types remained supported, consent was still 0 and the task had returned to waiting
with zero errors. This observation used the actual host cron, not a direct test
invocation. An earlier staging attempt changed only `lastrun`; GLPI 12 uses the
separate `next_run` field, so that attempt correctly launched nothing.

The previous runtime is retained privately at
`/home/ubuntu/devopsbridge-lab/metadata-refresh-runtime-before-v2`.

Only the MariaDB/plugins container cell was repeated for this patch; this report
does not claim a new four-cell release matrix or full Marketplace qualification.
Larger installations must size the native schedule for the three-connection/run
limit and monitor failures/expiry. See `docs/CONFIGURATION.md` and the English and
Spanish user guides for operation and troubleshooting.
