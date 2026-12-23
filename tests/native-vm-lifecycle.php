<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Native integration probe restricted to explicitly bound disposable VM/container roots.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') {
    exit(2);
}
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true) || !is_file($root . '/vendor/autoload.php')) {
    exit(2);
}
require $root . '/vendor/autoload.php';
global $kernel;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if (GLPI_VERSION !== '12.0.3') {
    throw new RuntimeException('Unexpected native core revision');
}
$phase = $argv[1] ?? '';
$expectedState = $argv[2] ?? '';
$states = ['active' => Plugin::ACTIVATED, 'inactive' => Plugin::NOTACTIVATED, 'uninstalled' => Plugin::NOTINSTALLED];
$plugin = new Plugin();
if (!isset($states[$expectedState]) || !$plugin->getFromDBByCrit(['directory' => 'devopsbridge'])
    || (int) $plugin->fields['state'] !== $states[$expectedState]) {
    throw new RuntimeException('Unexpected native plugin state');
}
$values = Config::getConfigurationValues('plugin:devopsbridge');
$metadataTask = new CronTask();
if ($metadataTask->getFromDBbyName(GlpiPlugin\Devopsbridge\MetadataRefresh::class, 'RefreshMetadata') !== ($phase !== 'removed')) {
    throw new RuntimeException('Unexpected metadata automatic-action lifecycle state');
}
global $DB;
if ($root === '/var/www/glpi') {
    if ($DB->dbdefault !== 'devopsbridge_container' || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault) {
        throw new RuntimeException('Explicit disposable container database required');
    }
} elseif (!in_array($DB->dbdefault, ['devopsbridge_lab', 'devopsbridge_catalog_lifecycle', 'devopsbridge_ci'], true)) {
    throw new RuntimeException('Unexpected disposable VM database');
}
foreach (['glpi_plugin_devopsbridge_workoperations', 'glpi_plugin_devopsbridge_worknodes',
    'glpi_plugin_devopsbridge_tasktemplaterecords', 'glpi_plugin_devopsbridge_remoteroots',
    'glpi_plugin_devopsbridge_ticketguards', 'glpi_plugin_devopsbridge_observations',
    'glpi_plugin_devopsbridge_observationhistories', 'glpi_plugin_devopsbridge_ticketdrafts'] as $table) {
    if ($DB->tableExists($table, false) !== ($phase !== 'removed')) {
        throw new RuntimeException('Unexpected outbox table lifecycle state');
    }
}
if ($phase === 'removed') {
    foreach (['schema_version', 'connect_timeout', 'request_timeout', 'response_limit_kib'] as $key) {
        if (array_key_exists($key, $values)) {
            throw new RuntimeException('Plugin setting remains after uninstall');
        }
    }
    Config::deleteConfigurationValues('devopsbridge_qa', ['template_hash', 'draft_hash']);
} elseif (in_array($phase, ['fresh', 'seed', 'preserved'], true)) {
    if (($values['schema_version'] ?? null) !== '0.1.10') {
        throw new RuntimeException('Schema marker missing');
    }
    if ($phase === 'fresh') {
        $class = new ReflectionClass(GlpiPlugin\Devopsbridge\ConfigTab::class);
        if (realpath($class->getFileName()) !== realpath(Plugin::getPhpDir('devopsbridge') . '/src/ConfigTab.php')) {
            throw new RuntimeException('Adapter was not loaded from installed candidate bytes');
        }
    }
    if ($phase === 'seed') {
        Config::setConfigurationValues('plugin:devopsbridge', [
            'connect_timeout' => 13, 'request_timeout' => 50, 'response_limit_kib' => 256,
        ]);
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('Native key required for preservation fixture');
        }
        $cipher = $key->encrypt('[{"System.Title":"Synthetic native lifecycle Task"}]');
        $DB->insert('glpi_plugin_devopsbridge_tasktemplaterecords', [
            'entities_id' => 0, 'connections_id' => 1, 'name' => 'Synthetic native lifecycle template',
            'project_guid' => '11111111-1111-4111-8111-111111111111', 'child_type' => 'Task',
            'payload' => $cipher, 'version' => 7, 'users_id' => 1, 'updated_at' => time(),
        ]);
        Config::setConfigurationValues('devopsbridge_qa', ['template_hash' => hash('sha256', $cipher)]);
        $draftCipher = $key->encrypt('[{"System.Title":"Synthetic lifecycle draft"}]');
        $DB->insert('glpi_plugin_devopsbridge_ticketdrafts', ['entities_id' => 0, 'connections_id' => 1,
            'tickets_id' => 99000001, 'users_id' => 1, 'project_guid' => '11111111-1111-4111-8111-111111111111',
            'connection_fingerprint' => str_repeat('a', 64), 'kind' => 'create', 'payload' => $draftCipher,
            'generation' => str_repeat('d', 32), 'version' => 7, 'updated_at' => time()]);
        Config::setConfigurationValues('devopsbridge_qa', ['draft_hash' => hash('sha256', $draftCipher)]);
    }
    if ($phase === 'preserved') {
        foreach (['connect_timeout' => 13, 'request_timeout' => 50, 'response_limit_kib' => 256] as $key => $expected) {
            if ((int) ($values[$key] ?? 0) !== $expected) {
                throw new RuntimeException('Existing setting changed during lifecycle operation');
            }
        }
        $retainedDraft = $DB->request(['FROM' => 'glpi_plugin_devopsbridge_ticketdrafts',
            'WHERE' => ['tickets_id' => 99000001, 'users_id' => 1, 'connections_id' => 1]])->current();
        if (!$retainedDraft || (int) $retainedDraft['version'] !== 7
            || !hash_equals(Config::getConfigurationValues('devopsbridge_qa')['draft_hash'] ?? '', hash('sha256', $retainedDraft['payload']))) {
            throw new RuntimeException('Encrypted draft changed during lifecycle operation');
        }
        // Disabled plugins correctly have no class autoloader. Check the verified table directly through native DB APIs.
        $template = $DB->request(['FROM' => 'glpi_plugin_devopsbridge_tasktemplaterecords',
            'WHERE' => ['name' => 'Synthetic native lifecycle template']])->current();
        $qaValues = Config::getConfigurationValues('devopsbridge_qa');
        if (!$template || (int) $template['version'] !== 7
            || !hash_equals($qaValues['template_hash'] ?? '', hash('sha256', $template['payload']))) {
            throw new RuntimeException('Encrypted template/version changed during lifecycle operation');
        }
    }
} else {
    throw new RuntimeException('Unknown lifecycle phase');
}
echo "PASS: native GLPI 12.0.3 PHP=" . PHP_VERSION . " DB=" . $DB->getVersion() . " phase=$phase state=$expectedState\n";
