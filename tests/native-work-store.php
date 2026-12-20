<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Destructive synthetic fixtures, explicitly confined to the disposable clone.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') {
    exit(2);
}
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true)) {
    exit(2);
}
$qaConfig = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/config' : $root . '/tests/config';
$qaFiles = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/files' : $root . '/tests/files';
if (getenv('GLPI_CONFIG_DIR') !== $qaConfig || getenv('GLPI_VAR_DIR') !== $qaFiles) {
    exit(2);
}
require $root . '/vendor/autoload.php';
global $kernel;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
global $DB;
if (!in_array($DB->dbdefault, ['devopsbridge_catalog_lifecycle', 'devopsbridge_ci', 'devopsbridge_container'], true)
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault) {
    throw new RuntimeException('Explicit disposable database binding required');
}
if (($root === '/var/www/glpi') !== ($DB->dbdefault === 'devopsbridge_container')) {
    throw new RuntimeException('Container/root database binding mismatch');
}
$pluginRoot = Plugin::getPhpDir('devopsbridge');
require_once $pluginRoot . '/setup.php';
require_once $pluginRoot . '/hook.php';

use GlpiPlugin\Devopsbridge\Persistence\NativeWorkStore;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use GlpiPlugin\Devopsbridge\Work\LeaseLostException;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

// Separate PHP processes exercise real database contention, not mocked races.
$mode = $argv[1] ?? '';
if ($mode === '--enqueue' || str_starts_with($mode, '--claim=')) {
    $raceStore = new NativeWorkStore(new WorkScope(0, 1, 900003, 1,
        '11111111-1111-4111-8111-111111111111', str_repeat('a', 64)), static function (): void {});
    $result = $mode === '--enqueue'
        ? $raceStore->enqueue([['type' => 'User Story', 'fields' => ['System.Title' => 'Synthetic concurrent intent']]])
        : $raceStore->claim((int) substr($mode, 8), bin2hex(random_bytes(16)), time())?->id;
    echo json_encode($result);
    exit(0);
}

$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException($label);
    }
};
$denied = static function (callable $action) use ($check): void {
    try {
        $action();
    } catch (RuntimeException) {
        $check(true, 'Denied');
        return;
    }
    $check(false, 'Expected denial');
};
WorkSchema::install();
$key = new GLPIKey();
if ($key->get() === null) {
    throw new RuntimeException('A separate disposable encryption key must be provisioned first');
}
$check(in_array(WorkSchema::NODES . '.payload', $key->getFields(), true), 'Outbox payload participates in native key rotation');
$check(realpath((new ReflectionClass(NativeWorkStore::class))->getFileName()) === $pluginRoot . '/src/Persistence/NativeWorkStore.php',
    'Native checks execute the installed candidate implementation');
$DB->delete(WorkSchema::NODES, ['id' => ['>', 0]]);
$DB->delete(WorkSchema::OPERATIONS, ['id' => ['>', 0]]);
$allowed = true;
$authorize = static function () use (&$allowed): void {
    if (!$allowed) {
        throw new RuntimeException('Synthetic authorization denied');
    }
};
$scope = new WorkScope(0, 1, 900001, 1, '11111111-1111-4111-8111-111111111111', str_repeat('a', 64));
$store = new NativeWorkStore($scope, $authorize);
$approved = [['type' => 'User Story', 'fields' => ['System.Title' => 'SYNTHETIC PRIVATE PAYLOAD']],
    ['type' => 'Task', 'fields' => ['System.Title' => 'Synthetic child']]];
