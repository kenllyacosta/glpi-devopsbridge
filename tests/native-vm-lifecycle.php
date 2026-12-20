<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Native integration probe restricted to the explicitly authorized disposable VM.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') {
    exit(2);
}
$root = '/var/www/devopsbridge-lab/glpi';
if (getenv('GLPI_ROOT') !== $root || !is_file($root . '/vendor/autoload.php')) {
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
global $DB;
foreach (['glpi_plugin_devopsbridge_workoperations', 'glpi_plugin_devopsbridge_worknodes',
    'glpi_plugin_devopsbridge_tasktemplaterecords'] as $table) {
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
} elseif (in_array($phase, ['fresh', 'seed', 'preserved'], true)) {
    if (($values['schema_version'] ?? null) !== '0.1.4') {
        throw new RuntimeException('Schema marker missing');
    }
    if ($phase === 'fresh') {
        $class = new ReflectionClass(GlpiPlugin\Devopsbridge\ConfigTab::class);
        if (realpath($class->getFileName()) !== $root . '/plugins/devopsbridge/src/ConfigTab.php') {
            throw new RuntimeException('Adapter was not loaded from installed candidate bytes');
        }
    }
    if ($phase === 'seed') {
        Config::setConfigurationValues('plugin:devopsbridge', [
            'connect_timeout' => 13, 'request_timeout' => 50, 'response_limit_kib' => 256,
        ]);
    }
    if ($phase === 'preserved') {
        foreach (['connect_timeout' => 13, 'request_timeout' => 50, 'response_limit_kib' => 256] as $key => $expected) {
            if ((int) ($values[$key] ?? 0) !== $expected) {
                throw new RuntimeException('Existing setting changed during lifecycle operation');
            }
        }
    }
} else {
    throw new RuntimeException('Unknown lifecycle phase');
}
echo "PASS: native GLPI 12.0.3 phase=$phase state=$expectedState\n";
