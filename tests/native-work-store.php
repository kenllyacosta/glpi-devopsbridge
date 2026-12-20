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

function nativeWorkScope(int $ticket): WorkScope
{
    $connection = new GlpiPlugin\Devopsbridge\ConnectionRecord();
    if (!$connection->getFromDB(1) || $connection->fields['name'] !== 'Synthetic outbox boundary fixture') {
        throw new RuntimeException('Explicit synthetic connection fixture required');
    }
    return new WorkScope(0, 1, $ticket, 1, '11111111-1111-4111-8111-111111111111',
        hash('sha256', $connection->fingerprint() . ':' . str_repeat('b', 64)));
}

// Separate PHP processes exercise real database contention, not mocked races.
$mode = $argv[1] ?? '';
function nativeRenewalSession(): void
{
    $_SESSION['glpiactiveentities'] = [0];
    $_SESSION['glpiactiveprofile']['interface'] = 'central';
    $_SESSION['glpiactiveprofile'][GlpiPlugin\Devopsbridge\Rights::VIEW] = READ;
}
function nativeRenewalReader(): GlpiPlugin\Devopsbridge\Contract\WorkItemReaderInterface
{
    return new class implements GlpiPlugin\Devopsbridge\Contract\WorkItemReaderInterface {
        public int $reads = 0;
        public function get(int $id): RemoteWorkItem
        {
            if ($id !== 800) {
                throw new RuntimeException('Unexpected synthetic renewal GET');
            }
            ++$this->reads;
            return new RemoteWorkItem(800, 5, 'User Story', [], []);
        }
    };
}
if ($mode === '--renew-race') {
    nativeRenewalSession();
    $start = filter_var($argv[2] ?? null, FILTER_VALIDATE_FLOAT);
    $operationId = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
    if ($start === false || $operationId === false || abs($start - microtime(true)) > 5) {
        throw new RuntimeException('Invalid renewal contender barrier');
    }
    $renewal = new GlpiPlugin\Devopsbridge\Persistence\NativeWorkAuthorization(nativeWorkScope(900051),
        static function (): void {}, nativeRenewalReader());
    $review = $renewal->preview($operationId);
    while (microtime(true) < $start) {
        usleep(10000);
    }
    try {
        $renewal->renew($operationId, $review['digest'], $review['parent_revision']);
        echo json_encode(['won' => true]);
    } catch (RuntimeException) {
        echo json_encode(['won' => false]);
    }
    exit(0);
}
if ($mode === '--append-race') {
    $start = filter_var($argv[2] ?? null, FILTER_VALIDATE_FLOAT);
    if ($start === false || abs($start - microtime(true)) > 5) {
        throw new RuntimeException('Invalid append contender barrier');
    }
    $raceScope = nativeWorkScope(900017);
    $raceLinks = new GlpiPlugin\Devopsbridge\Persistence\NativeLinkStore($raceScope, static function (): void {});
    $target = $raceLinks->linkedParent();
    while (microtime(true) < $start) {
        usleep(10000);
    }
    $parent = new GlpiPlugin\Devopsbridge\Links\ExistingParent($target['root_id'], $target['identity'],
        new RemoteWorkItem(700, 2, 'User Story', [], []));
    echo json_encode((new NativeWorkStore($raceScope, static function (): void {}))->enqueueAppend($parent,
        [['type' => 'Task', 'fields' => ['System.Title' => 'Synthetic concurrent Task approval'],
            'correlation' => 'DBRIDGE-' . str_repeat('5', 32)]], str_repeat('f', 64), $target['version']));
    exit(0);
}
if (in_array($mode, ['--contend=create', '--contend=link'], true)) {
    $ticket = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 900020, 'max_range' => 900029]]);
    $start = filter_var($argv[3] ?? null, FILTER_VALIDATE_FLOAT);
    if ($ticket === false || $start === false || abs($start - microtime(true)) > 5) {
        throw new RuntimeException('Invalid isolated contender barrier');
    }
    while (microtime(true) < $start) {
        usleep(10000);
    }
    $contenderScope = nativeWorkScope($ticket);
    try {
        if ($mode === '--contend=create') {
            (new NativeWorkStore($contenderScope, static function (): void {}))->enqueue([
                ['type' => 'User Story', 'fields' => ['System.Title' => 'Synthetic create versus link']],
            ]);
        } else {
            (new GlpiPlugin\Devopsbridge\Persistence\NativeLinkStore($contenderScope, static function (): void {}))->link(
                new GlpiPlugin\Devopsbridge\Links\RemoteRoot('azure', 'sandbox', $contenderScope->projectGuid,
                    $ticket, 0, 'User Story'),
                new GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot(1, 'Synthetic race root', 'New'),
                0
            );
        }
        echo json_encode(['won' => true]);
    } catch (RuntimeException | Glpi\Exception\Database\StatementException $error) {
        $guard = $DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\LinkSchema::GUARDS,
            'WHERE' => ['tickets_id' => $ticket, 'connections_id' => 1, 'entities_id' => 0]])->current();
        if (!$guard || !in_array($guard['state'], ['reserved', 'linked'], true)) {
            throw $error;
        }
        echo json_encode(['won' => false]);
    }
    exit(0);
}
if ($mode === '--enqueue' || str_starts_with($mode, '--claim=')) {
    $raceStore = new NativeWorkStore(nativeWorkScope(900003), static function (): void {});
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
    } catch (RuntimeException | InvalidArgumentException) {
        $check(true, 'Denied');
        return;
    }
    $check(false, 'Expected denial');
};
WorkSchema::install();
GlpiPlugin\Devopsbridge\Persistence\LinkSchema::install();
$key = new GLPIKey();
if ($key->get() === null) {
    throw new RuntimeException('A separate disposable encryption key must be provisioned first');
}
$check(in_array(WorkSchema::NODES . '.payload', $key->getFields(), true), 'Outbox payload participates in native key rotation');
$check(realpath((new ReflectionClass(NativeWorkStore::class))->getFileName()) === $pluginRoot . '/src/Persistence/NativeWorkStore.php',
    'Native checks execute the installed candidate implementation');
