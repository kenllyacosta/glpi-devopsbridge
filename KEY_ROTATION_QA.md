# Native key rotation and matching recovery qualification

Normal-rotation and matching-restore rehearsals: **PASS** for the listed exact revisions.
Stable decision: **HOLD**. This evidence does not accept interrupted recovery or
post-restore outbound quarantine and does not complete the product roadmap.

## Traditional VM rehearsal

Proof source `42e14972faa7f9ac6116ed9f26893771c963adde`, script SHA-256
`da2daa0ec55f8cae8f54e636edf825c3842c9d416fb37a0b386d180e7f4ee10d`.
The versioned QA source was staged as five bounded readable chunks outside the web root,
syntax checked and matched by SHA-256 before installation as a protected CLI probe.
It is a storage fixture; it does not replace real tracked-session HTTP permission tests.

Runtime: exact observation candidate `fc6772e`, manifest
`47241bc6de1422b8ee3ae19c06852465e977854ea0e4368d0bdf8944366118f1`, 154 files.
Environment: GLPI 12.0.3, PHP 8.3.6, MariaDB 10.11.14, Ubuntu 24.04.5.
Only database `devopsbridge_catalog_lifecycle` and its tests/config key were maintained.
The main `devopsbridge_lab` database and primary key were not rotated/restored.

| Check | Result | Private lab log |
|---|---|---|
| Original database/key backup, distinct key inode and primary key fingerprint | PASS | key-rotation-backup-preparation.log |
| Canonical pre-test logical dump | PASS | key-rotation-canonical-preparation.log |
| Five populated native secured fields and private normalized proof | PASS | key-rotation-native-before-attempt-01.log |
| Native security:change_key, changed key/ciphertexts, original decrypted values/evidence/cache | PASS: 39 checks | key-rotation-native-after-attempt-01.log |
| Prior credential-bound metadata invalidated; no implicit approval renewal | PASS | key-rotation-native-after-attempt-01.log |
| Seeded matching database/key restore recovers exact ciphertext/approval/cache/catalog binding | PASS | key-rotation-seeded-restore-attempt-01.log |
| Original pre-test cleanup, canonical SQL byte comparison, primary key unchanged, restrictive key ownership/mode | PASS | key-rotation-original-cleanup-attempt-01.log |
| Main sandbox independent read evidence and exact runtime verification after rehearsal | PASS: 40 checks + 154 files | key-rotation-original-cleanup-attempt-01.log |

Database/key/proof files remain in private storage and are excluded from source, packages,
CI uploads and GitHub. No provider request occurs in the rotation probe; the independent
main-sandbox verification uses GET only. No remote Work Item was created or modified.

## Next acceptance

The expanded probe and harness now target isolated CI and four Docker engine/location
cells, with cron disabled, loopback-only HTTP and no browser execution during rotation.
The first implementation required the corrections preserved below. The corrected native
rotation/recovery cells now PASS for the exact source recorded in the completed matrix.
Source `42e1497` passed ten baseline CI jobs; that baseline did not run rotation automatically.

The first integrated source `1a21900`, CI 50688706405, failed the native rotation step:
the protected isolated configuration lacked `oauth.pem` and `oauth.pub`. Native GLPI
requirements correctly refused the command before changing the storage key. The permission
cleanup trap restored the clone key mode/owner. Preserve that failed run. The follow-up
copies the existing primary OAuth pair only into the isolated configuration, retaining
restricted permissions in native CI and Docker; it does not skip requirements or rotate
primary/OAuth keys. The remaining cells and complete repetition must be assessed separately.

The subsequent source `4f9fc15`, CI 50689184751, passes native CI and both MariaDB
rotation/recovery cells. Both MySQL cells still fail the final raw SQL byte comparison,
after all 39 rotation checks and exact seeded proof restoration PASS. This failure was
reproduced locally with MySQL 8.4.13 / PHP 8.5.14 and exact c9c4cd5 plugin archive:
`key-rotation-mysql-plugins-local-attempt-01.log`. Owned disposable containers/volumes
were removed by the harness; original/restored SQL files remain private.

