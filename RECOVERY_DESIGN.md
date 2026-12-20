# Native key rotation and coordinated recovery qualification

Next acceptance increment. Traditional VM normal rotation and exact matching restoration
passed for source 42e1497; the integrated native CI/four Docker cells and final documented
archive passed at source 8150c96. See KEY_ROTATION_QA.md. Interrupted recovery and explicit
post-restore quarantine remain pending. Stable remains HOLD.

Verified pinned GLPI 12 source: `GLPIKey::getFields()`, `encrypt()`, `decrypt()`,
`generate()` and `Glpi\Console\Security\ChangekeyCommand` (`security:change_key`).
The command asks for confirmation and requires temporary write access to the configured
`glpicrypt.key`. The native implementation writes the new key before migrating database
values. A successful normal run does not prove crash-atomic recovery of the database/key pair.

The probe permits only the existing traditional-VM clone `devopsbridge_catalog_lifecycle`,
the disposable native CI database `devopsbridge_ci`, or the container database
`devopsbridge_container`, each bound to its exact known core/config/files paths,
GLPI 12.0.3 and an active candidate. It cannot run against `devopsbridge_lab`. It contains
no HTTP transport and never changes the key itself. Shell orchestration must independently
validate the same paths and database before invoking native maintenance commands.

## Proof and rehearsal sequence

1. Quiesce the isolated clone; verify that the main and clone key paths are distinct
   regular files and that the main key fingerprint remains unchanged throughout.
2. Save a private logical clone database dump, matching clone key, plugin archive and
   runtime manifest. Never upload database/key/proof files as CI or GitHub artifacts.
3. Seed only the reserved synthetic Task-template row if missing. Save a second matching
   clone database/key pair after seeding for the exact proof restoration, retaining the
   original pre-test pair for final cleanup. Require populated
   ciphertexts across connections, nodes, templates, canonical roots and observations,
   and verify all five native secured-field registrations.
4. Save normalized plaintext digests, per-row ciphertext digests, row counts and an
   immutable-operation/guard/history digest privately. Never print plaintext or keys.
5. Temporarily allow the native maintenance process to write only the clone key file;
   run `security:change_key --no-interaction`; restore restrictive ownership/mode in
   an unconditional cleanup path. A failure leaves the test HOLD and requires matching
   database/key recovery before any use of that clone.
6. A separate process proves that the key and every nonempty registered ciphertext
   changed while decrypted values, counts, original/effective approval evidence and
   all nonciphertext plugin fields stayed identical. Native encrypted-cache readers
   must still read the retained hierarchy. Credential-envelope changes must not silently
   renew existing approvals or turn on transfer/observation policies.
7. Restore the matching seeded pre-rotation clone database/key/archive into the same
   isolated boundary and run the proof's `restored` phase, which requires the original
   key, every ciphertext and normalized field, cache and prior catalog binding exactly.
   Restore the original pre-test pair for cleanup and compare canonical logical dumps.
   Keep the clone without outbound
   execution. Restoration never proves a post-backup remote operation did not commit.
8. Repeat in supported Docker database/location cells with an equivalent explicit
   isolated database/key guard before considering the complete recovery story accepted.

Interrupted rotation, missing/mismatched keys, partial database restore, safe migration
retry and durable post-restore outbound quarantine remain separate required fault cases.
The existing original/effective authorization renewal does not replace that quarantine.