$operation = $store->enqueue($approved);
$check($store->enqueue($approved) === $operation, 'Repeated intent resolves to same operation');
$check(count($DB->request(['FROM' => WorkSchema::NODES])) === 2, 'Double click does not duplicate nodes');
$different = $approved;
$different[0]['fields']['System.Title'] = 'Changed intent';
$denied(static fn() => $store->enqueue($different));
$cipherRows = iterator_to_array($DB->request(['FROM' => WorkSchema::NODES]));
$check(!str_contains(json_encode($cipherRows), 'SYNTHETIC PRIVATE PAYLOAD'), 'Database contains ciphertext only');
$node = $store->claim($operation, str_repeat('1', 32), time());
$check($node !== null && $node->sequence === 0 && $node->fields === $approved[0]['fields'], 'Native claim decrypts approved parent');
$check($store->claim($operation, str_repeat('2', 32), time()) === null, 'Competing worker cannot claim parent or premature child');
$store->sending($node);
$DB->update(WorkSchema::NODES, ['lease_until' => time() - 1], ['id' => $node->id]);
$check($store->claim($operation, str_repeat('2', 32), time()) === null, 'Expired sending lease is recovered without claim');
$row = $DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $node->id]])->current();
$check($row['state'] === 'uncertain', 'Expired POST is never made ready');
$denied(static fn() => $store->created($node, new CreatedWorkItem(100, 1)));
$check($store->claim($operation, str_repeat('3', 32), time()) === null, 'Normal worker cannot resend uncertain node');
$reconciled = $store->claim($operation, str_repeat('4', 32), time(), true);
$check($reconciled !== null && $reconciled->fence > $node->fence, 'Reconciliation acquires a new fencing generation');
$store->created($reconciled, new CreatedWorkItem(100, 1));
$store->complete($reconciled, new RemoteWorkItem(100, 1, 'User Story', [], [], [$reconciled->correlation]));
$child = $store->claim($operation, str_repeat('5', 32), time());
$check($child !== null && $child->parentId === 100, 'Child receives only verified durable parent ID');
$allowed = false;
$denied(static fn() => $store->sending($child));
$allowed = true;
$store->sending($child);
$allowed = false;
$store->created($child, new CreatedWorkItem(101, 1));
$check($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $child->id]])->current()['remote_id'] === 101,
    'Outcome ID is retained after authorization revocation during POST');
$store->failed($child, 'verifying_failed', true);
$denied(static fn() => $store->claim($operation, str_repeat('6', 32), time(), true));
$allowed = true;
$foreign = new NativeWorkStore(new WorkScope(1, 1, 900001, 1, $scope->projectGuid, $scope->connectionFingerprint), $authorize);
$denied(static fn() => $foreign->claim($operation, str_repeat('7', 32), time(), true));
$denied(static fn() => $foreign->enqueue($approved));
$check(count($DB->request(['FROM' => WorkSchema::OPERATIONS])) === 1, 'Conflicting entity cannot replace or duplicate operation');

$parallel = static function (string $argument) use ($check): array {
    $running = [];
    for ($i = 0; $i < 2; ++$i) {
        $process = proc_open([PHP_BINARY, __FILE__, $argument], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start isolated contender');
        }
        fclose($pipes[0]);
        $running[] = [$process, $pipes];
    }
    $results = [];
    foreach ($running as [$process, $pipes]) {
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $check(proc_close($process) === 0 && $error === '', 'Native contender exits cleanly');
        $results[] = json_decode($output, true, 32, JSON_THROW_ON_ERROR);
    }
    return $results;
};
$race = $parallel('--enqueue');
$check(is_int($race[0]) && $race[0] === $race[1], 'Concurrent enqueue yields exactly one durable intent');
$check(count($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $race[0]]])) === 1,
    'Concurrent enqueue creates exactly one parent node');
$claims = $parallel('--claim=' . $race[0]);
$check(count(array_filter($claims, 'is_int')) === 1 && count(array_filter($claims, 'is_null')) === 1,
    'Exactly one independent process wins the fenced claim');

$approvedStore = new NativeWorkStore(new WorkScope(0, 1, 900005, 1, $scope->projectGuid, $scope->connectionFingerprint), $authorize);
$marker = 'DBRIDGE-' . str_repeat('e', 32);
$approvedPlan = [['type' => 'User Story', 'fields' => ['System.Title' => 'Synthetic approved marker', 'System.Tags' => $marker],
    'correlation' => $marker]];
$approvedOperation = $approvedStore->enqueue($approvedPlan);
$check($approvedStore->enqueue($approvedPlan) === $approvedOperation, 'Approved preview remains idempotent');
$approvedNode = $approvedStore->claim($approvedOperation, str_repeat('a', 32), time());
$check($approvedNode->correlation === $marker && $approvedNode->fields['System.Tags'] === $marker,
    'Exact preview correlation survives encryption and durable claim');
