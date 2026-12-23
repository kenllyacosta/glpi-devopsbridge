<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Temporarily changes only a verified disposable clone key; always restores it; no provider calls.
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
// Storage-only synthetic fixture, not a substitute for real-session UI authorization.
$connection = new GlpiPlugin\Devopsbridge\ConnectionRecord();
if (!$connection->getFromDB(1) || $connection->fields['name'] !== 'Synthetic outbox boundary fixture') {
    throw new RuntimeException('Expected disposable outbox fixture');
}
$scope = new GlpiPlugin\Devopsbridge\Persistence\WorkScope(0, 1, 9901300, 1,
    '11111111-1111-4111-8111-111111111111', hash('sha256', $connection->fingerprint() . ':' . str_repeat('b', 64)));
$authorize = static function () use ($DB, $expectedDatabase): void {
    if ($DB->dbdefault !== $expectedDatabase) throw new RuntimeException('Clone boundary changed');
};
$store = new GlpiPlugin\Devopsbridge\Persistence\NativeWorkStore($scope, $authorize);
$approved = [['type' => 'User Story', 'fields' => ['System.Title' => 'Synthetic recovery key fixture',
    'System.Description' => '<p>Synthetic approved rich description.</p>']]];
ksort($approved[0]['fields']);
$operation = $store->enqueue($approved);
$tables = ['connectionrecords', 'workoperations', 'worknodes', 'tasktemplaterecords', 'remoteroots',
    'ticketguards', 'observations', 'observationhistories', 'ticketdrafts'];
$digest = static function () use ($DB, $tables): string {
    $rows = [];
    foreach ($tables as $table) $rows[$table] = iterator_to_array($DB->request([
        'FROM' => 'glpi_plugin_devopsbridge_' . $table, 'ORDER' => ['id ASC']]));
    return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
};
$before = $digest();
$keyPath = $configuration . '/glpicrypt.key';
if (is_link($keyPath) || !is_file($keyPath) || !is_writable($keyPath)) throw new RuntimeException('Private clone key required');
$original = file_get_contents($keyPath);
if (!is_string($original) || strlen($original) !== 32) throw new RuntimeException('Valid original clone key required');
$checks = 0;
$denied = static function (callable $call) use (&$checks): void {
    try { $call(); } catch (Throwable) { ++$checks; return; }
    throw new RuntimeException('Unsafe recovery unexpectedly succeeded');
};
try {
    foreach (['missing', 'truncated', 'mismatched'] as $mode) {
        if ($mode === 'missing') unlink($keyPath);
        else { file_put_contents($keyPath, $mode === 'truncated' ? 'bad-key' : random_bytes(32)); chmod($keyPath, 0600); }
        set_error_handler(static fn (int $type): bool => $type === E_USER_WARNING);
        try {
            $denied(static fn () => $store->claim($operation, str_repeat('a', 32), time()));
        } finally { restore_error_handler(); }
        if ($digest() !== $before) throw new RuntimeException('Failed key read changed lease/guard/payload/approval');
        ++$checks;
        file_put_contents($keyPath, $original); chmod($keyPath, 0600);
    }
    $quarantine = new GlpiPlugin\Devopsbridge\Persistence\NativeWorkStore($scope,
        static function (): void { throw new RuntimeException('Restored environment quarantined'); });
    $denied(static fn () => $quarantine->claim($operation, str_repeat('b', 32), time()));
    if ($digest() !== $before) throw new RuntimeException('Quarantine changed retained work');
    ++$checks;
    $node = $store->claim($operation, str_repeat('c', 32), time());
    if ($node === null || $node->fields !== $approved[0]['fields']) throw new RuntimeException('Matching key did not restore original approved payload');
    ++$checks;
    $store->sending($node);
    $store->failed($node, 'synthetic_restore_uncertain', true);
    if ($store->claim($operation, str_repeat('d', 32), time()) !== null) throw new RuntimeException('Uncertain operation retried blindly');
    ++$checks;
    $reconciled = $store->claim($operation, str_repeat('e', 32), time(), true);
    if ($reconciled === null || $reconciled->state !== GlpiPlugin\Devopsbridge\Work\NodeState::RECONCILING) {
        throw new RuntimeException('Restored uncertain work did not require reconciliation');
    }
    ++$checks;
} finally {
    file_put_contents($keyPath, $original); chmod($keyPath, 0600);
    if (!hash_equals($original, file_get_contents($keyPath))) throw new RuntimeException('Original clone key not restored');
}
echo "PASS: $checks missing/truncated/mismatched-key, transactional rollback, quarantine and uncertain-restore checks; no provider capability.\n";
