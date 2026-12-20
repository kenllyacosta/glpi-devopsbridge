# Native key rotation and matching recovery — in progress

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
Those new native rotation/recovery cells are **NOT RUN** at this report revision.
Source `42e1497` passed ten baseline CI jobs; that baseline did not run rotation automatically.

Native GLPI key generation writes the key before migrating database values. The normal
success and matching-restore rehearsals do not prove interrupted-rotation atomicity.
Mismatched/missing keys, partial import, migration retry, reconciliation and explicit
outbound quarantine remain required fault cases. Restoring an old ready operation cannot
prove that it did not commit remotely after backup. Keep outbound execution disabled
until an explicit recovery review resolves that interval.
