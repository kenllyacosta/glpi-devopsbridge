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

## Exact candidate qualification

Source `2a06efc245ae4e0b7828130889e2fe921d03f427`, PR #12. Push run 50695892062
and its PR run passed all 20 checks: PHP 8.3/8.4/8.5, secrets, pinned-core native
analysis/lifecycle/storage/rotation and four MySQL/MariaDB plugin-location cells.
Each native/database cell passed the 18 new independent-process checks alongside
150 existing outbox/link checks, 44 observations and 39 rotation preservation checks.
Docker cells additionally passed browser configuration/PAT/assets and exact 161-file
installation verification. The pre-lock snapshot remained stale in the observed cells.

Candidate artifact 17394263611:

- Archive SHA-256 `3b079393e94f35e76ca02c28be0c682f55b52dffbbae8c6fbdaed1ccfb34a24f`.
- Runtime manifest SHA-256 `fdc64f9bbb5f71fef8f2de8d6b544484918366383d9c276e8ab4caafaa83d139`.
- ZIP SHA-256 `20448a4c93417bebc9ad0b7b217ee6ba26ab3a44faa8e125530631666fe4a152`.

An independent clean Windows Git archive build matches the CI archive. The VM verified
ZIP CRC, exactly four members, outer/embedded manifest and SBOM equality, bounded regular
canonical archive paths and checksums before extracting privately. A coordinated private
main database/key backup preceded whole-directory replacement and native forced install/
activation. The shared instance now has these exact 161 files; its primary key was not rotated.

`field-2a06efc-final-archive-attempt-01.log` preserves a post-install read-only evidence
failure: the one-hour provider metadata cache had expired. Native UI reimport passed in
`field-2a06efc-metadata-refresh-attempt-01.log` (one browser test, 5.7 seconds); no secret
or transfer policy was changed. Attempt 02 passed exact 161 files and all 40 independent
native/Azure GET-only checks. No remote Work Item mutation was performed.

Browser attempt 01 passed the Spanish-dark/French-light/mobile/contrast case, but the
permission case failed because its operator environment used `creator` rather than the
fixture's actual `create` username. After correcting only that environment value, attempt
02 passed the complete sync-only/viewer/foreign-entity/native-origin case (13.5 seconds).
The failed logs/results are retained; screenshots remain private in the VM.

This final report-only update is excluded by the package allowlist. Its final CI artifact
must retain the same archive and exact installed files before merge. The bounded foundation
qualification passes; native field synchronization and stable publication remain HOLD.
