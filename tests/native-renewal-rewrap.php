<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Rewrap only the existing sandbox credential in memory; never export or print its value.
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Rights;

Session::checkRight('config', UPDATE);
Session::checkRight(Rights::CONFIGURE, READ);
if (getenv('DEVOPSBRIDGE_RENEWAL_REWRAP') !== 'YES'
    || (Config::getConfigurationValues('plugin:devopsbridge')['schema_version'] ?? '') !== '0.1.7') {
    throw new RuntimeException('Explicit disposable renewal test required');
}
$path = '/var/tmp/devopsbridge-qa-renewal-approved.json';
if (!is_file($path) || filesize($path) > 4096) {
    throw new RuntimeException('Protected renewal approval marker required');
}
$marker = json_decode(file_get_contents($path), true, 8, JSON_THROW_ON_ERROR);
if (($marker['ticket'] ?? 0) !== 6 || ($marker['parent'] ?? 0) !== 2338 || !is_int($marker['operation'] ?? null)) {
    throw new RuntimeException('Unexpected synthetic renewal case');
}
$connection = new ConnectionRecord();
if (!$connection->getFromDB(8) || $connection->fields['organization'] !== 'kacosta'
    || $connection->fields['project'] !== 'Aslan-Backlog-Central' || $connection->fields['auth_type'] !== 'pat') {
    throw new RuntimeException('Only the authorized PAT sandbox connection may be rewrapped');
}
$operation = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $marker['operation'],
    'tickets_id' => 6, 'connections_id' => 8, 'entities_id' => 0, 'users_id' => 9, 'kind' => 'append']])->current();
$nodes = array_values(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
    'WHERE' => ['operations_id' => $marker['operation']], 'ORDER' => ['sequence ASC']])));
$guard = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['tickets_id' => 6, 'connections_id' => 8, 'entities_id' => 0]])->current();
$metadata = $connection->cachedMetadata();
$proofPath = '/var/tmp/devopsbridge-qa-renewal-before.json';
if (file_exists($proofPath)) {
    throw new RuntimeException('Prior rewrap evidence exists; review before another stateful test');
}
if (!$operation || !$guard || !$metadata || count($nodes) !== 2 || $guard['state'] !== 'linked'
    || (int) $guard['roots_id'] !== (int) $operation['roots_id'] || (int) $operation['authorization_revision'] !== 1
    || !hash_equals($operation['authorization_fingerprint'], hash('sha256', $connection->fingerprint() . ':' . $metadata['snapshot']))
    || $nodes[0]['state'] !== 'completed' || (int) $nodes[0]['remote_id'] !== 2338 || (int) $nodes[0]['attempts'] !== 0
    || $nodes[1]['state'] !== 'ready' || (int) $nodes[1]['remote_id'] !== 0 || (int) $nodes[1]['attempts'] !== 0) {
    throw new RuntimeException('Unchanged approved synthetic append required; do not repeat a prior rewrap');
}
$key = new GLPIKey();
if ($key->get() === null) {
    throw new RuntimeException('GLPI encryption key required');
}
$fields = json_decode($key->decrypt($nodes[1]['payload']), true, 32, JSON_THROW_ON_ERROR);
if (($fields['System.Title'] ?? '') !== '[QA] Explicit authorization renewal child') {
    throw new RuntimeException('Unexpected approved synthetic fields');
}
$plain = $key->decrypt($connection->fields['credential']);
if (!$plain || hash_equals($plain, $connection->fields['credential'])) {
    throw new RuntimeException('Credential envelope could not be opened');
}
$cipher = $key->encrypt($plain);
if (!$cipher || hash_equals($plain, $cipher) || hash_equals($cipher, $connection->fields['credential'])) {
    throw new RuntimeException('Distinct encrypted envelope required');
}
unset($plain);
$DB->beginTransaction();
try {
    $DB->update(ConnectionRecord::getTable(), ['credential' => $cipher], ['id' => 8, 'credential' => $connection->fields['credential']]);
    if ($DB->getAffectedRows() !== 1) {
        throw new RuntimeException('Connection changed before rewrap');
    }
    if (Log::$use_queue || !Log::history(8, ConnectionRecord::class,
        [0, '', 'DevOps Bridge QA: sandbox credential envelope rewrapped for explicit authorization test'], '', Log::HISTORY_LOG_SIMPLE_MESSAGE)) {
        throw new RuntimeException('QA rewrap audit failed');
    }
    $DB->commit();
} catch (Throwable $error) {
    $DB->rollBack();
    throw $error;
}
$proof = ['operation_id' => (int) $operation['id'], 'original_fingerprint' => $operation['connection_fingerprint'],
    'intent_hash' => $operation['intent_hash'], 'nodes' => array_map(static fn(array $node): array => [
        'id' => (int) $node['id'], 'sequence' => (int) $node['sequence'], 'type' => $node['type'],
        'payload_hash' => hash('sha256', $node['payload']), 'correlation' => $node['correlation'],
    ], $nodes)];
$handle = fopen($proofPath, 'x');
if (!$handle) {
    throw new RuntimeException('Rewrap committed; preserve and review this operation before proceeding');
}
chmod($proofPath, 0600);
fwrite($handle, json_encode($proof, JSON_THROW_ON_ERROR) . "\n");
fclose($handle);
echo 'PASS: sandbox credential envelope rewrapped; plaintext unchanged, pending operation=' . (int) $operation['id'] . "; no Azure request.\n";