$DB->delete(WorkSchema::NODES, ['id' => ['>', 0]]);
$DB->delete(WorkSchema::OPERATIONS, ['id' => ['>', 0]]);
$DB->delete(GlpiPlugin\Devopsbridge\Persistence\LinkSchema::GUARDS, ['id' => ['>', 0]]);
$DB->delete(GlpiPlugin\Devopsbridge\Persistence\LinkSchema::ROOTS, ['id' => ['>', 0]]);
$connectionTable = GlpiPlugin\Devopsbridge\ConnectionRecord::getTable();
$connectionFixture = $DB->request(['FROM' => $connectionTable, 'WHERE' => ['id' => 1]])->current();
if ($connectionFixture && $connectionFixture['name'] !== 'Synthetic outbox boundary fixture') {
    throw new RuntimeException('Refusing to replace an unrelated connection');
}
$fixture = ['entities_id' => 0, 'name' => 'Synthetic outbox boundary fixture', 'organization' => 'sandbox',
    'project' => 'Synthetic Project', 'auth_type' => 'pat', 'credential' => $key->encrypt('nonworking-synthetic-fixture'),
    'is_active' => 1, 'metadata_imported_at' => time(), 'metadata_json' => json_encode([
        'project' => ['id' => '11111111-1111-4111-8111-111111111111', 'name' => 'Synthetic Project'],
        'snapshot' => str_repeat('b', 64),
    ], JSON_THROW_ON_ERROR)];
if ($connectionFixture) {
    $DB->update($connectionTable, $fixture, ['id' => 1]);
} else {
    $DB->insert($connectionTable, ['id' => 1] + $fixture);
}
$connectionRecord = new GlpiPlugin\Devopsbridge\ConnectionRecord();
$connectionRecord->getFromDB(1);
$DB->update($connectionTable, ['metadata_fingerprint' => $connectionRecord->fingerprint()], ['id' => 1]);
// Rebuild only the two emptied disposable work tables to exercise the actual 0.1.5 -> 0.1.6 migration.
$legacyMigration = new Migration(PLUGIN_DEVOPSBRIDGE_VERSION);
$legacyMigration->dropTable(WorkSchema::NODES);
$legacyMigration->dropTable(WorkSchema::OPERATIONS);
WorkSchema::install();
$legacyScope = nativeWorkScope(900040);
$legacyCipher = $key->encrypt(json_encode(['System.Title' => 'Synthetic legacy migration payload'], JSON_THROW_ON_ERROR));
$DB->insert(WorkSchema::OPERATIONS, $legacyScope->criteria() + ['intent_hash' => str_repeat('8', 64), 'created_at' => time()]);
$legacyId = (int) $DB->insertId();
$DB->insert(WorkSchema::NODES, ['operations_id' => $legacyId, 'sequence' => 0, 'type' => 'User Story',
    'payload' => $legacyCipher, 'correlation' => 'DBRIDGE-' . str_repeat('8', 32), 'state' => 'completed',
    'remote_id' => 77700, 'remote_revision' => 4, 'updated_at' => time()]);
$legacyNode = $DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $legacyId]])->current();
GlpiPlugin\Devopsbridge\Persistence\WorkBatchSchema::install();
GlpiPlugin\Devopsbridge\Persistence\WorkAuthorizationSchema::install();
GlpiPlugin\Devopsbridge\Persistence\LinkMigration::run();
GlpiPlugin\Devopsbridge\Persistence\WorkBatchSchema::backfillRoots();
$legacyAfter = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $legacyId]])->current();
$check($legacyAfter['kind'] === 'create' && $legacyAfter['create_guard'] === 'create'
    && $legacyAfter['approval_key'] === null && $legacyAfter['intent_hash'] === str_repeat('8', 64)
    && (int) $legacyAfter['roots_id'] > 0, 'Legacy creation receives nullable batch columns without losing identity');
$check($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $legacyNode['id']]])->current() === $legacyNode,
    'Legacy encrypted payload, known ID, correlation and node state preserved');
$check(isIndex(WorkSchema::OPERATIONS, 'one_original_creation') && isIndex(WorkSchema::OPERATIONS, 'one_scoped_approval')
    && !isIndex(WorkSchema::OPERATIONS, 'one_parent_per_connection_ticket'), 'Replacement uniqueness exists before old constraint is removed');
