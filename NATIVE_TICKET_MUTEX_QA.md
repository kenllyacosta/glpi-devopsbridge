# Native ticket advisory mutex qualification

Bounded utility qualification: **PASS** for the exact candidate below.
Field synchronization and stable publication: **HOLD**. No ticket hook, revision counter,
new endpoint, policy enrollment or business mutation is enabled by this increment.

## Provenance

Source `3d810ff41fd3a748d1487c27100c1491401154a0`, PR #13, push run 50699152767.
All 20 push/PR checks passed: PHP 8.3/8.4/8.5, dependency audit, secrets, domain PHPStan 6,
pinned-core native adapter analysis 1, PSR-12, lifecycle, storage, native key rotation and
four MySQL/MariaDB plugin-location cells. The offline suite totals 809 checks, including
29 new ownership/failure checks. Native job 156443933184 reports 35 installed-candidate
advisory mutex checks alongside 18 row-locking and 39 rotation preservation checks.

The new native probe also passes in all four Docker cells. It verifies competing PHP
processes, nested ownership, repeated release, transaction-independent ownership, abandoned
process cleanup, recursion limits, externally lost ownership and physical reconnection.
It reads no ticket body and changes no ticket or remote Work Item.

- Candidate artifact: 17395332864.
- Archive SHA-256: `30a51886ae7efd3798800445bf1ef6880601c3d8f4bf400c5d62f53b4b0ae0e7`.
- Runtime manifest SHA-256: `88166c4300ed24835f8c8bbecf99bf43480f9938115ddaf4f84046f69d47ec3c`.
- Candidate ZIP SHA-256: `425d27e31768418b8ceedd50075ff0ccf9a81ec566a48628e8475d4917d9e2b3`.
- QA artifact: 17394978849; ZIP SHA-256
  `4c7d6d94a7818cc0af77d1a20876aac19452e03a2b587b1a6532fd39b1625fe9`.
- QA source tar SHA-256: `04ee8de3b4e796b9b66869e8c1e01e730cd5144438ff8076e3ebdbb4d5c25504`.

An independent clean Windows Git archive build matches the CI archive. VM extraction
verified CRC, exact artifact member sets, outer/embedded manifests and SBOM, checksums,
canonical regular paths and resource budgets. The separate QA artifact binds its exact
source revision and stays outside the installed plugin.

## Traditional VM

GLPI 12.0.3, PHP 8.3.6, MariaDB 10.11.14, Ubuntu 24.04.5.
`mutex-3d810ff-final-archive-attempt-01.log` records a coordinated private database/key backup,
complete directory replacement, native forced install/activation and exact verification of
all 162 installed files. The native probe loads the adapter from those installed bytes.
All **35 advisory mutex checks PASS** in the isolated `devopsbridge_catalog_lifecycle`
database; there are no ticket/connection/remote data mutations in that probe.

The last, unrelated legacy Azure observation read failed because its PAT connection was
inactive. The existing metadata browser rehearsal also stopped at its explicit active-state
assertion, before import. These failures remain in the logs. The connection was not reenabled,
its secret was not copied to another connection, and no provider policy was bypassed.

Separately, the user-configured Entra connection was commissioned with explicit permission
for Stakeholder/project Reader access only. Its live native connection check passed 18
checks and process discovery passed 20, preserving the encrypted secret and transfer/sync
flags. User Story and Task metadata are available through the application identity. The user
also reported a successful native UI connection test. These are separate authentication
evidence, not acceptance of field writes or Entra Work Item creation.

## Remaining boundaries

Advisory locks are cooperative, session-owned and limited to one writable primary. They
are not authorization, durable leases or distributed locks. Long database names that exceed
the native 64-byte prefixed lock budget are rejected. Callers must freshly authorize scope,
check live ownership immediately before protected writes, and use explicit finally cleanup
in long-lived workers. Server-side connection closure is the final cleanup fallback.

`NATIVE_FIELD_GUARDS_DESIGN.md` retains the required next work: enrollment races, per-ticket
edit revisions, active/inactive generations, native update/no-op/failure and assignment hooks,
atomic audit, reviewed maps, revision-tested remote mutation and live bidirectional cases.
No utility-only result closes R07/US10 or any stable-release gate for those features.

The final report/design update is excluded by the package allowlist. Before merge, its
final CI artifact must preserve the identical archive and installed 162-file inventory.
