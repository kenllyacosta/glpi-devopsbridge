<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Storage integration fixtures only. Real native actor/profile policy is qualified separately through HTTP.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true)) exit(2);
$configuration = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/config' : $root . '/tests/config';
$files = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/files' : $root . '/tests/files';
if (getenv('GLPI_CONFIG_DIR') !== $configuration || getenv('GLPI_VAR_DIR') !== $files) exit(2);
require $root . '/vendor/autoload.php';
global $kernel;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
global $DB;
if (!in_array($DB->dbdefault, ['devopsbridge_catalog_lifecycle', 'devopsbridge_ci', 'devopsbridge_container'], true)
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault
    || (($root === '/var/www/glpi') !== ($DB->dbdefault === 'devopsbridge_container'))) {
    throw new RuntimeException('Explicit isolated observation database required');
}
$pluginRoot = Plugin::getPhpDir('devopsbridge');
require_once $pluginRoot . '/setup.php';
require_once $pluginRoot . '/hook.php';

use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Links\RemoteRoot;
use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\NativeLinkStore;
use GlpiPlugin\Devopsbridge\Persistence\NativeObservationStore;
use GlpiPlugin\Devopsbridge\Persistence\ObservationSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\Sync\ObservedHierarchy;
use GlpiPlugin\Devopsbridge\Sync\ObservedItem;

const OBSERVATION_CONNECTION = 900099;
const OBSERVATION_PROJECT = '33333333-3333-4333-8333-333333333333';
function observationSession(): void
{
    $_SESSION['glpiID'] = 1;
    $_SESSION['glpiactiveentities'] = [0];
    $_SESSION['glpiactiveprofile']['interface'] = 'central';
    foreach ([Rights::VIEW, Rights::SYNC, Rights::HISTORY] as $right) $_SESSION['glpiactiveprofile'][$right] = READ;
}
function observationScope(int $ticket): WorkScope
{
    $connection = new ConnectionRecord();
    if (!$connection->getFromDB(OBSERVATION_CONNECTION) || $connection->fields['name'] !== 'Synthetic observation boundary fixture') {
        throw new RuntimeException('Expected synthetic observation connection');
    }
    return new WorkScope(0, OBSERVATION_CONNECTION, $ticket, 1, OBSERVATION_PROJECT,
        hash('sha256', $connection->fingerprint() . ':' . str_repeat('c', 64)));
}
function observationData(int $childRevision = 1, string $state = 'New', int $parentRevision = 10): ObservedHierarchy
{
    return new ObservedHierarchy(
        new ObservedItem(600100, 'User Story', new WorkItemSnapshot($parentRevision, 'Synthetic observation parent', 'New')),
        [new ObservedItem(600101, 'Task', new WorkItemSnapshot($childRevision, 'Synthetic observation child', $state), 600100, 3, 1)],
        [600101]
    );
}
observationSession();
if (($argv[1] ?? '') === '--race') {
    $start = filter_var($argv[2] ?? null, FILTER_VALIDATE_FLOAT);
    $expectedVersion = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($start === false || $expectedVersion === false || abs($start - microtime(true)) > 5) {
        throw new RuntimeException('Invalid observation contender barrier');
    }
    $scope = observationScope(901001);
    $links = new NativeLinkStore($scope, static function (): void {});
    $target = $links->linkedParent();
    while (microtime(true) < $start) usleep(10000);
    try {
        $version = (new NativeObservationStore($scope, static function (): void {}))->save(
            observationData(3, 'Done'), $target['root_id'], $expectedVersion);
        echo json_encode(['won' => true, 'version' => $version]);
    } catch (RuntimeException) {
        echo json_encode(['won' => false]);
    }
    exit(0);
}
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void {
    ++$checks;
    if (!$ok) throw new RuntimeException($label);
};
$denied = static function (callable $action) use ($check): void {
    try { $action(); } catch (RuntimeException | InvalidArgumentException) { $check(true, 'Denied'); return; }
    $check(false, 'Expected observation denial');
};
$check(realpath((new ReflectionClass(NativeObservationStore::class))->getFileName()) === $pluginRoot . '/src/Persistence/NativeObservationStore.php',
    'Observation tests execute installed candidate bytes');