GlpiPlugin\Devopsbridge\Persistence\WorkBatchSchema::install();
GlpiPlugin\Devopsbridge\Persistence\WorkAuthorizationSchema::install();
$check($DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $legacyId]])->current() === $legacyAfter,
    'Repeated batch migration preserves original operation');
$DB->delete(WorkSchema::NODES, ['operations_id' => $legacyId]);
$DB->delete(WorkSchema::OPERATIONS, ['id' => $legacyId]);
$DB->delete(GlpiPlugin\Devopsbridge\Persistence\LinkSchema::GUARDS, ['tickets_id' => 900040]);
$DB->delete(GlpiPlugin\Devopsbridge\Persistence\LinkSchema::ROOTS, ['remote_id' => 77700]);
$allowed = true;
$authorize = static function () use (&$allowed): void {
    if (!$allowed) {
        throw new RuntimeException('Synthetic authorization denied');
    }
};
$scope = nativeWorkScope(900001);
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
$store->complete($reconciled, new RemoteWorkItem(100, 1, 'User Story', ['System.Title' => 'Synthetic parent'], [], [$reconciled->correlation]));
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

$parallel = static function (string $argument, array $extra = []) use ($check): array {
    $running = [];
    for ($i = 0; $i < 2; ++$i) {
        $process = proc_open([PHP_BINARY, __FILE__, $argument, ...$extra], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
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
$recoveryParent = $recoveryStore->claim($recoveryOperation, str_repeat('d', 32), time());
$recoveryStore->sending($recoveryParent);
$recoveryStore->created($recoveryParent, new CreatedWorkItem(200, 1));
$recoveryStore->complete($recoveryParent, new RemoteWorkItem(200, 1, 'User Story', ['System.Title' => 'Synthetic recovery'], [], [$recoveryParent->correlation]));
$historyBeforeRetry = count($DB->request(['FROM' => 'glpi_logs', 'WHERE' => ['itemtype' => Ticket::class, 'items_id' => 900006]]));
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

$rootClass = GlpiPlugin\Devopsbridge\Links\RemoteRoot::class;
$linkClass = GlpiPlugin\Devopsbridge\Persistence\NativeLinkStore::class;
$linkSchema = GlpiPlugin\Devopsbridge\Persistence\LinkSchema::class;
$snapshot = new GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot(1, 'SYNTHETIC PRIVATE LINK TITLE', 'New');
$root = new $rootClass('azure', 'sandbox', $scope->projectGuid, 500, 0, 'User Story');
$linkScope = nativeWorkScope(900010);
$links = new $linkClass($linkScope, $authorize);
$firstRoot = $links->link($root, $snapshot, 0);
$check($firstRoot > 0, 'Existing story linked without remote writes');
$rootRow = $DB->request(['FROM' => $linkSchema::ROOTS, 'WHERE' => ['id' => $firstRoot]])->current();
$check(!str_contains($rootRow['payload'], $snapshot->title)
    && in_array($linkSchema::ROOTS . '.payload', $key->getFields(), true), 'Snapshot encrypted and registered for native rotation');
$denied(static fn() => $links->link($root, $snapshot, 0));
$secondLinks = new $linkClass(nativeWorkScope(900011), $authorize);
$check($secondLinks->link($root, $snapshot, 0) === $firstRoot, 'Same-entity tickets share one canonical root');
$rootAfter = $DB->request(['FROM' => $linkSchema::ROOTS, 'WHERE' => ['id' => $firstRoot]])->current();
$check($rootAfter === $rootRow, 'Sharing does not transfer field authority or replace snapshot');
$foreignConnection = $DB->request(['FROM' => $connectionTable, 'WHERE' => ['id' => 2]])->current();
if ($foreignConnection && $foreignConnection['name'] !== 'Synthetic foreign outbox boundary fixture') {
    throw new RuntimeException('Refusing to replace an unrelated foreign connection');
}
$foreignFixture = array_replace($fixture, ['entities_id' => 1, 'name' => 'Synthetic foreign outbox boundary fixture']);
if ($foreignConnection) {
    $DB->update($connectionTable, $foreignFixture, ['id' => 2]);
} else {
    $DB->insert($connectionTable, ['id' => 2] + $foreignFixture);
}
$foreignRecord = new GlpiPlugin\Devopsbridge\ConnectionRecord();
$foreignRecord->getFromDB(2);
$DB->update($connectionTable, ['metadata_fingerprint' => $foreignRecord->fingerprint()], ['id' => 2]);
$foreignScope = new WorkScope(1, 2, 900012, 1, $scope->projectGuid,
    hash('sha256', $foreignRecord->fingerprint() . ':' . str_repeat('b', 64)));
$foreignLinks = new $linkClass($foreignScope, $authorize);
$foreignRoot = new $rootClass('azure', 'sandbox', $scope->projectGuid, 500, 1, 'User Story');
$denied(static fn() => $foreignLinks->link($foreignRoot, $snapshot, 0));
$check(count($DB->request(['FROM' => $linkSchema::GUARDS,
    'WHERE' => ['tickets_id' => 900012]])) === 0, 'Foreign entity association rolled back');
$rollbackLinks = new $linkClass(nativeWorkScope(900013), $authorize);
$rollbackRoot = new $rootClass('azure', 'sandbox', $scope->projectGuid, 501, 0, 'User Story');
$denied(static fn() => $rollbackLinks->link(new $rootClass('azure', 'other-sandbox', $scope->projectGuid,
    501, 0, 'User Story'), $snapshot, 0));
$denied(static fn() => $rollbackLinks->link(new $rootClass('azure', 'sandbox', $scope->projectGuid,
    501, 0, 'Task'), $snapshot, 0));
$DB->update($connectionTable, ['organization' => 'changed-sandbox'], ['id' => 1]);
try {
    $denied(static fn() => $rollbackLinks->link($rollbackRoot, $snapshot, 0));
} finally {
    $DB->update($connectionTable, ['organization' => 'sandbox'], ['id' => 1]);
}
$originalQueue = Log::$use_queue;
try {
    Log::$use_queue = true;
    $denied(static fn() => $rollbackLinks->link($rollbackRoot, $snapshot, 0));
} finally {
    Log::$use_queue = $originalQueue;
}
$check(count($DB->request(['FROM' => $linkSchema::ROOTS, 'WHERE' => $rollbackRoot->identity()])) === 0
    && count($DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900013]])) === 0,
    'Failed audit rolls back both new root and association');
