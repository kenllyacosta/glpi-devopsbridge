# Backup and recovery

Schema 0.1.8 stores native configuration, entity-scoped connections with encrypted
credentials, immutable work operations, encrypted node/template/root payloads, associations,
remote IDs, original/effective authorization revisions and encrypted manual observations.
Follow GLPI's
normal backup procedures even for plugin installation tests. Disable does not delete data.

Before migrations, back up the GLPI database, plugin version/configuration, and the
GLPI encryption key/configuration using separate access-controlled storage. Include
`glpicrypt.key` and the existing OAuth key pair (`oauth.pem` / `oauth.pub`) in the protected
configuration backup. A database
without its matching key is not a recoverable credential backup. Protect backup secrets
and never include them in a release archive, issue or CI artifact.

Restore into an isolated environment first. Disable workers and public hooks before restoring
to avoid replaying old operations. Restore matching database/key/plugin versions, run native
requirements and migration checks, verify decryption without printing secrets, and reconcile
remote IDs/correlations before re-enabling sends. A restored pending operation may already
have completed remotely; do not blindly replay it.

Quiesce outbound execution before taking a coordinated application backup. Reconcile the
post-backup remote-commit window before enabling any restored creation: a database snapshot
alone cannot prove that a previously ready operation did not later commit remotely. Keep
the restored environment isolated and outbound transfer disabled until that review finishes.
Do not claim unconditional exactly-once recovery after local intent/evidence loss.

Record RPO/RTO and retention per deployment. Rehearse install→backup→upgrade→restore→
reconciliation in VM and Docker. Logical database and matching storage-key rehearsals
passed in the VM and Docker for the exact revisions below. Full application recovery remains
an operator rehearsal: keep the restored instance isolated until identity, keys and the remote
commit interval are reconciled. Uninstall
never deletes Azure Work Items; removal of remote records is a separate authorized process.

## Storage-key maintenance and qualified scope

The pinned native `security:change_key` command changes GLPI's storage key and migrates
registered encrypted fields. DevOps Bridge registers connection credentials and node,
Task-template, canonical-root and observation payloads. Use a controlled maintenance window,
coordinated database/configuration backup, and temporary write access only to the intended
key file. Run the native command as the web-service account; restore restrictive ownership
and permissions immediately after maintenance, including on failure. Do not skip native
requirements: an isolated configuration also needs the existing OAuth pair.

Normal key rotation and matching database/key restoration passed independently on the
traditional VM and on native CI / MySQL / MariaDB Docker in both plugin locations. Evidence
and exact revisions are in the
[key-rotation report](https://github.com/kenllyacosta/glpi-devopsbridge/blob/main/KEY_ROTATION_QA.md).
The tests compare decrypted values without printing them, retain original approvals,
read the encrypted cache, verify changed ciphertexts and restore the original database/key.
MySQL may render an implied column charset explicitly after restore. The compare-only QA
tool expands only the documented utf8mb4/utf8mb4_unicode_ci redundancy; raw backups remain
unaltered and remain the restore input. All other schema, counters and row data still compare.

Credential-envelope changes invalidate the prior imported catalog and effective connection
authorization even if the provider secret is unchanged. Review/reimport metadata and use
explicit actor-owned authorization renewal before further approved sends. Rotation does
not enable transfers or grant a new actor access.

These rehearsals do not prove interrupted-rotation atomicity, missing/mismatched-key recovery,
partial import recovery or a complete production application restore. The native command
writes the new key before migrating database values. Keep a failed/restored environment
isolated and outbound execution disabled until the matching backup pair and post-backup
remote-commit interval have been reviewed. The release regression adds missing/truncated/mismatched-key claim rollback, explicit
quarantine and uncertain-result reconciliation using disposable native stores. See the exact
package acceptance report for observed results. These bounded cases do not guarantee native
core rotation atomicity under every possible power loss.

Include `glpi_plugin_devopsbridge_ticketdrafts` with the database and matching GLPI key.
Its payload is registered for native secured-field rotation. Restore generation/version values
as well as ciphertext; do not treat restored drafts as approved operations. Seven-day expiry
still applies after recovery. Never restore encrypted rows without the matching GLPI key.
