# Field reconciliation prerequisites

Stable decision: **HOLD**. This increment implements a portable decision layer and a
storage-only concurrency experiment. It does not enable bidirectional field mutations,
create native policy configuration or complete US10.

## Scope and verified native behavior

Seven domain classes in `src/Sync/Field*` and `ScalarMap` define explicit directional
typed mappings, GLPI/Azure/manual authority, confirmed baselines, reviewed policy/process
fingerprints and bounded decisions. Missing mappings, initial divergent adoption, changed
policy, older/conflicting revisions and divergent target edits hold for review. Any target
revision advance conservatively blocks a divergent write, including A-to-B-to-A edits.
Already converged values cause no write. No inverse map or last-writer-wins is inferred.

The domain classes perform no authorization, persistence, network calls or acknowledgments.
Native adapters must freshly enforce actor/entity/connection/project/owner/transfer scope,
field eligibility, status matrices and no inbound solve/close/reopen. They must persist
immutable intent and use atomic revision checks before any approved mutation.

Pinned GLPI 12.0.3 `CommonDBTM::updateInDB()` uses the item ID as its update predicate;
old values support history, not compare-and-swap. Native date modification precision
does not supply a safe edit revision. The inspected example registers `Hooks::PRE_ITEM_UPDATE`
with an item-class callback map. No core changes or production hook are introduced here.

`tests/native-ticket-locking.php` uses native parameterized DB builders in an explicitly
isolated database and a reserved synthetic ticket. Two independent PHP processes verify
that an identity update blocks the writer without changing any ticket column, that native
model reads after locking are current, and that rollback/cleanup preserve the fixture.
It deliberately uses storage fixture updates, not business update or permission acceptance.

## Local and traditional VM evidence

Uncommitted source at initial execution; exact source revision will be bound by CI.
Domain/negative suite: **88 PASS**. Complete preexisting offline suites: **692 PASS**.
PHPStan domain level 6 and PSR-12: PASS. Composer validation, six Python recovery comparison
tests, workflow YAML parsing and Bash syntax: PASS on the Windows development environment.

Traditional VM: GLPI 12.0.3 / PHP 8.3.6 / MariaDB 10.11.14 / Ubuntu 24.04.5.
Only `devopsbridge_catalog_lifecycle`, its isolated configuration and ticket 901090 are
permitted. Main database `devopsbridge_lab` is explicitly rejected. The QA source was
transferred as bounded readable chunks outside the web root and hash/lint verified.
Final probe SHA-256 `555cfcb3c8cb73dfc69dc95409f8d966c3eb25d794f64ead8e2cf3c2e14114ec`.

`ticket-locking-native-attempt-03.log`: **18 PASS**, exit 0; pre-lock consistent read
remained stale despite the later identity lock. A fresh transaction locking before its
first read returned the committed row. This makes transaction read ordering a required
native adapter constraint, not an optional optimization. The synthetic row was removed.

The behavior agrees with the first-consistent-read snapshot documented by
[MySQL 8.4](https://dev.mysql.com/doc/refman/8.4/en/innodb-transaction-isolation-levels.html)
and [MariaDB](https://mariadb.com/docs/server/reference/sql-statements/transactions/transactions-repeatable-read).
The executable experiment still runs against each declared database/location cell; engine
documentation alone is not acceptance evidence.

## Preserved failures and corrections

- The first transfer added blank lines at chunk boundaries and failed its source hash
  comparison. It was not executed. A fresh transfer matched the exact source hash.
- Attempt 01 timed out in the second contender cycle. The reader initially polled the OS
  descriptor before checking PHP-buffered messages; it now consumes buffered data first
  with a bounded nonblocking deadline.
- Attempt 02 also failed: after removing the first process, PHP's next append key advanced,
  while `count()-1` incorrectly selected the removed index. `array_key_last()` selects
  the actual contender. Attempt 03 reran the complete experiment successfully.
- One multi-file patch failed its context check before applying changes. The corrected
  patch was applied against the exact current workflow/harness source.

## Remaining acceptance

Native CI and four Docker database/location cells must execute the new experiment and
all existing lifecycle/rotation/browser checks. An exact final archive remains required.
No new runtime classes are installed in the shared VM until that qualification passes.

Future native synchronization still requires reviewed UI/maps, per-ticket edit revisions,
encrypted baselines and operations, current rights/privacy checks, atomic native updates
and audit, Azure revision-tested PATCH and read-back, uncertain outcome reconciliation,
explicit rebaselining, conflict presentation and live bidirectional sandbox tests. Background
service identity, private comments, scheduled synchronization and service hooks remain open.
