<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Future recovery increment: proof-only, no key changes and no HTTP transport.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = '/var/www/devopsbridge-lab/glpi';
if (getenv('GLPI_ROOT') !== $root || getenv('GLPI_CONFIG_DIR') !== $root . '/tests/config'
    || getenv('GLPI_VAR_DIR') !== $root . '/tests/files'
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== 'devopsbridge_catalog_lifecycle') exit(2);
require $root . '/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if ($DB->dbdefault !== 'devopsbridge_catalog_lifecycle' || GLPI_VERSION !== '12.0.3'
    || realpath(GLPI_CONFIG_DIR) !== $root . '/tests/config') throw new RuntimeException('Isolated clone required');
$plugin = new Plugin();
if (!$plugin->getFromDBByCrit(['directory' => 'devopsbridge']) || (int) $plugin->fields['state'] !== Plugin::ACTIVATED) {
    throw new RuntimeException('Active candidate required for native secured-field hooks');
}
$mode = $argv[1] ?? '';
if (!in_array($mode, ['before', 'after'], true)) throw new RuntimeException('Explicit proof phase required');
$key = new GLPIKey();
if ($key->get() === null) throw new RuntimeException('Readable native clone key required');
$fields = [
    'glpi_plugin_devopsbridge_connectionrecords' => 'credential',
    'glpi_plugin_devopsbridge_worknodes' => 'payload',
    'glpi_plugin_devopsbridge_tasktemplaterecords' => 'payload',
    'glpi_plugin_devopsbridge_remoteroots' => 'payload',
    'glpi_plugin_devopsbridge_observations' => 'payload',
];
foreach ($fields as $table => $column) {
    if (!in_array($table . '.' . $column, $key->getFields(), true)) throw new RuntimeException('Missing native secured-field registration');
}
$templateTable = 'glpi_plugin_devopsbridge_tasktemplaterecords';
if ($mode === 'before') {
    $existing = $DB->request(['FROM' => $templateTable, 'WHERE' => ['id' => 900099]])->current();
    if ($existing && $existing['name'] !== 'Synthetic native key rotation template') throw new RuntimeException('Unrelated template fixture');
    if (!$existing) $DB->insert($templateTable, ['id' => 900099, 'entities_id' => 0, 'connections_id' => 900099,
        'name' => 'Synthetic native key rotation template', 'project_guid' => '33333333-3333-4333-8333-333333333333',
        'child_type' => 'Task', 'payload' => $key->encrypt('[{"System.Title":"Synthetic rotation Task"}]'),
        'version' => 1, 'users_id' => 1, 'updated_at' => time()]);
}
$normalized = [];
$ciphertexts = [];
$counts = [];
foreach ($fields as $table => $column) {
    $normalized[$table] = [];
    $ciphertexts[$table] = [];
    foreach ($DB->request(['FROM' => $table, 'ORDER' => ['id ASC']]) as $row) {
        $cipher = $row[$column];
        if (is_string($cipher) && $cipher !== '') {
            $plain = $key->decrypt($cipher);
            if (!is_string($plain) || hash_equals($cipher, $plain)) throw new RuntimeException('Unreadable synthetic encrypted fixture');
            $ciphertexts[$table][(string) $row['id']] = hash('sha256', $cipher);
            $row[$column] = ['plaintext_digest' => hash('sha256', $plain)];
            unset($plain);
        }
        $normalized[$table][] = $row;
    }
    $counts[$table] = count($ciphertexts[$table]);
    if ($counts[$table] < 1) throw new RuntimeException('Every plugin encrypted field requires a populated fixture');
}
foreach (['glpi_plugin_devopsbridge_workoperations', 'glpi_plugin_devopsbridge_ticketguards',
    'glpi_plugin_devopsbridge_observationhistories'] as $table) {
    $normalized[$table] = iterator_to_array($DB->request(['FROM' => $table, 'ORDER' => ['id ASC']]));
}
$proof = ['key_fingerprint' => hash('sha256', $key->get()),
    'normalized_digest' => hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR)),
    'ciphertexts' => $ciphertexts, 'counts' => $counts];
$proofFile = '/var/tmp/devopsbridge-native-key-rotation-proof.json';
if ($mode === 'before') {
    if (file_exists($proofFile)) throw new RuntimeException('Preserve the original rotation proof');
    file_put_contents($proofFile, json_encode($proof, JSON_THROW_ON_ERROR), LOCK_EX);
    chmod($proofFile, 0600);
    echo "PASS: five populated secured-field groups and immutable data proof saved privately.\n";
    exit(0);
}
$previous = json_decode(file_get_contents($proofFile), true, 32, JSON_THROW_ON_ERROR);
if (hash_equals($previous['key_fingerprint'], $proof['key_fingerprint'])
    || !hash_equals($previous['normalized_digest'], $proof['normalized_digest'])
    || $previous['counts'] !== $proof['counts']) throw new RuntimeException('Key rotation or plaintext/immutable evidence preservation failed');
$checks = 3;
foreach ($previous['ciphertexts'] as $table => $rows) {
    foreach ($rows as $id => $digest) {
        if (!isset($ciphertexts[$table][$id]) || hash_equals($digest, $ciphertexts[$table][$id])) {
            throw new RuntimeException('A registered populated ciphertext was not migrated');
        }
        ++$checks;
    }
}
echo "PASS: $checks native rotation preservation checks across all five plugin encrypted-field groups; no remote calls.\n";
