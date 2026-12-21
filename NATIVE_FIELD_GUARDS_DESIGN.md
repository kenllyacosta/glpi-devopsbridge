# Native field coordination prerequisites

Status: native mutex qualified for the exact candidate in NATIVE_TICKET_MUTEX_QA.md. No ticket hooks, field mutation
endpoints, per-ticket edit counters or schema changes are enabled by this increment.
Stable remains HOLD.

## Verified native mechanism

Pinned GLPI 12.0.3 `DBmysql::getLock()` calls `GET_LOCK(database.name, 0)` and returns
a boolean. `releaseLock()` releases that name on the same physical connection. The core
CronTask uses this pair. These are cooperative advisory locks, distinct from native
ObjectLock and InnoDB row locks. They do not provide authorization, durable intent,
transaction ownership, cross-server fencing or field compare-and-swap.

[MySQL 8.4 locking functions](https://dev.mysql.com/doc/refman/8.4/en/locking-functions.html)
and [MariaDB GET_LOCK](https://mariadb.com/docs/server/reference/sql-functions/secondary-functions/miscellaneous-functions/get_lock)
describe session ownership, explicit/connection-close release, recursive counts and
independence from COMMIT/ROLLBACK. MySQL limits names to 64 characters. The adapter
conservatively requires the complete native database-prefixed name to fit 64 bytes.
It rejects replica connections; a single writable primary is required. No multi-primary
or distributed lock guarantee is asserted.

## Adapter boundaries

`NativeTicketMutex` uses a short fixed ticket-derived name and one native acquisition per
connection/database/ticket. Nested tokens increment a bounded local count, preventing
recursive native acquisitions from leaking a lock after a single release. Tokens cannot
be cloned, serialized or restored. Debug output exposes only a released flag.

Before reusing or releasing ownership, native query builders evaluate a fixed derived
`CONNECTION_ID()` / parameterized `IS_USED_LOCK(?)` function query, with no table reads.
The derived expression is necessary because the pinned builder requires FROM. It contains
no caller SQL, identifiers or credentials. Physical reconnection, changed global DB object,
database-name drift, lost ownership and release failures stop reuse. Failed ownership stays
poisoned until explicit request cleanup; a caught exception cannot grant another token.
Protected callers must check ownership again immediately before their writes.

The shutdown handler releases each native acquisition once, suppressing database exception
details. Connection closure is the server-side fallback. This is not a worker lease or
recovery mechanism. Native failure/no-op paths may hold ownership until request termination;
long-lived workers must have explicit per-operation finally cleanup. Cooperative locks do
not cover direct SQL, inactive plugin intervals or uninstrumented GLPI actor updates.

## Required before ticket field mutations

GLPI reads an item before PRE_ITEM_UPDATE. That hook cannot replace fresh locked reads
in the plugin's own native mutation path. ITEM_UPDATE is emitted only for nonempty actual
updates; it is not an unconditional finally callback. A future hook must cover failed/no-op
updates and assignment changes through Ticket_User, not just Ticket field updates.

Per-ticket monotonic revision counters must detect same-second and A-to-B-to-A edits.
Enrollment needs a proof against native updates that began before tracking existed. A native
activation/deactivation generation must invalidate baselines spanning inactive intervals;
GLPI calls plugin-specific activate/deactivate functions before changing the plugin state.
No counter/hook is registered until these lifecycle, concurrency and scope cases pass.

### Global suspension is a separate lifecycle boundary

Verified against pinned GLPI 12.0.3 on 2026-12-21: `Plugin::suspendAllPluginsExecution`
and `resumeAllPluginsExecution` update core `plugins_execution_mode` through native
Config. They leave the plugin's own activation state unchanged. `Plugin::doHook`
returns before dispatch while execution is suspended, so plugin activation/deactivation
callbacks alone cannot invalidate a baseline spanning that interval. The mandatory
database-upgrade suspension path also bypasses ordinary Config hooks.

`Config::post_updateItem` records its own native history even when plugin hooks are
suspended. `Config::getLogTypeID` binds these records to `Config`, item 1; the old value
contains the setting name. A future guard must bind the exact native setting row,
raw current mode, retained history witness and a monotonic history identifier, not
just the current string `on` or a second-resolution date. Missing/changed witnesses,
queued/unverifiable history, incompatible GLPI versions and backup/restore intervals
must hold for explicit review. A current configuration value is not proof that hooks
ran continuously. Privileged direct database edits remain outside a cooperative model.

`tests/native-plugin-suspension.php` has **35 PASS** in the explicitly isolated
MariaDB VM clone. Two suspend/resume cycles preserve the same setting row/value and
the plugin's active state while callbacks stop and restart. Native history IDs advance
even when the fixture clock is identical. The exact original core setting and the
in-memory probe hook/clock are restored in finally; no ticket, credential or provider
data is touched. A private coordinated clone database/key backup precedes the probe.
The initial attempt called a private DB method during its preflight and stopped before
any mutation; the corrected probe uses public APIs only. MySQL/four-cell qualification,
retention/recovery cases, cross-process barriers and a production counter remain open.

Private VM evidence: `native-plugin-suspension-attempt-01.log` (preflight failure) and
`native-plugin-suspension-attempt-02.log` (35 PASS). This is core-behavior research,
not authorization or acceptance of bidirectional writes.

### Native completion notices need their own scope review

Pinned `ITILFollowup::post_addItem` invokes a private `addToMergedTickets` method,
which propagates followups to merged tickets. Its ParentStatus trait may reopen
items unless the caller uses the verified native no-reopen control; pending reasons
and notification handling add further side effects. Future private completion notices
must prove scope, permissions, fan-out and state preservation before using this model.
Setting `is_private` alone is insufficient to prove all of those boundaries. The
current observation increment creates no followups or automatic ticket transitions.

The eventual operation must freshly authorize actor/entity/connection/project/canonical
ownership and transfer policy; acquire cooperative and ordered transactional fences before
the first consistent table read; compare reviewed policy and native revisions; update only
eligible fields through native business APIs; record atomic audit and read-back; and release
on every path. Network calls do not belong inside native database transactions. Incoming
solve/close/reopen is forbidden. Azure updates require durable approved intent and a tested
revision predicate. Remote uncertainty is reconciled before retry.

## Qualification

29 isolated failure/ownership checks pass; native SQL behavior is qualified separately.
`tests/native-ticket-mutex.php` loads the adapter only from the installed candidate path,
spawns independent PHP contenders and checks contention, nested ownership, repeat release,
COMMIT/ROLLBACK independence, abandoned process cleanup, recursion bounds, lost advisory
ownership and physical reconnection. It changes no ticket, connection credential or remote
Work Item. All 35 native probe checks pass in the traditional VM and native/four-cell Docker
CI, alongside exact 162-file verification. See NATIVE_TICKET_MUTEX_QA.md for archive/source
binding and scope limits. This does not qualify the future ticket hook or field mutations.