$denied(static fn() => $links->unlink(2));
$queue = Log::$use_queue;
try {
    Log::$use_queue = true;
    $denied(static fn() => $links->unlink(1));
} finally {
    Log::$use_queue = $queue;
}
$linkGuard = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900010]])->current();
$check($linkGuard['state'] === 'linked' && (int) $linkGuard['version'] === 1, 'Failed audit rolls back unlink and guard fence');
$allowed = false;
$denied(static fn() => $links->unlink(1));
$allowed = true;
$links->unlink(1);
$linkGuard = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900010]])->current();
$check($linkGuard['state'] === 'detached' && (int) $linkGuard['version'] === 2, 'Local unlink preserves root and creation evidence');
$denied(static fn() => $links->unlink(1));
$check($links->link($root, $snapshot, 2) === $firstRoot, 'Explicit fresh-version relink');
$denied(static fn() => (new NativeWorkStore($linkScope, $authorize))->enqueue($approved));
$check(count($DB->request(['FROM' => WorkSchema::OPERATIONS,
    'WHERE' => ['tickets_id' => 900010]])) === 0, 'Linked ticket cannot enqueue a competing story');
$busyGuard = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900001]])->current();
$busyLinks = new $linkClass($scope, $authorize);
$denied(static fn() => $busyLinks->unlink((int) $busyGuard['version']));
$check($DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['id' => $busyGuard['id']]])->current() === $busyGuard,
    'Uncertain child prevents unlink without changing association version');
$readyLinks = new $linkClass(nativeWorkScope(900006), $authorize);
$readyGuard = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900006]])->current();
$readyLinks->unlink((int) $readyGuard['version']);
$denied(static fn() => $recoveryStore->claim($recoveryOperation, str_repeat('a', 32), time()));

for ($raceTicket = 900020; $raceTicket < 900023; ++$raceTicket) {
    $start = (string) (microtime(true) + 1);
    $processes = [];
    foreach (['create', 'link'] as $kind) {
        $process = proc_open([PHP_BINARY, __FILE__, '--contend=' . $kind, (string) $raceTicket, $start],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start create/link contender');
        }
        fclose($pipes[0]);
        $processes[] = [$process, $pipes];
    }
    $wins = [];
    foreach ($processes as [$process, $pipes]) {
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $check(proc_close($process) === 0 && $error === '', 'Create/link contender exits cleanly');
        $wins[] = json_decode($output, true, 8, JSON_THROW_ON_ERROR)['won'];
    }
    $check(count(array_filter($wins)) === 1, 'Exactly one create/link contender wins');
    $guard = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => $raceTicket]])->current();
    $check((bool) $wins[0] === ($guard['state'] === 'reserved'), 'Winning association matches durable guard');
    $check(count($DB->request(['FROM' => WorkSchema::OPERATIONS,
        'WHERE' => ['tickets_id' => $raceTicket]])) === ($wins[0] ? 1 : 0), 'Losing create intent rolled back atomically');
}

$historical = new NativeWorkStore(nativeWorkScope(900014), $authorize);
$historicalId = $historical->enqueue([['type' => 'User Story', 'fields' => ['System.Title' => 'Historical synthetic intent']]]);
$historicalNode = $historical->claim($historicalId, str_repeat('b', 32), time());
$historical->sending($historicalNode);
$historical->created($historicalNode, new CreatedWorkItem(600, 3));
$historical->complete($historicalNode, new RemoteWorkItem(600, 3, 'User Story', ['System.Title' => 'Historical synthetic read'], []));
$oldGuard = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900014]])->current();
$DB->delete($linkSchema::GUARDS, ['id' => $oldGuard['id']]);
$DB->delete($linkSchema::ROOTS, ['id' => $oldGuard['roots_id']]);
$DB->update(WorkSchema::OPERATIONS, ['roots_id' => 0], ['id' => $historicalId]);
GlpiPlugin\Devopsbridge\Persistence\LinkMigration::run();
GlpiPlugin\Devopsbridge\Persistence\WorkBatchSchema::backfillRoots();
$migrated = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900014]])->current();
$check($migrated['state'] === 'linked' && (int) $migrated['creation_operations_id'] === $historicalId,
    'Historical completed parent receives a trustworthy canonical association');
