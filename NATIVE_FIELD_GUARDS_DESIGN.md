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