$key = new GLPIKey();
$check($key->get() !== null && in_array(ObservationSchema::SNAPSHOTS . '.payload', $key->getFields(), true),
    'Snapshot payload participates in native key rotation');
$connectionTable = ConnectionRecord::getTable();
$previous = $DB->request(['FROM' => $connectionTable, 'WHERE' => ['id' => OBSERVATION_CONNECTION]])->current();
if ($previous && $previous['name'] !== 'Synthetic observation boundary fixture') throw new RuntimeException('Unrelated fixture connection');
$states = [['name' => 'New', 'category' => 'Proposed'], ['name' => 'Active', 'category' => 'InProgress'], ['name' => 'Done', 'category' => 'Completed']];
$catalog = ['project' => ['id' => OBSERVATION_PROJECT, 'name' => 'Synthetic observation project'],
    'snapshot' => str_repeat('c', 64), 'parent_supported' => true, 'child_supported' => true,
    'parent_type' => 'User Story', 'child_type' => 'Task',
    'selected_types' => ['User Story' => ['states' => $states], 'Task' => ['states' => $states]]];
$fixture = ['entities_id' => 0, 'name' => 'Synthetic observation boundary fixture', 'organization' => 'observation-sandbox',
    'project' => 'Synthetic observation project', 'parent_type' => 'User Story', 'child_type' => 'Task', 'auth_type' => 'pat',
    'credential' => $key->encrypt('nonworking-synthetic-observation-fixture'), 'is_active' => 1,
    'allow_ticket_transfer' => 0, 'sync_enabled' => 1, 'metadata_json' => json_encode($catalog, JSON_THROW_ON_ERROR), 'metadata_imported_at' => time()];
if ($previous) $DB->update($connectionTable, $fixture, ['id' => OBSERVATION_CONNECTION]);
else $DB->insert($connectionTable, ['id' => OBSERVATION_CONNECTION] + $fixture);
$record = new ConnectionRecord();
$record->getFromDB(OBSERVATION_CONNECTION);
$DB->update($connectionTable, ['metadata_fingerprint' => $record->fingerprint()], ['id' => OBSERVATION_CONNECTION]);
// Fixture writes use native builders only inside the explicitly isolated database.
foreach ([901000, 901001] as $ticketId) {
    $name = 'Synthetic observation ticket ' . $ticketId;
    $row = $DB->request(['FROM' => 'glpi_tickets', 'WHERE' => ['id' => $ticketId]])->current();
    if ($row && $row['name'] !== $name) throw new RuntimeException('Unrelated fixture ticket');
    $values = ['name' => $name, 'entities_id' => 0, 'is_deleted' => 0, 'status' => 1, 'type' => 2,
        'content' => 'SYNTHETIC TICKET BODY MUST NOT BE COPIED'];
    if ($row) $DB->update('glpi_tickets', $values, ['id' => $ticketId]);
    else $DB->insert('glpi_tickets', ['id' => $ticketId] + $values);
}
$identity = ['provider' => 'azure', 'organization' => 'observation-sandbox', 'project_guid' => OBSERVATION_PROJECT, 'remote_id' => 600100];
$oldRoot = $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => $identity])->current();
if ($oldRoot) {
    if ((int) $oldRoot['owner_tickets_id'] !== 901000) throw new RuntimeException('Unrelated fixture root');
    $DB->delete(ObservationSchema::SNAPSHOTS, ['roots_id' => $oldRoot['id']]);
}
$DB->delete(ObservationSchema::HISTORY, ['connections_id' => OBSERVATION_CONNECTION, 'tickets_id' => [901000, 901001]]);
$DB->delete(LinkSchema::GUARDS, ['connections_id' => OBSERVATION_CONNECTION, 'tickets_id' => [901000, 901001]]);
if ($oldRoot) $DB->delete(LinkSchema::ROOTS, ['id' => $oldRoot['id']]);
$allowed = true;
$authorize = static function () use (&$allowed): void { if (!$allowed) throw new RuntimeException('Synthetic observation revocation'); };
$scope = observationScope(901000);
$links = new NativeLinkStore($scope, $authorize);
$rootId = $links->link(new RemoteRoot('azure', 'observation-sandbox', OBSERVATION_PROJECT, 600100, 0, 'User Story'),
    new WorkItemSnapshot(10, 'Synthetic observation parent', 'New'), 0);