$migratedRoot = $DB->request(['FROM' => $linkSchema::ROOTS, 'WHERE' => ['id' => $migrated['roots_id']]])->current();
$migratedSnapshot = json_decode($key->decrypt($migratedRoot['payload']), true, 8, JSON_THROW_ON_ERROR);
$check((int) $migratedRoot['remote_id'] === 600 && $migratedSnapshot === ['revision' => 3, 'title' => '', 'state' => ''],
    'Migration preserves verified ID/revision without fabricating historical title/state');
GlpiPlugin\Devopsbridge\Persistence\LinkMigration::run();
$check($DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['id' => $migrated['id']]])->current() === $migrated,
    'Repeated migration preserves association version and timestamps');
$changed = new NativeWorkStore(nativeWorkScope(900015), $authorize);
$changed->enqueue([['type' => 'User Story', 'fields' => ['System.Title' => 'Changed origin fixture']]]);
$DB->delete($linkSchema::GUARDS, ['tickets_id' => 900015, 'connections_id' => 1]);
$DB->update($connectionTable, ['organization' => 'changed-sandbox'], ['id' => 1]);
try {
    GlpiPlugin\Devopsbridge\Persistence\LinkMigration::run();
    $held = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900015]])->current();
    $check($held['state'] === 'review' && $held['organization'] === '' && (int) $held['roots_id'] === 0,
        'Changed historical origin is held without guessing its old organization');
} finally {
    $DB->update($connectionTable, ['organization' => 'sandbox'], ['id' => 1]);
}

$appendLinks = new $linkClass(nativeWorkScope(900014), $authorize);
$target = $appendLinks->linkedParent();
$appendParent = new GlpiPlugin\Devopsbridge\Links\ExistingParent($target['root_id'], $target['identity'],
    new RemoteWorkItem(600, 3, 'User Story', [], []));
$tasks = [];
foreach (['1', '2'] as $digit) {
    $tasks[] = ['type' => 'Task', 'fields' => ['System.Title' => 'Synthetic approved appended Task ' . $digit],
        'correlation' => 'DBRIDGE-' . str_repeat($digit, 32)];
}
$approvalKey = str_repeat('c', 64);
$appendId = $historical->enqueueAppend($appendParent, $tasks, $approvalKey, $target['version']);
$check($historical->enqueueAppend($appendParent, $tasks, $approvalKey, $target['version']) === $appendId,
    'Repeated append approval resolves to the same immutable batch despite changed guard version');
$appendNodes = iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
    'WHERE' => ['operations_id' => $appendId], 'ORDER' => ['sequence ASC']]));
$referenceNode = array_values($appendNodes)[0];
$check(count($appendNodes) === 3 && $referenceNode['state'] === 'completed' && (int) $referenceNode['remote_id'] === 600
    && (int) $referenceNode['attempts'] === 0, 'Append starts with a completed existing-parent reference and two unsent children');
$check(!str_contains(json_encode($appendNodes), 'Synthetic approved appended Task'), 'Appended Task payloads encrypted');
$tampered = $tasks;
$tampered[0]['fields']['System.Title'] = 'Changed approved intent';
$denied(static fn() => $historical->enqueueAppend($appendParent, $tampered, $approvalKey, $target['version']));
$currentTarget = $appendLinks->linkedParent();
$denied(static fn() => $historical->enqueueAppend($appendParent, $tasks, str_repeat('d', 64), $currentTarget['version']));
$otherActor = new NativeWorkStore(new WorkScope(0, 1, 900014, 2, $scope->projectGuid, $scope->connectionFingerprint), $authorize);
$denied(static fn() => $otherActor->claim($appendId, str_repeat('3', 32), time()));
$appendChild = $historical->claim($appendId, str_repeat('3', 32), time());
$check($appendChild !== null && $appendChild->sequence === 1 && $appendChild->parentId === 600
    && $appendChild->expectedParentType === 'User Story', 'Only a child is claimed with an immutable expected existing parent');
$busyTarget = $appendLinks->linkedParent();
$denied(static fn() => $appendLinks->unlink($busyTarget['version']));
$historical->failed($appendChild, 'validating_failed', false);
$historical->retryRejected($appendId, $appendChild->id);
$retry = $historical->claim($appendId, str_repeat('4', 32), time());
$check($retry->correlation === $appendChild->correlation && $retry->fields === $appendChild->fields
    && $retry->parentId === 600, 'Rejected appended child retains its approved fields, correlation and parent');
$historical->sending($retry);
$historical->created($retry, new CreatedWorkItem(601, 1));
$historical->complete($retry, new RemoteWorkItem(601, 1, 'Task', [], [600], [$retry->correlation]));
$lastChild = $historical->claim($appendId, str_repeat('5', 32), time());
$historical->sending($lastChild);
$historical->created($lastChild, new CreatedWorkItem(602, 1));
$historical->failed($lastChild, 'verifying_failed', true);
$check($historical->claim($appendId, str_repeat('6', 32), time()) === null, 'Uncertain appended child cannot be resent');
$uncertainTarget = $appendLinks->linkedParent();
$denied(static fn() => $appendLinks->unlink($uncertainTarget['version']));
$reconciledChild = $historical->claim($appendId, str_repeat('7', 32), time(), true);
$check($reconciledChild->remoteId === 602 && $reconciledChild->parentId === 600, 'Append reconciliation retains known child and parent IDs');
$historical->complete($reconciledChild, new RemoteWorkItem(602, 1, 'Task', [], [600], [$reconciledChild->correlation]));
$check($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['id' => $referenceNode['id']]])->current() === $referenceNode,
    'No parent lease, payload, correlation, ID or revision changed while appending children');
