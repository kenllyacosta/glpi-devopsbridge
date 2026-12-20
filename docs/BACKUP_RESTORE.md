# Backup and recovery

Schema 0.1.3 stores native configuration, entity-scoped connections with encrypted
credentials, immutable work operations and encrypted node payloads/remote IDs. Follow GLPI's
normal backup procedures even for plugin installation tests. Disable does not delete data.

Before migrations, back up the GLPI database, plugin version/configuration, and the
GLPI encryption key/configuration using separate access-controlled storage. A database
without its matching key is not a recoverable credential backup. Protect backup secrets
and never include them in a release archive, issue or CI artifact.

Restore into an isolated environment first. Disable workers and public hooks before restoring
to avoid replaying old operations. Restore matching database/key/plugin versions, run native
requirements and migration checks, verify decryption without printing secrets, and reconcile
remote IDs/correlations before re-enabling sends. A restored pending operation may already
have completed remotely; do not blindly replay it.

Record RPO/RTO and retention per deployment. Rehearse install→backup→upgrade→restore→
reconciliation in VM and Docker. A logical database snapshot/restore with exact canonical
comparison passed in the VM; full application/key recovery and Docker rehearsal remain open. Uninstall
never deletes Azure Work Items; removal of remote records is a separate authorized process.
