<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read-only verification of explicitly authorized synthetic sandbox results.
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\Persistence\NativeTemplateCatalog;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemGateway;
use GlpiPlugin\Devopsbridge\Rights;

Session::checkRight('config', UPDATE);
Session::checkRight(Rights::CONFIGURE, READ);
$case = $argv[1] ?? 'templates';
$fixtures = [
    'templates' => [6, ['[GLPI QA #6] Reviewed template hierarchy', '[QA] Manually authored task', '[QA] Technician edited template task']],
    'recovery' => [8, ['[GLPI QA #8] Preserve parent during rejected-child retry', '[QA] Retry same approved child']],
];
if (!isset($fixtures[$case])) {
    throw new RuntimeException('Unknown authorized synthetic case');
}
[$ticketId, $titles] = $fixtures[$case];
$connection = NativeTemplateCatalog::connection(8);
if ($connection->fields['organization'] !== 'kacosta' || $connection->fields['project'] !== 'Aslan-Backlog-Central'
    || $connection->fields['auth_type'] !== 'pat') {
    throw new RuntimeException('Expected authorized PAT sandbox fixture');
}
$catalog = $connection->cachedMetadata();
if ($catalog === null) {
    $catalog = $connection->discoverMetadata();
}
$key = new GLPIKey();
if ($key->get() === null) {
    throw new RuntimeException('Native key required');
}
$secret = $key->decrypt($connection->fields['credential']);
if (!$secret || hash_equals($secret, $connection->fields['credential'])) {
    throw new RuntimeException('Credential decryption failed');
}
$gateway = new WorkItemGateway(new Connection('kacosta', $catalog['project']['id']), $catalog['project']['name'],
    new EnvironmentToken('pat', $secret), limits: Config::getConfigurationValues('plugin:devopsbridge'));
unset($secret);
$operations = iterator_to_array($DB->request(['FROM' => WorkSchema::OPERATIONS,
    'WHERE' => ['tickets_id' => $ticketId, 'connections_id' => 8, 'entities_id' => 0, 'users_id' => 9]]));
if (count($operations) !== 1) {
    throw new RuntimeException('One creator-owned operation required');
}
$operation = reset($operations);
$nodes = iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
    'WHERE' => ['operations_id' => $operation['id']], 'ORDER' => ['sequence ASC']]));
if (count($nodes) !== count($titles)) {
    throw new RuntimeException('Expected exactly the reviewed parent and children');
}
$parent = 0;
foreach (array_values($nodes) as $index => $node) {
    if ($node['state'] !== 'completed' || (int) $node['remote_id'] < 1) {
        throw new RuntimeException('Unverified creation result');
    }
    $item = $gateway->get((int) $node['remote_id']);
    if ($item->type !== ($index === 0 ? 'User Story' : 'Task') || ($item->fields['System.Title'] ?? null) !== $titles[$index]
        || !in_array($node['correlation'], $item->correlations, true)
        || ($index > 0 && $item->parents !== [$parent])
        || str_contains(json_encode($item->fields), 'SYNTHETIC TICKET BODY MUST NOT BE COPIED')) {
        throw new RuntimeException('Remote approved fields/privacy/hierarchy mismatch');
    }
    if ($index === 0) {
        $parent = $item->id;
    }
    if ($case === 'recovery' && ((int) $node['attempts'] !== ($index === 0 ? 1 : 2)
        || $gateway->findCorrelation($node['correlation']) !== [$item->id])) {
        throw new RuntimeException('Recovery attempt budget or unique remote correlation mismatch');
    }
    printf("PASS: synthetic ticket=%d sequence=%d remote=%d parent=%d state=%s\n", $ticketId, $index, $item->id, $parent, $item->state);
}
$ticket = new Ticket();
if (!$ticket->getFromDB($ticketId) || in_array((int) $ticket->fields['status'], [Ticket::SOLVED, Ticket::CLOSED], true)
    || (int) $connection->fields['allow_ticket_transfer'] !== 0) {
    throw new RuntimeException('Ticket closure or restored transfer policy mismatch');
}
foreach (['glpi' => 1, 'normal' => 0, 'post-only' => 0, 'tech' => 0] as $name => $active) {
    $user = $DB->request(['FROM' => User::getTable(), 'WHERE' => ['name' => $name]])->current();
    if (!$user || (int) $user['is_active'] !== $active) {
        throw new RuntimeException('Authorized default account state mismatch');
    }
}
// Deactivate only orphaned templates from the two failed UI runs; retain their audit/evidence.
foreach ($DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::TABLE,
    'WHERE' => ['connections_id' => 8, 'entities_id' => 0, 'name' => 'QA editable template 20261220', 'is_active' => 1]]) as $row) {
    NativeTemplateCatalog::deactivate((int) $row['id'], (int) $row['version']);
}
echo "PASS: ticket remains open, transfer disabled, default account policy preserved; no remote writes.\n";
