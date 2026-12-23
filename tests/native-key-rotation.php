<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Isolated storage proof only: no key changes, HTTP transport or main-lab database access.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true)) exit(2);
$configuration = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/config' : $root . '/tests/config';
$files = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/files' : $root . '/tests/files';
if (getenv('GLPI_CONFIG_DIR') !== $configuration || getenv('GLPI_VAR_DIR') !== $files) exit(2);
require $root . '/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
$expectedDatabase = $DB->dbdefault;
if (!in_array($expectedDatabase, ['devopsbridge_catalog_lifecycle', 'devopsbridge_ci', 'devopsbridge_container'], true)
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $expectedDatabase
    || (($root === '/var/www/glpi') !== ($expectedDatabase === 'devopsbridge_container'))
    || GLPI_VERSION !== '12.0.3' || realpath(GLPI_CONFIG_DIR) !== $configuration) {
    throw new RuntimeException('Explicit isolated database/configuration pair required');
}
$plugin = new Plugin();
if (!$plugin->getFromDBByCrit(['directory' => 'devopsbridge']) || (int) $plugin->fields['state'] !== Plugin::ACTIVATED) {
    throw new RuntimeException('Active candidate required for native secured-field hooks');
}
$mode = $argv[1] ?? '';
if (!in_array($mode, ['before', 'after', 'restored'], true)) throw new RuntimeException('Explicit proof phase required');
$key = new GLPIKey();
if ($key->get() === null) throw new RuntimeException('Readable native clone key required');
$fields = [
    'glpi_plugin_devopsbridge_connectionrecords' => 'credential',
    'glpi_plugin_devopsbridge_worknodes' => 'payload',
    'glpi_plugin_devopsbridge_tasktemplaterecords' => 'payload',
    'glpi_plugin_devopsbridge_remoteroots' => 'payload',
    'glpi_plugin_devopsbridge_observations' => 'payload',
    'glpi_plugin_devopsbridge_ticketdrafts' => 'payload',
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
if ($mode === 'before') {
    $draftTable = GlpiPlugin\Devopsbridge\Persistence\DraftSchema::TABLE;
    if (count($DB->request(['FROM' => $draftTable, 'WHERE' => ['id' => 900099]]))) throw new RuntimeException('Reserved rotation draft exists');
    $DB->insert($draftTable, ['id' => 900099, 'entities_id' => 0, 'connections_id' => 900099, 'tickets_id' => 900099,
        'users_id' => 1, 'project_guid' => '33333333-3333-4333-8333-333333333333',
        'connection_fingerprint' => str_repeat('0', 64), 'kind' => 'create',
        'payload' => $key->encrypt('[{"System.Title":"Synthetic private draft","System.Description":"Synthetic only"}]'),
        'generation' => str_repeat('a', 32), 'version' => 1, 'updated_at' => time()]);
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
// Storage fixture only: this does not substitute for tracked-session HTTP authorization tests.
$_SESSION['glpiID'] = 1;
$_SESSION['glpiactiveentities'] = [0];
$_SESSION['glpiactiveprofile']['interface'] = 'central';
$_SESSION['glpiactiveprofile'][GlpiPlugin\Devopsbridge\Rights::VIEW] = READ;
$connection = new GlpiPlugin\Devopsbridge\ConnectionRecord();
if (!$connection->getFromDB(900099) || $connection->fields['name'] !== 'Synthetic observation boundary fixture') {
    throw new RuntimeException('Expected synthetic observation credential');
}
$catalogValid = $connection->cachedMetadata() !== null;
if ($catalogValid !== ($mode !== 'after')) throw new RuntimeException('Rotation must invalidate prior credential-bound catalog approval');
$guard = $DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\LinkSchema::GUARDS,
    'WHERE' => ['connections_id' => 900099, 'tickets_id' => 901000, 'entities_id' => 0, 'state' => 'linked']])->current();
if (!$guard) throw new RuntimeException('Expected synthetic retained observation');
$scope = new GlpiPlugin\Devopsbridge\Persistence\WorkScope(0, 900099, 901000, 1,
    '33333333-3333-4333-8333-333333333333', str_repeat('0', 64));
$store = new GlpiPlugin\Devopsbridge\Persistence\NativeObservationStore($scope, static function () use ($DB, $expectedDatabase): void {
    if ($DB->dbdefault !== $expectedDatabase) throw new RuntimeException('Clone storage boundary');
});
$cache = $store->current((int) $guard['roots_id']);
if (!$cache || $cache['observation']->parent->id !== 600100) throw new RuntimeException('Native retained cache must remain readable');
$proof = ['key_fingerprint' => hash('sha256', $key->get()),
    'normalized_digest' => hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR)),
    'cache_digest' => hash('sha256', json_encode([$cache['observation']->data(), $cache['process']->data(),
        $cache['version'], $cache['checked_at']], JSON_THROW_ON_ERROR)),
    'ciphertexts' => $ciphertexts, 'counts' => $counts];
$proofFile = '/var/tmp/devopsbridge-native-key-rotation-v2-proof.json';
if ($mode === 'before') {
    if (file_exists($proofFile)) throw new RuntimeException('Preserve the original rotation proof');
    file_put_contents($proofFile, json_encode($proof, JSON_THROW_ON_ERROR), LOCK_EX);
    chmod($proofFile, 0600);
    echo "PASS: six populated secured-field groups and immutable data proof saved privately.\n";
    exit(0);
}
$previous = json_decode(file_get_contents($proofFile), true, 32, JSON_THROW_ON_ERROR);
if ($mode === 'restored') {
    if ($proof !== $previous) throw new RuntimeException('Matching database/key restoration must recover original ciphertexts and evidence exactly');
    echo "PASS: exact database/key/ciphertext/approval/cache restoration; original catalog valid; no remote calls.\n";
    exit(0);
}
if (hash_equals($previous['key_fingerprint'], $proof['key_fingerprint'])
    || !hash_equals($previous['normalized_digest'], $proof['normalized_digest'])
    || !hash_equals($previous['cache_digest'], $proof['cache_digest'])
    || $previous['counts'] !== $proof['counts']) throw new RuntimeException('Key rotation or plaintext/immutable evidence preservation failed');
$checks = 4;
foreach ($previous['ciphertexts'] as $table => $rows) {
    foreach ($rows as $id => $digest) {
        if (!isset($ciphertexts[$table][$id]) || hash_equals($digest, $ciphertexts[$table][$id])) {
            throw new RuntimeException('A registered populated ciphertext was not migrated');
        }
        ++$checks;
    }
}
echo "PASS: $checks native rotation preservation checks across all six plugin encrypted-field groups; no remote calls.\n";
