# Installation (development lab)

This scaffold is not qualified for production. Native installation, repeat installation,
disable/reactivation and uninstall/reinstall passed on a GLPI 12.0.3 VM; see
[the qualification report](VM_QA_REPORT.md). Use a fresh synthetic lab and back it up.

1. Install GLPI 12.0.3 or a subsequently qualified 12.0 patch in a conventional VM or container using its official instructions.
   Use 64-bit PHP 8.3–8.5, the GLPI mandatory extensions plus curl/mbstring,
   and MariaDB 10.11+ or MySQL 8.0+. Point the web server at GLPI's `public/` directory.
2. Copy the plugin source into `<GLPI>/plugins/devopsbridge` (exact lowercase folder).
   Do not copy ignored `.research/`, `.tools/`, `.git/`, local credentials or test output.
   Native GLPI plugin class loading handles the namespace; the scaffold has no runtime
   third-party packages to install. Composer autoloading is also declared for tooling.
3. Sign in as an authorized administrator. Open Setup → Plugins, locate DevOps Bridge,
   install and enable it. Read any compatibility errors; do not force bypass checks.
4. Open Setup → General and locate the DevOps Bridge tab, or use the plugin configuration
   shortcut. The form saves HTTP defaults with native controls and Save behavior.
   Use **Manage Azure DevOps connections** to create entity-scoped connections with
   encrypted Entra/PAT credentials. See CONFIGURATION.md. Real credentials require
   a trusted HTTPS deployment; the HTTP VM is for synthetic form qualification.
5. Disable the plugin and verify the local schema marker remains. Re-enable it.
6. Back up before uninstalling in a dedicated disposable lab. Verify the connection table,
   plugin schema marker and HTTP defaults are removed,
   GLPI data is intact and no remote calls are made. Reinstall to verify repeatability.

The current lifecycle writes `schema_version=0.1.2` in the native
`plugin:devopsbridge` config context and creates `glpi_plugin_devopsbridge_connectionrecords`
idempotently, adds metadata/type/transfer fields and initializes separate profile rights.
Saving the global form also stores the three HTTP defaults. Updates preserve
existing connections and credentials. Deactivation preserves data. Uninstall drops the plugin
connection table and removes its settings; no remote items are deleted. The earlier VM
report describes the previous scaffold, not acceptance of this new schema.

For the lifecycle function harness, set `GLPI_ROOT` to the disposable installation and
`DEVOPSBRIDGE_DISPOSABLE_LAB=YES`, then run `php tests/glpi-lifecycle.php` from a matching
CLI environment. It boots GLPI's `testing` environment and requires its dedicated, already
installed testing database (`tests/config` by default). This exercises lifecycle functions, not UI discovery/activation.
Do not point it at a production GLPI database.

VM and Docker are equal supported deployment targets of the design. No container-only
paths or assumptions may enter plugin application logic. Use TESTING.md for the required matrix.