$DB->update(WorkSchema::NODES, ['lease_until' => time() - 1], ['id' => $approvedNode->id]);
$check($approvedStore->claim($approvedOperation, str_repeat('b', 32), time()) === null, 'Expired validation recovered separately');
$newNode = $approvedStore->claim($approvedOperation, str_repeat('c', 32), time());
$check($newNode !== null && $newNode->fence > $approvedNode->fence, 'Pre-send expiration can be reclaimed with a new fence');
$denied(static fn() => $approvedStore->sending($approvedNode));
$approvedStore->sending($newNode);
$check($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $newNode->id]])->current()['state'] === 'sending',
    'Only the new lease owner can mark sending');

// Explicit retry preserves the approved child, its correlation, and the verified parent.
$recoveryStore = new NativeWorkStore(new WorkScope(0, 1, 900006, 1, $scope->projectGuid, $scope->connectionFingerprint), $authorize);
$recoveryOperation = $recoveryStore->enqueue($approved);
$historyBeforeRetry = count($DB->request(['FROM' => 'glpi_logs', 'WHERE' => ['itemtype' => Ticket::class, 'items_id' => 900006]]));
$recoveryParent = $recoveryStore->claim($recoveryOperation, str_repeat('d', 32), time());
$recoveryStore->sending($recoveryParent);
$recoveryStore->created($recoveryParent, new CreatedWorkItem(200, 1));
$recoveryStore->complete($recoveryParent, new RemoteWorkItem(200, 1, 'User Story', [], [], [$recoveryParent->correlation]));
$rejectedChild = $recoveryStore->claim($recoveryOperation, str_repeat('e', 32), time());
$recoveryStore->failed($rejectedChild, 'validating_failed', false);
$rejectedRow = $DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $rejectedChild->id]])->current();
$allowed = false;
$denied(static fn() => $recoveryStore->retryRejected($recoveryOperation, $rejectedChild->id));
$allowed = true;
$denied(static fn() => $foreign->retryRejected($recoveryOperation, $rejectedChild->id));
$denied(static fn() => $recoveryStore->retryRejected($recoveryOperation, $recoveryParent->id));
$denied(static fn() => $recoveryStore->retryRejected($recoveryOperation, 0));
$denied(static fn() => $store->retryRejected($operation, $child->id));
$originalQueue = Log::$use_queue;
try {
    Log::$use_queue = true;
    $denied(static fn() => $recoveryStore->retryRejected($recoveryOperation, $rejectedChild->id));
} finally {
    Log::$use_queue = $originalQueue;
}
$check($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $rejectedChild->id]])->current() === $rejectedRow,
    'Retry audit failure rolls back state/fence and preserves encrypted intent');
$recoveryStore->retryRejected($recoveryOperation, $rejectedChild->id);
$ready = $DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $rejectedChild->id]])->current();
$check($ready['state'] === 'ready' && $ready['payload'] === $rejectedRow['payload']
    && $ready['correlation'] === $rejectedRow['correlation'] && $ready['attempts'] === $rejectedRow['attempts']
    && (int) $ready['fence'] > (int) $rejectedRow['fence'], 'Explicit retry preserves intent and advances fencing');
$denied(static fn() => $recoveryStore->retryRejected($recoveryOperation, $rejectedChild->id));
$retriedChild = $recoveryStore->claim($recoveryOperation, str_repeat('f', 32), time());
$check($retriedChild->parentId === 200 && $retriedChild->correlation === $rejectedChild->correlation
    && $retriedChild->fields === $rejectedChild->fields, 'Retried child uses the same parent and approved fields');
$recoveryStore->sending($retriedChild);
$recoveryStore->created($retriedChild, new CreatedWorkItem(201, 1));
$recoveryStore->complete($retriedChild, new RemoteWorkItem(201, 1, 'Task', [], [200], [$retriedChild->correlation]));
$check(count($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $recoveryOperation]])) === 2,
    'Retry creates no extra local parent or child node');
$parentAfterRetry = $DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $recoveryParent->id]])->current();
$check($parentAfterRetry['state'] === 'completed' && (int) $parentAfterRetry['remote_id'] === 200, 'Successful parent unchanged');
$history = iterator_to_array($DB->request(['FROM' => 'glpi_logs',
    'WHERE' => ['itemtype' => Ticket::class, 'items_id' => 900006]]));
$check(count($history) === $historyBeforeRetry + 1 && !str_contains(json_encode($history), 'SYNTHETIC PRIVATE PAYLOAD'),
    'One minimal native retry audit');

echo "PASS: $checks native encrypted outbox checks (no Azure requests).\n";