$referenceScope = observationScope(901001);
$referenceLinks = new NativeLinkStore($referenceScope, $authorize);
$referenceLinks->link(new RemoteRoot('azure', 'observation-sandbox', OBSERVATION_PROJECT, 600100, 0, 'User Story'),
    new WorkItemSnapshot(10, 'Synthetic observation parent', 'New'), 0);
$store = new NativeObservationStore($scope, $authorize);
$referenceStore = new NativeObservationStore($referenceScope, $authorize);
$outboxBefore = iterator_to_array($DB->request(['FROM' => WorkSchema::NODES, 'ORDER' => ['id ASC']]));
$save = static fn(ObservedHierarchy $data): int => $store->save($data, $rootId, $links->linkedParent()['version']);
$check($save(observationData()) === 1, 'First authorized snapshot saved');
$cached = $store->current($rootId);
$check($cached !== null && $cached['observation']->children[0]->snapshot->state === 'New', 'Real Work Item state retained independently of creation queue');
$check($cached['observation']->progress($cached['process']->completedStates())['percent'] === 0.0, 'Open work never inferred complete from creation');
$row = $DB->request(['FROM' => ObservationSchema::SNAPSHOTS, 'WHERE' => ['roots_id' => $rootId]])->current();
$check(!str_contains($row['payload'], 'Synthetic observation'), 'Snapshot encrypted at rest');
$check(!str_contains(json_encode($cached['observation']->data()), 'SYNTHETIC TICKET BODY'), 'Native ticket body never enters the observation');
$check($save(observationData(2, 'Active')) === 2, 'Newer child revision accepted with unchanged parent revision');
$check($referenceStore->current($rootId)['observation']->children[0]->snapshot->state === 'Active', 'Same-entity reference sees shared facts');
$check($save(observationData(2, 'Active')) === 3, 'Unchanged observation advances check version without fake work change');
$check($store->history()[0]['result'] === 'unchanged', 'History distinguishes an unchanged check');
$before = $DB->request(['FROM' => ObservationSchema::SNAPSHOTS, 'WHERE' => ['roots_id' => $rootId]])->current();
$guardBefore = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['tickets_id' => 901000, 'connections_id' => OBSERVATION_CONNECTION]])->current();
$denied(static fn() => $save(observationData(1)));
$denied(static fn() => $save(observationData(2, 'Done')));
$denied(static fn() => $save(observationData(3, 'Unknown')));
$denied(static fn() => $save(observationData(3, 'Done', 9)));
$denied(static fn() => $store->save(observationData(3), $rootId, 0));
$check($DB->request(['FROM' => ObservationSchema::SNAPSHOTS, 'WHERE' => ['roots_id' => $rootId]])->current() === $before
    && $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['id' => $guardBefore['id']]])->current() === $guardBefore,
    'Rejected observations roll back snapshot and guard version');
$queue = Log::$use_queue;
try { Log::$use_queue = true; $denied(static fn() => $save(observationData(3, 'Done'))); }
finally { Log::$use_queue = $queue; }
$check($DB->request(['FROM' => ObservationSchema::SNAPSHOTS, 'WHERE' => ['roots_id' => $rootId]])->current() === $before,
    'Immediate audit failure rolls back encrypted snapshot');