$secondTasks = [['type' => 'Task', 'fields' => ['System.Title' => 'Synthetic second batch'],
    'correlation' => 'DBRIDGE-' . str_repeat('3', 32)]];
$freshTarget = $appendLinks->linkedParent();
$secondId = $otherActor->enqueueAppend($appendParent, $secondTasks, str_repeat('e', 64), $freshTarget['version']);
$check($secondId !== $appendId, 'Another authorized actor can approve a subsequent separate batch after completion');
$check(count($DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['tickets_id' => 900014, 'kind' => 'create']])) === 1,
    'Multiple append batches preserve exactly one original creation');
$detachTarget = $appendLinks->linkedParent();
$appendLinks->unlink($detachTarget['version']);
$denied(static fn() => $otherActor->claim($secondId, str_repeat('9', 32), time()));
$restoredGuard = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900014]])->current();
$appendLinks->link($target['identity'], new GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot(3, '', ''), (int) $restoredGuard['version']);
$check($otherActor->claim($secondId, str_repeat('9', 32), time())?->parentId === 600,
    'Explicit relink to the same root permits the same authorized approved batch');
$check($DB->request(['FROM' => $linkSchema::ROOTS, 'WHERE' => ['id' => $migratedRoot['id']]])->current() === $migratedRoot,
    'Appending under another actor does not transfer root field ownership or rewrite its snapshot');
$auditScope = nativeWorkScope(900016);
$auditLinks = new $linkClass($auditScope, $authorize);
$auditLinks->link($target['identity'], new GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot(3, 'Synthetic shared parent', 'New'), 0);
$auditTarget = $auditLinks->linkedParent();
$auditParent = new GlpiPlugin\Devopsbridge\Links\ExistingParent($auditTarget['root_id'], $auditTarget['identity'],
    new RemoteWorkItem(600, 3, 'User Story', [], []));
$auditGuard = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900016]])->current();
$auditTask = [['type' => 'Task', 'fields' => ['System.Title' => 'Synthetic audit rollback Task'],
    'correlation' => 'DBRIDGE-' . str_repeat('4', 32)]];
$nodeCount = count($DB->request(['FROM' => WorkSchema::NODES]));
$queue = Log::$use_queue;
try {
    Log::$use_queue = true;
    $denied(static fn() => (new NativeWorkStore($auditScope, $authorize))->enqueueAppend(
        $auditParent, $auditTask, str_repeat('a', 64), $auditTarget['version']));
} finally {
    Log::$use_queue = $queue;
}
$check(count($DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['tickets_id' => 900016]])) === 0
    && count($DB->request(['FROM' => WorkSchema::NODES])) === $nodeCount
    && $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['id' => $auditGuard['id']]])->current() === $auditGuard,
    'Append audit failure rolls back operation, encrypted nodes and guard version');
$raceLinks = new $linkClass(nativeWorkScope(900017), $authorize);
$raceLinks->link(new $rootClass('azure', 'sandbox', $scope->projectGuid, 700, 0, 'User Story'),
    new GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot(2, 'Synthetic race parent', 'New'), 0);
$approvalRace = $parallel('--append-race', [(string) (microtime(true) + 1)]);
$check(is_int($approvalRace[0]) && $approvalRace[0] === $approvalRace[1], 'Independent repeated Task approvals resolve to one batch');
$check(count($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $approvalRace[0]]])) === 2,
    'Concurrent approval creates one reference and exactly one child intent');

