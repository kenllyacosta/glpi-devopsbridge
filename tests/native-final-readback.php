<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Authenticated read-only version/state check of the explicitly authorized lab.
require __DIR__ . '/native-qa-bootstrap.php';
GlpiPlugin\Devopsbridge\ActorAccess::check();
$plugin = new Plugin();
if (!$plugin->getFromDBByCrit(['directory' => 'devopsbridge'])
    || $plugin->fields['version'] !== '1.0.0'
    || (int) $plugin->fields['state'] !== Plugin::ACTIVATED
    || plugin_version_devopsbridge()['version'] !== '1.0.0'
    || (Config::getConfigurationValues('plugin:devopsbridge')['schema_version'] ?? '') !== '0.1.8') {
    throw new RuntimeException('Final native version/state mismatch');
}
$accounts = [];
foreach ($DB->request(['SELECT' => ['name', 'is_active', 'is_deleted'], 'FROM' => 'glpi_users',
    'WHERE' => ['name' => ['glpi', 'normal', 'post-only', 'tech']]]) as $row) {
    $accounts[$row['name']] = (int) $row['is_active'] === 1 && (int) $row['is_deleted'] === 0;
}
if (($accounts['glpi'] ?? false) !== true
    || ($accounts['normal'] ?? false) || ($accounts['post-only'] ?? false) || ($accounts['tech'] ?? false)) {
    throw new RuntimeException('Authorized default-account states changed');
}
echo json_encode(['result' => 'PASS', 'plugin' => '1.0.0', 'schema' => '0.1.8', 'glpi' => GLPI_VERSION,
    'php' => PHP_VERSION, 'database' => $DB->getVersion(), 'active' => true,
    'authorized_default_account_states_preserved' => true, 'business_writes' => 0], JSON_THROW_ON_ERROR) . "\n";