Redacted schema-only inspection identifies exactly 1,514 differences: MySQL's restored
dump explicitly adds `CHARACTER SET utf8mb4` to columns already declaring
`COLLATE utf8mb4_unicode_ci`, including one ENUM. Expanding only that redundant clause
makes every byte equal; no auto-increment, row, ciphertext or other schema normalization
is needed. The [official MySQL column charset rules](https://dev.mysql.com/doc/refman/8.4/en/charset-column.html)
confirm that a specified collation determines its character set when charset is omitted.

The follow-up compare-only tool parses supported GLPI CREATE TABLE column declarations
and expands that one known implied charset. Raw backups remain the restoration input.
Six Python tests cover quoted ENUM/SET values, preservation of rows/directives/line ends,
idempotence, real schema/data/counter differences, private output, overwrite refusal and
unrelated/symlink refusal. Full native/Docker repetition of the corrected comparison
passed in the completed matrix below. This is canonical logical comparison, not a claim that raw MySQL
dump text is unchanged after the first restore.

## Completed normal-rotation and matching-restore matrix

Source `0aee60c9a379ca6282965bdddd5bc7eaf426df35`,
[CI 50690696798](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50690696798):
all ten jobs PASS. Each native environment runs the 150 existing outbox/authorization,
44 observation and 39 key-rotation checks, plus seeded exact proof restoration and
original database/key cleanup. Six Python canonicalization tests also PASS in the PHP matrix.

| Environment | PHP / database | Rotation and matching restoration |
|---|---|---|
| Native CI | PHP 8.3.38 / MariaDB 10.11.20 | PASS; no redundant charset expansion |
| Docker plugins | PHP 8.5.14 / MySQL 8.4.13 | PASS; 1514 original / 0 restored expansions |
| Docker marketplace | PHP 8.5.14 / MySQL 8.4.13 | PASS; 1514 original / 0 restored expansions |
| Docker plugins | PHP 8.5.14 / MariaDB 10.11.20 | PASS; no redundant charset expansion |
| Docker marketplace | PHP 8.5.14 / MariaDB 10.11.20 | PASS; no redundant charset expansion |

These initial CI cells use the fc6772e runtime. The subsequent qualified observation/
contrast runtime integration is recorded in the final section below.

The traditional VM independently runs all six Python tests, including POSIX symlink and
private-file checks. `key-rotation-mysql-canonical-local-attempt-01.log`: the actual failed
MySQL raw backups become byte-identical under the narrow documented rule; independent
SHA-256 checks confirm both raw backups remain unchanged.

`key-rotation-mysql-plugins-local-attempt-02.log`: complete local Docker repetition PASS,
using the final documented observation archive
`c9bdb21db81d9db658e9243197e3a7008fd5317ca080e18874500b6b6d035897`, runtime manifest
`c3b0e0d0c47aca2f392a7f8e448824cf2babf98ed54428426444354c526919c8`.
It passes lifecycle, 150 + 44 + 39 native checks, both restorations, native browser
configuration/assets/PAT controls and all 154 installed-file verification. The harness
removes only its freshly created project containers/volumes after completion. Its private
evidence is under `.qa-tmp/container-mysql-plugins-wpzBNr0u/evidence` in the VM QA checkout;
raw SQL and keys are in a separate private directory and are not uploaded.

## Integrated final documented archive

Source `8150c96a065af70242e4742848c76dfb6a84237d`, push CI 50692227585 and PR CI
50692565313: all twenty jobs PASS, including all five native rotation/recovery environments
after combining the qualified observation/contrast runtime from main.

- Archive `d45a9ba6d8409df25eb1dba688a19f8152faea69a2788386859a4f098b429efc`.
- Runtime manifest `c3b0e0d0c47aca2f392a7f8e448824cf2babf98ed54428426444354c526919c8`.
- Artifact 17392812897 ZIP
  `18f918d22d27b5d092cceb1db9c20726309c17afc916c7c1bd6bb791a4072bcf`.

The independent clean Windows build matches the archive. Safe extraction, outer/embedded
manifest and SBOM comparison PASS. `recovery-8150c96-final-archive-attempt-02.log`:
fresh private database/key backup, complete directory replacement, native reinstall/
activation, all 154 installed files exact, and 40 independent native/Azure observation
checks PASS. Runtime files are identical to the prior tested observation/contrast runtime;
the distributed maintenance documentation changed. The shared instance key was not rotated.

Attempt 01 stopped at the first sudo-protected backup command after sudo authorization
expired, before deactivation or code replacement. Its log and empty partial backup directory
are preserved; attempt 02 uses a fresh backup path after normal sudo reauthentication.

The final root-only evidence/design update is excluded by the package allowlist and must
retain this identical archive. Requirements R13/R15/R17/R18 are traced through the secured
fields, probes, CI workflows and linked maintenance guidance. This closes the bounded normal
rotation/matching-restore rehearsal; the fault and quarantine cases listed above remain open.

Native GLPI key generation writes the key before migrating database values. The normal
success and matching-restore rehearsals do not prove interrupted-rotation atomicity.
Mismatched/missing keys, partial import, migration retry, reconciliation and explicit
outbound quarantine remain required fault cases. Restoring an old ready operation cannot
prove that it did not commit remotely after backup. Keep outbound execution disabled
until an explicit recovery review resolves that interval.