// Effective authorization changes must never replace original identity or node evidence.
$originalScope = nativeWorkScope(900050);
$originalStore = new NativeWorkStore($originalScope, $authorize);
$renewOperation = $originalStore->enqueue([
    ['type' => 'User Story', 'fields' => ['System.Title' => 'Synthetic renewal parent']],
    ['type' => 'Task', 'fields' => ['System.Title' => 'Synthetic uncertain child']],
    ['type' => 'Task', 'fields' => ['System.Title' => 'Synthetic pending child']],
]);
$renewParent = $originalStore->claim($renewOperation, str_repeat('a', 32), time());
$originalStore->sending($renewParent);
$originalStore->created($renewParent, new CreatedWorkItem(800, 5));
$originalStore->complete($renewParent, new RemoteWorkItem(800, 5, 'User Story', ['System.Title' => 'Synthetic renewal parent'], []));
$renewChild = $originalStore->claim($renewOperation, str_repeat('b', 32), time());
$originalStore->sending($renewChild);
$originalStore->created($renewChild, new CreatedWorkItem(801, 1));
$originalStore->failed($renewChild, 'verifying_failed', true);
$raceOriginal = new NativeWorkStore(nativeWorkScope(900051), $authorize);
$renewRaceId = $raceOriginal->enqueue([['type' => 'User Story', 'fields' => ['System.Title' => 'Synthetic renewal concurrency']]]);
$beforeAuthorization = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $renewOperation]])->current();
$beforeNodes = iterator_to_array($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $renewOperation], 'ORDER' => ['sequence ASC']]));
$DB->update($connectionTable, ['credential' => $key->encrypt('another-nonworking-synthetic-fixture'), 'allow_ticket_transfer' => 1], ['id' => 1]);
$connectionRecord->getFromDB(1);
$DB->update($connectionTable, ['metadata_fingerprint' => $connectionRecord->fingerprint(), 'metadata_imported_at' => time()], ['id' => 1]);
nativeRenewalSession();
$renewalHtml = Glpi\Application\View\TemplateRenderer::getInstance()->render('@devopsbridge/authorization.html.twig', [
    'target' => '/plugins/devopsbridge/front/authorization.php', 'ticket_url' => '/', 'ticket_id' => 900050,
    'connection_id' => 1, 'operation_id' => $renewOperation, 'message' => '',
    'preview' => ['organization' => 'sandbox', 'project' => $originalScope->projectGuid, 'nonce' => str_repeat('a', 48),
        'nodes' => [['type' => 'Task', 'remote_id' => 0, 'state_label' => 'Ready', 'fields' => [
            'Custom.False' => false, 'Custom.True' => true, 'Custom.Zero' => 0,
            'System.Title' => '<script>dummy-source-fixture</script>',
        ]]]],
]);
$check(str_contains($renewalHtml, '<pre class="text-wrap">false</pre>'), 'Renewal preview displays false explicitly');
$check(str_contains($renewalHtml, '<pre class="text-wrap">true</pre>'), 'Renewal preview displays true explicitly');
$check(str_contains($renewalHtml, '<pre class="text-wrap">0</pre>'), 'Renewal preview preserves zero');
$check(!str_contains($renewalHtml, '<script>dummy-source-fixture</script>')
    && str_contains($renewalHtml, '&lt;script&gt;dummy-source-fixture&lt;/script&gt;'), 'Native Twig escapes saved field values');
$renewScope = nativeWorkScope(900050);
$renewStore = new NativeWorkStore($renewScope, $authorize);
$denied(static fn() => $renewStore->claim($renewOperation, str_repeat('c', 32), time()));
$reader = nativeRenewalReader();
$renewal = new GlpiPlugin\Devopsbridge\Persistence\NativeWorkAuthorization($renewScope, $authorize, $reader);
$review = $renewal->preview($renewOperation);
$check($review['nodes'][0]['remote_id'] === 800 && $review['nodes'][0]['fields'] === []
    && $review['nodes'][1]['remote_id'] === 801 && $review['nodes'][1]['fields']['System.Title'] === 'Synthetic uncertain child',
    'Renewal preview preserves known parent and exact uncertain intent without copying completed fields');
$denied(static fn() => $renewal->renew($renewOperation, str_repeat('0', 64), 5));
$denied(static fn() => $renewal->renew($renewOperation, $review['digest'], 6));
$allowed = false;
$denied(static fn() => $renewal->preview($renewOperation));
$allowed = true;
$foreignActor = new WorkScope(0, 1, 900050, 2, $renewScope->projectGuid, $renewScope->connectionFingerprint);
$denied(static fn() => (new GlpiPlugin\Devopsbridge\Persistence\NativeWorkAuthorization($foreignActor, $authorize, $reader))->preview($renewOperation));
$foreignEntity = new WorkScope(1, 1, 900050, 1, $renewScope->projectGuid, $renewScope->connectionFingerprint);
$denied(static fn() => (new GlpiPlugin\Devopsbridge\Persistence\NativeWorkAuthorization($foreignEntity, $authorize, $reader))->preview($renewOperation));
$guardBeforeRenewal = $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['tickets_id' => 900050]])->current();
$DB->update($linkSchema::GUARDS, ['organization' => 'foreign-org'], ['id' => $guardBeforeRenewal['id']]);
$denied(static fn() => $renewal->preview($renewOperation));
$DB->update($linkSchema::GUARDS, ['organization' => $guardBeforeRenewal['organization']], ['id' => $guardBeforeRenewal['id']]);
$DB->update($linkSchema::GUARDS, ['roots_id' => (int) $guardBeforeRenewal['roots_id'] + 100000], ['id' => $guardBeforeRenewal['id']]);
$denied(static fn() => $renewal->preview($renewOperation));
$DB->update($linkSchema::GUARDS, ['roots_id' => $guardBeforeRenewal['roots_id']], ['id' => $guardBeforeRenewal['id']]);
foreach (['parent_type', 'child_type'] as $typeColumn) {
    $DB->update($connectionTable, [$typeColumn => 'Bug'], ['id' => 1]);
    $connectionRecord->getFromDB(1);
    $DB->update($connectionTable, ['metadata_fingerprint' => $connectionRecord->fingerprint()], ['id' => 1]);
    $changedTypeScope = nativeWorkScope(900050);
    $denied(static fn() => (new GlpiPlugin\Devopsbridge\Persistence\NativeWorkAuthorization($changedTypeScope, $authorize, $reader))->preview($renewOperation));
    $DB->update($connectionTable, [$typeColumn => $typeColumn === 'parent_type' ? 'User Story' : 'Task'], ['id' => 1]);
}
$connectionRecord->getFromDB(1);
$DB->update($connectionTable, ['metadata_fingerprint' => $connectionRecord->fingerprint()], ['id' => 1]);
$DB->update(WorkSchema::NODES, ['last_code' => 'changed_after_preview'], ['id' => $renewChild->id]);
$denied(static fn() => $renewal->renew($renewOperation, $review['digest'], 5));
$DB->update(WorkSchema::NODES, ['last_code' => 'verifying_failed'], ['id' => $renewChild->id]);
$DB->update($linkSchema::GUARDS, ['state' => 'review'], ['id' => $guardBeforeRenewal['id']]);
$denied(static fn() => $renewal->preview($renewOperation));
$DB->update($linkSchema::GUARDS, ['state' => 'linked'], ['id' => $guardBeforeRenewal['id']]);
$DB->update(WorkSchema::NODES, ['state' => 'sending', 'lease_until' => time() + 600], ['id' => $renewChild->id]);
$denied(static fn() => $renewal->preview($renewOperation));
$DB->update(WorkSchema::NODES, ['state' => 'uncertain', 'lease_until' => 0], ['id' => $renewChild->id]);
$queue = Log::$use_queue;
try {
    Log::$use_queue = true;
    $denied(static fn() => $renewal->renew($renewOperation, $review['digest'], 5));
} finally {
    Log::$use_queue = $queue;
}
$check($DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $renewOperation]])->current() === $beforeAuthorization
    && $DB->request(['FROM' => $linkSchema::GUARDS, 'WHERE' => ['id' => $guardBeforeRenewal['id']]])->current() === $guardBeforeRenewal,
    'Failed immediate renewal audit rolls back effective authorization and guard CAS');
