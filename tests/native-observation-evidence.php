<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read-only native/Azure evidence for the explicitly authorized synthetic observation case.
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\NativeObservationStore;
use GlpiPlugin\Devopsbridge\Persistence\ObservationSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TicketAccess;
use GlpiPlugin\Devopsbridge\TicketLinkPolicy;

Session::checkRight('config', UPDATE);
Session::checkRight(Rights::CONFIGURE, READ);
if ((Config::getConfigurationValues('plugin:devopsbridge')['schema_version'] ?? '') !== '0.1.10') {
    throw new RuntimeException('Expected observation schema');
}
$fixture = json_decode(file_get_contents('/var/tmp/devopsbridge-qa-sync-fixture.json'), true, 8, JSON_THROW_ON_ERROR);
$ticketId = $fixture['ticket'] ?? 0;
$user = new User();
if (!is_int($ticketId) || $ticketId < 1 || !$user->getFromDB($fixture['user'] ?? 0)
    || $user->fields['name'] !== 'devopsbridge-qa-sync-20261220') {
    throw new RuntimeException('Expected dedicated sync fixture');
}
$baselineFile = '/var/tmp/devopsbridge-qa-observation-baseline.json';
$queue = static function () use ($DB): array {
    $data = [];
    foreach ([WorkSchema::OPERATIONS, WorkSchema::NODES] as $table) {
        $data[$table] = iterator_to_array($DB->request(['FROM' => $table, 'ORDER' => ['id ASC']]));
    }
    return ['digest' => hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)),
        'operations' => count($data[WorkSchema::OPERATIONS]), 'nodes' => count($data[WorkSchema::NODES])];
};
if (($argv[1] ?? '') === '--baseline') {
    if (file_exists($baselineFile)) throw new RuntimeException('Preserve the original observation baseline');
    file_put_contents($baselineFile, json_encode($queue(), JSON_THROW_ON_ERROR), LOCK_EX);
    chmod($baselineFile, 0600);
    echo "PASS: original queue baseline saved; no remote calls.\n";
    exit(0);
}
$checks = 0;
$check = static function (bool $condition, string $label) use (&$checks): void {
    if (!$condition) throw new RuntimeException($label);
    ++$checks;
};
$check($queue() === json_decode(file_get_contents($baselineFile), true, 8, JSON_THROW_ON_ERROR),
    'Observations leave every approved operation and node unchanged');
$rights = ProfileRight::getProfileRights($fixture['profile']);
foreach ([Rights::VIEW => READ, Rights::SYNC => READ, Rights::CREATE => 0, Rights::LINK => 0,
    Rights::UNLINK => 0, Rights::HISTORY => 0, Rights::CONFIGURE => 0, Rights::CATALOG => 0,
    'config' => 0, 'profile' => 0, 'user' => 0] as $right => $value) {
    $check((int) ($rights[$right] ?? -1) === $value, 'Independent sync-only role');
}
$connection = new ConnectionRecord();
$check($connection->getFromDB(8) && $connection->fields['organization'] === 'kacosta'
    && $connection->fields['project'] === 'Aslan-Backlog-Central'
    && (int) $connection->fields['sync_enabled'] === 0
    && (int) $connection->fields['allow_ticket_transfer'] === 0, 'Original connection policies restored');
$guard = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['tickets_id' => $ticketId,
    'entities_id' => 0, 'connections_id' => 8, 'state' => 'linked']])->current();
$check($guard !== null, 'Dedicated reference is linked');
$root = $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => ['id' => $guard['roots_id']]])->current();
$check($root && (int) $root['remote_id'] === 2338 && (int) $root['owner_tickets_id'] === 6
    && (int) $root['entities_id'] === 0, 'Original root ownership preserved');
$scope = new WorkScope(0, 8, $ticketId, (int) Session::getLoginUserID(),
    'f38077f7-8b38-456c-b3f2-1c2fded79c65', str_repeat('0', 64));
$store = new NativeObservationStore($scope, static function () use ($ticketId): void { TicketAccess::check($ticketId); });
$cached = $store->current((int) $root['id']);
$check($cached !== null, 'Authorized cache remains readable after disabling refresh');
$observation = $cached['observation'];
$check($observation->parent->id === 2338 && $observation->parent->type === 'User Story', 'Observed parent identity');
$ids = array_map(static fn($child) => $child->id, $observation->children);
sort($ids);
$check($ids === [2339, 2340, 2345, 2346, 2347], 'Complete real child membership');
$reader = $connection->readerForTicket(new TicketLinkPolicy(6, 8));
$remoteParent = $reader->get(2338);
$check($remoteParent->revision === $observation->parent->snapshot->revision
    && $remoteParent->fields['System.State'] === $observation->parent->snapshot->state, 'Independent parent revision/state');
foreach ($observation->children as $child) {
    $remote = $reader->get($child->id);
    $check($remote->type === 'Task' && $remote->parents === [2338], 'Independent real hierarchy');
    $check($remote->revision === $child->snapshot->revision
        && $remote->fields['System.State'] === $child->snapshot->state, 'Independent child revision/state');
    $check(count($child->data()) === 8, 'Minimized child shape');
}
$check($observation->progress($cached['process']->completedStates())['percent'] === 0.0, 'Queue completion is not work completion');
$row = $DB->request(['FROM' => ObservationSchema::SNAPSHOTS, 'WHERE' => ['roots_id' => $root['id']]])->current();
$check($row && !str_contains($row['payload'], $observation->parent->snapshot->title)
    && !str_contains($row['payload'], 'Synthetic minimum-privilege qualification.'), 'Snapshot ciphertext excludes plaintext content');
$history = $store->history();
$check(count($history) >= 1, 'Scoped observation history retained');
foreach ([6, $ticketId] as $id) {
    $ticket = new Ticket();
    $check($ticket->getFromDB($id) && !in_array((int) $ticket->fields['status'], [Ticket::SOLVED, Ticket::CLOSED], true),
        'No automatic ticket closure');
}
$flags = [];
foreach ($DB->request(['SELECT' => ['name', 'is_active'], 'FROM' => User::getTable(),
    'WHERE' => ['name' => ['glpi', 'normal', 'post-only', 'tech']]]) as $account) {
    $flags[$account['name']] = (int) $account['is_active'];
}
$check(($flags['glpi'] ?? 0) === 1 && ($flags['normal'] ?? 1) === 0
    && ($flags['post-only'] ?? 1) === 0 && ($flags['tech'] ?? 1) === 0, 'Authorized default-account state preserved');
echo "PASS: $checks independent native/GET-only Azure observation checks; no provider writes.\n";
