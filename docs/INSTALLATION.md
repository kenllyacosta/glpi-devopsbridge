# Installation

Verify version 1.0.0 against its official release checksum and acceptance report before use.
Local unapproved QA candidates are not published releases. Native installation, repeat installation,
disable/reactivation and uninstall/reinstall passed on a GLPI 12.0.3 VM; see
[the qualification report](VM_QA_REPORT.md). Use a fresh synthetic lab and back it up.

1. Install the explicitly supported GLPI 12.0.3 patch in a conventional VM or container using its official instructions.
   Use 64-bit PHP 8.3–8.5, the GLPI mandatory extensions plus curl/mbstring,
   and MariaDB 10.11+ or MySQL 8.0+. Point the web server at GLPI's `public/` directory.
2. Extract the verified distribution into `<GLPI>/plugins/devopsbridge` (exact lowercase folder).
   Do not copy ignored `.research/`, `.tools/`, `.git/`, local credentials or test output.
   Native GLPI plugin class loading handles the namespace; the package has no runtime
   third-party packages to install. Composer autoloading is also declared for tooling.
3. Sign in as an authorized administrator. Open Setup → Plugins, locate DevOps Bridge,
   install and enable it. Read any compatibility errors; do not force bypass checks.
4. Open Setup → General and locate the DevOps Bridge tab, or use the plugin configuration
   shortcut. The form saves HTTP defaults with native controls and Save behavior.
   Use **Manage Azure DevOps connections** to create entity-scoped connections with
   encrypted Entra/PAT credentials. See CONFIGURATION.md. Real credentials require
   a trusted HTTPS deployment; the HTTP VM is for synthetic form qualification.
5. Disable the plugin and verify the local schema marker remains. Re-enable it.
6. Back up before uninstalling in a dedicated disposable lab. Verify the connection/outbox tables,
   plugin schema marker and HTTP defaults are removed,
   GLPI data is intact and no remote calls are made. Reinstall to verify repeatability.

The current lifecycle writes `schema_version=0.1.8` in the native
`plugin:devopsbridge` config context and creates `glpi_plugin_devopsbridge_connectionrecords`
idempotently, adds metadata/type/transfer fields, initializes separate profile rights and
creates `workoperations`/`worknodes` for encrypted approved operations.
Saving the global form also stores the three HTTP defaults. Updates preserve
existing connections and credentials. Deactivation preserves data. Uninstall drops the plugin
connection/outbox tables and removes its settings; no remote items are deleted. The earlier VM
report describes the previous scaffold, not acceptance of this new schema.

For the lifecycle function harness, set `GLPI_ROOT` to the disposable installation and
`DEVOPSBRIDGE_DISPOSABLE_LAB=YES`, then run `php tests/glpi-lifecycle.php` from a matching
CLI environment. It boots GLPI's normal kernel with explicit `GLPI_CONFIG_DIR=<root>/tests/config`
and `GLPI_VAR_DIR=<root>/tests/files` overrides and a dedicated, already installed database
bound by `DEVOPSBRIDGE_TEST_DATABASE`. It rejects the main lab database. The release archive's
development-only testing controllers are not required. This tests lifecycle functions, not UI activation.
Do not point it at a production GLPI database.

For an authorized development refresh with the same version, use the native CLI
`php bin/console plugin:install devopsbridge --force --username=<administrator>` followed by
`php bin/console plugin:activate devopsbridge`. Installation invalidates compiled Twig using
GLPI's native CacheManager, because reproducible archives have fixed file timestamps.
Simply copying files over an active development version does not run installation hooks.
The native `php bin/console cache:clear` command is available when diagnosing stale templates.

Replace the whole plugin code directory during an update; do not merge an archive into an
old directory, because removed PHP files would remain installed. Back up first, deactivate
the plugin, stage and verify the new directory, retain the old code outside the web/plugin
directories, replace it, then run native installation/activation. Plugin data belongs in
GLPI's database/native data directories and must not be kept as custom files inside plugin code.
The developer checkout includes a read-only verifier (Python 3.11+):
`python3 tools/verify-installed.py /path/to/plugins/devopsbridge /path/to/candidate.tar.gz`.
It compares all installed files and bytes against the candidate and rejects extra files,
missing files, changes and symbolic links. It never repairs or extracts files.

VM and Docker are equal supported deployment targets of the design. No container-only
paths or assumptions may enter plugin application logic. Use TESTING.md for the required matrix.
