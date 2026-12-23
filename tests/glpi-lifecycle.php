<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Run only inside a disposable, already installed GLPI 12 root.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') {
    exit(2);
}
$root = getenv('GLPI_ROOT');
if (!$root || !is_file($root . '/vendor/autoload.php')) {
    exit(2);
}
require $root . '/vendor/autoload.php';
// Native configuration/variable-directory overrides isolate the clone without
// depending on development-only controllers omitted from GLPI release archives.
if (getenv('GLPI_CONFIG_DIR') !== $root . '/tests/config' || getenv('GLPI_VAR_DIR') !== $root . '/tests/files') {
    throw new RuntimeException('Explicit isolated native configuration paths are required');
}
global $kernel;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if (!is_file(GLPI_CONFIG_DIR . '/config_db.php') || Update::isUpdateMandatory()) {
    throw new RuntimeException('An installed, up-to-date GLPI testing database is required');
}
global $DB;
$expectedDatabase = getenv('DEVOPSBRIDGE_TEST_DATABASE');
if (!$expectedDatabase || !str_starts_with($expectedDatabase, 'devopsbridge_')
    || $expectedDatabase === 'devopsbridge_lab' || $DB->dbdefault !== $expectedDatabase) {
    throw new RuntimeException('Explicit isolated testing database binding is required');
}
$pluginRoot = Plugin::getPhpDir('devopsbridge');
if (!$pluginRoot) {
    throw new RuntimeException('Installed candidate is required');
}
require_once $pluginRoot . '/setup.php';
require_once $pluginRoot . '/hook.php';
if (!plugin_devopsbridge_check_prerequisites()) {
    throw new RuntimeException('Prerequisites failed');
}
$before = $DB->tableExists('glpi_plugin_devopsbridge_connectionrecords', false)
    ? array_column(iterator_to_array($DB->request(['FROM' => 'glpi_plugin_devopsbridge_connectionrecords'])), 'credential', 'id') : [];
$coreUsers = countElementsInTable(User::getTable());
$outboxBefore = $DB->tableExists(GlpiPlugin\Devopsbridge\Persistence\WorkSchema::NODES, false)
    ? iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\WorkSchema::NODES, 'ORDER' => ['id ASC']])) : [];
$templatesBefore = $DB->tableExists(GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::TABLE, false)
    ? iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::TABLE, 'ORDER' => ['id ASC']])) : [];
for ($iteration = 0; $iteration < 2; ++$iteration) {
    if (!plugin_devopsbridge_install()) {
        throw new RuntimeException('Install failed');
    }
    if ($iteration === 0 && $templatesBefore === []) {
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('Native key required for lifecycle preservation fixture');
        }
        $DB->insert(GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::TABLE, [
            'entities_id' => 0, 'connections_id' => 1, 'name' => 'Synthetic lifecycle template',
            'project_guid' => '11111111-1111-4111-8111-111111111111', 'child_type' => 'Task',
            'payload' => $key->encrypt('[{"System.Title":"Synthetic lifecycle Task"}]'),
            'version' => 7, 'users_id' => 1, 'updated_at' => time(),
        ]);
        $templatesBefore = iterator_to_array($DB->request([
            'FROM' => GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::TABLE, 'ORDER' => ['id ASC'],
        ]));
    }
}
$after = array_column(iterator_to_array($DB->request(['FROM' => 'glpi_plugin_devopsbridge_connectionrecords'])), 'credential', 'id');
$outboxAfter = iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\WorkSchema::NODES, 'ORDER' => ['id ASC']]));
$templatesAfter = iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::TABLE, 'ORDER' => ['id ASC']]));
if ($templatesBefore !== [] && $templatesBefore !== $templatesAfter) {
    throw new RuntimeException('Repeat install changed encrypted templates or their versions');
}
if ($outboxBefore !== [] && $outboxBefore !== $outboxAfter) {
    throw new RuntimeException('Repeat install changed durable work item state');
}
foreach ($before as $key => $credential) {
    if (($after[$key] ?? null) !== $credential) {
        throw new RuntimeException('Upgrade changed an existing encrypted credential');
    }
}
$values = Config::getConfigurationValues('plugin:devopsbridge');
if (($values['schema_version'] ?? null) !== '0.1.10') {
    throw new RuntimeException('Schema marker missing');
}
global $DB;
if (!$DB->tableExists('glpi_plugin_devopsbridge_connectionrecords', false)) {
    throw new RuntimeException('Connection table missing');
}
if (!plugin_devopsbridge_uninstall()) {
    throw new RuntimeException('Uninstall failed');
}
if (array_key_exists('schema_version', Config::getConfigurationValues('plugin:devopsbridge'))) {
    throw new RuntimeException('Schema marker remains');
}
if ($DB->tableExists('glpi_plugin_devopsbridge_connectionrecords', false)) {
    throw new RuntimeException('Connection table remains after uninstall');
}
foreach ([GlpiPlugin\Devopsbridge\Persistence\WorkSchema::NODES, GlpiPlugin\Devopsbridge\Persistence\WorkSchema::OPERATIONS,
    GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::TABLE,
    GlpiPlugin\Devopsbridge\Persistence\LinkSchema::ROOTS,
    GlpiPlugin\Devopsbridge\Persistence\LinkSchema::GUARDS,
    GlpiPlugin\Devopsbridge\Persistence\ObservationSchema::SNAPSHOTS,
    GlpiPlugin\Devopsbridge\Persistence\ObservationSchema::HISTORY] as $table) {
    if ($DB->tableExists($table, false)) {
        throw new RuntimeException('Plugin outbox table remains after uninstall');
    }
}
if (!plugin_devopsbridge_install() || countElementsInTable(User::getTable()) !== $coreUsers) {
    throw new RuntimeException('Reinstall failed or affected native users');
}
if (countElementsInTable('glpi_plugin_devopsbridge_connectionrecords') !== 0) {
    throw new RuntimeException('Fresh reinstall retained removed connections');
}
echo "PASS: lifecycle functions in disposable GLPI (UI activation still requires E2E).\n";