$check(count($store->history()) === 3, 'Failed audit adds no history');
$allowed = false;
$denied(static fn() => $store->current($rootId));
$denied(static fn() => $save(observationData(3)));
$allowed = true;
$_SESSION['glpiactiveprofile'][Rights::HISTORY] = 0;
$denied(static fn() => $store->history());
$_SESSION['glpiactiveprofile'][Rights::HISTORY] = READ;
$foreign = new NativeObservationStore(new WorkScope(1, OBSERVATION_CONNECTION, 901000, 1, OBSERVATION_PROJECT, $scope->connectionFingerprint), $authorize);
$denied(static fn() => $foreign->current($rootId));
$denied(static fn() => $foreign->save(observationData(3), $rootId, $links->linkedParent()['version']));
$DB->update($connectionTable, ['sync_enabled' => 0], ['id' => OBSERVATION_CONNECTION]);
$denied(static fn() => $save(observationData(3)));
$check($store->current($rootId)['version'] === 3, 'Disabling observation preserves authorized historical cache');
$DB->update($connectionTable, ['sync_enabled' => 1], ['id' => OBSERVATION_CONNECTION]);
foreach (['entities_id' => 1, 'is_deleted' => 1] as $field => $value) {
    $DB->update('glpi_tickets', [$field => $value], ['id' => 901000]);
    $denied(static fn() => $referenceStore->save(observationData(3), $rootId, $referenceLinks->linkedParent()['version']));
    $DB->update('glpi_tickets', [$field => 0], ['id' => 901000]);
}
$DB->update(LinkSchema::GUARDS, ['state' => 'detached'], ['id' => $guardBefore['id']]);
$denied(static fn() => $referenceStore->save(observationData(3), $rootId, $referenceLinks->linkedParent()['version']));
$DB->update(LinkSchema::GUARDS, ['state' => 'linked'], ['id' => $guardBefore['id']]);
$DB->update(ObservationSchema::SNAPSHOTS, ['payload' => 'invalid-synthetic-ciphertext'], ['id' => $before['id']]);
$denied(static fn() => $store->current($rootId));
$DB->update(ObservationSchema::SNAPSHOTS, ['payload' => $before['payload']], ['id' => $before['id']]);
$check($store->current($rootId)['version'] === 3, 'Corrupt cache is not silently reset');
$start = microtime(true) + 1;
$raceGuardVersion = $referenceLinks->linkedParent()['version'];
$running = [];
for ($index = 0; $index < 2; ++$index) {
    $process = proc_open([PHP_BINARY, __FILE__, '--race', (string) $start, (string) $raceGuardVersion],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot launch observation contender');
    fclose($pipes[0]);
    $running[] = [$process, $pipes];
}
$wins = [];
foreach ($running as [$process, $pipes]) {
    $output = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $check(proc_close($process) === 0 && $error === '', 'Observation contender exits cleanly');
    $wins[] = json_decode($output, true, 8, JSON_THROW_ON_ERROR)['won'];
}
$check(count(array_filter($wins)) === 1, 'Same-guard concurrent observations produce exactly one commit');
$check($store->current($rootId)['observation']->children[0]->snapshot->revision === 3, 'Winning child observation remains durable');
$check($store->current($rootId)['observation']->progress($store->current($rootId)['process']->completedStates())['percent'] === 100.0,
    'Completion derives from the discovered state definition');
$owner = $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => ['id' => $rootId]])->current();
$check((int) $owner['owner_tickets_id'] === 901000 && (int) $owner['users_id'] === 1, 'Shared observation never changes ownership');
$check(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES, 'ORDER' => ['id ASC']])) === $outboxBefore,
    'Observation never alters queued approved fields, IDs, states or attempts');
foreach ([901000, 901001] as $ticketId) {
    $ticket = $DB->request(['FROM' => 'glpi_tickets', 'WHERE' => ['id' => $ticketId]])->current();
    $check((int) $ticket['status'] === 1, 'Completion never closes or solves a GLPI ticket');
}
$snapshotsBeforeInstall = iterator_to_array($DB->request(['FROM' => ObservationSchema::SNAPSHOTS, 'ORDER' => ['id ASC']]));
$historyBeforeInstall = iterator_to_array($DB->request(['FROM' => ObservationSchema::HISTORY, 'ORDER' => ['id ASC']]));
$check(plugin_devopsbridge_install(), 'Repeat native install succeeds with observations');
$check(iterator_to_array($DB->request(['FROM' => ObservationSchema::SNAPSHOTS, 'ORDER' => ['id ASC']])) === $snapshotsBeforeInstall,
    'Repeat installation preserves encrypted observations and versions');
$check(iterator_to_array($DB->request(['FROM' => ObservationSchema::HISTORY, 'ORDER' => ['id ASC']])) === $historyBeforeInstall,
    'Repeat installation preserves observation history');
echo "PASS: $checks native encrypted observation/scope/revision/audit/concurrency checks (no Azure requests; native HTTP policy separate).\n";