$renewal->renew($renewOperation, $review['digest'], 5);
$afterAuthorization = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $renewOperation]])->current();
$check($afterAuthorization['connection_fingerprint'] === $beforeAuthorization['connection_fingerprint']
    && $afterAuthorization['intent_hash'] === $beforeAuthorization['intent_hash']
    && (int) $afterAuthorization['users_id'] === (int) $beforeAuthorization['users_id']
    && $afterAuthorization['authorization_fingerprint'] === $renewScope->connectionFingerprint
    && (int) $afterAuthorization['authorization_revision'] === 2, 'Renewal changes only the effective approval, not original identity/intent');
$check(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $renewOperation], 'ORDER' => ['sequence ASC']])) === $beforeNodes,
    'Every payload, state, known ID, correlation, attempt and fence remains byte-for-byte unchanged');
$denied(static fn() => $renewal->renew($renewOperation, $review['digest'], 5));
$denied(static fn() => $originalStore->claim($renewOperation, str_repeat('d', 32), time(), true));
$denied(static fn() => $renewStore->retryRejected($renewOperation, $renewChild->id));
$recovered = $renewStore->claim($renewOperation, str_repeat('e', 32), time(), true);
$check($recovered !== null && $recovered->remoteId === 801 && $recovered->parentId === 800,
    'Renewed uncertain work remains read-only reconciliation with its known IDs');
$renewStore->complete($recovered, new RemoteWorkItem(801, 2, 'Task', [], [800]));
GlpiPlugin\Devopsbridge\Persistence\WorkAuthorizationSchema::install();
$check($DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $renewOperation]])->current() === $afterAuthorization,
    'Repeated migration never restores the original fingerprint over a reviewed authorization');
$renewRace = $parallel('--renew-race', [(string) (microtime(true) + 1), (string) $renewRaceId]);
$check(count(array_filter($renewRace, static fn(array $result): bool => $result['won'])) === 1,
    'Independent concurrent renewals produce exactly one successful review');
$raceAfter = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $renewRaceId]])->current();
$check((int) $raceAfter['authorization_revision'] === 2
    && $raceAfter['authorization_fingerprint'] === nativeWorkScope(900051)->connectionFingerprint,
    'Concurrent review increments authorization once');
$renewedOriginal = new NativeWorkStore(nativeWorkScope(900051), $authorize);
$renewedParent = $renewedOriginal->claim($renewRaceId, str_repeat('f', 32), time());
$check($renewedParent !== null && $renewedParent->sequence === 0 && $renewedParent->remoteId === 0,
    'Explicitly renewed original creation retains its existing parent intent');
$renewedOriginal->sending($renewedParent);
$renewedOriginal->created($renewedParent, new CreatedWorkItem(802, 1));
$renewedOriginal->complete($renewedParent, new RemoteWorkItem(802, 1, 'User Story', ['System.Title' => 'Synthetic renewal concurrency'], []));
$completedOriginal = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $renewRaceId]])->current();
$check((int) $completedOriginal['roots_id'] > 0 && $completedOriginal['connection_fingerprint'] === $raceAfter['connection_fingerprint']
    && $completedOriginal['authorization_fingerprint'] === $raceAfter['authorization_fingerprint'],
    'Renewed original parent completion binds its root without replacing either approval fingerprint');

echo "PASS: $checks native encrypted outbox/association/batch/authorization checks (no Azure requests).\n";
