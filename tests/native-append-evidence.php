<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read-only verification of the fixed authorized synthetic parent and its explicitly approved batch.
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TicketLinkPolicy;

Session::checkRight('config', UPDATE);
Session::checkRight(Rights::CONFIGURE, READ);
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void {
    if (!$ok) {
        throw new RuntimeException($label);
    }
    ++$checks;
};
$check(in_array(Config::getConfigurationValues('plugin:devopsbridge')['schema_version'] ?? '', ['0.1.7', '0.1.8', '0.1.10'], true), 'Expected batch schema');
$path = '/var/tmp/devopsbridge-qa-append-results.json';
$check(is_file($path) && filesize($path) < 4096, 'Protected completed-append marker required');
$result = json_decode(file_get_contents($path), true, 8, JSON_THROW_ON_ERROR);
$check(($result['ticket'] ?? 0) === 6 && ($result['parent'] ?? 0) === 2338
    && is_int($result['operation'] ?? null) && $result['operation'] > 0
    && is_array($result['children'] ?? null) && count($result['children']) === 2
    && count(array_unique($result['children'])) === 2, 'Expected approved synthetic case');
$operation = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => [
    'id' => $result['operation'], 'tickets_id' => 6, 'connections_id' => 8, 'entities_id' => 0, 'users_id' => 9, 'kind' => 'append',
]])->current();
$check($operation && $operation['create_guard'] === null && strlen($operation['approval_key']) === 64,
    'Actor-owned separate approval with nullable creation guard');
$check(count($DB->request(['FROM' => WorkSchema::OPERATIONS,
    'WHERE' => ['tickets_id' => 6, 'connections_id' => 8, 'kind' => 'create']])) === 1, 'One original parent creation remains');
$check(count($DB->request(['FROM' => WorkSchema::OPERATIONS,
    'WHERE' => ['tickets_id' => 6, 'connections_id' => 8, 'kind' => 'append',
        'approval_key' => $operation['approval_key']]])) === 1, 'Repeated confirmation did not create another batch for this approval');
$root = $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => [
    'id' => $operation['roots_id'], 'remote_id' => 2338, 'entities_id' => 0, 'owner_tickets_id' => 6,
    'provider' => 'azure', 'organization' => 'kacosta', 'project_guid' => 'f38077f7-8b38-456c-b3f2-1c2fded79c65',
]])->current();
$check((bool) $root, 'Original canonical root and field owner preserved');
$connection = new ConnectionRecord();
$check($connection->getFromDB(8) && $connection->fields['organization'] === 'kacosta'
    && $connection->fields['project'] === 'Aslan-Backlog-Central'
    && (int) $connection->fields['allow_ticket_transfer'] === 0, 'Original disabled transfer policy restored');
$reader = $connection->readerForTicket(new TicketLinkPolicy(6, 8));
$parent = $reader->get(2338);
$check($parent->type === 'User Story' && ($parent->fields['System.Title'] ?? '') === '[GLPI QA #6] Reviewed template hierarchy',
    'Original parent identity/type/title preserved');
$nodes = array_values(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
    'WHERE' => ['operations_id' => $operation['id']], 'ORDER' => ['sequence ASC']])));
$check(count($nodes) === 3 && $nodes[0]['state'] === 'completed' && (int) $nodes[0]['remote_id'] === 2338
    && (int) $nodes[0]['attempts'] === 0, 'Parent reference was never claimed for creation');
$key = new GLPIKey();
$check($key->get() !== null && json_decode($key->decrypt($nodes[0]['payload']), true, 8, JSON_THROW_ON_ERROR) === [],
    'Reference has no outgoing parent fields');
$check($connection->fields['auth_type'] === 'pat', 'This live uniqueness probe is qualified for the explicit PAT sandbox');
$secret = $key->decrypt($connection->fields['credential']);
if (!$secret || hash_equals($secret, $connection->fields['credential'])) {
    throw new RuntimeException('Protected sandbox credential is unavailable');
}
$queries = new GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemGateway(
    new GlpiPlugin\Devopsbridge\Provider\Azure\Connection('kacosta', $root['project_guid']),
    'Aslan-Backlog-Central', new GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken('pat', $secret),
    limits: Config::getConfigurationValues('plugin:devopsbridge')
);
unset($secret);
$expectedTitles = ['[QA] Manually reviewed appended Task', '[QA] Edited appended template Task'];
foreach ([1, 2] as $sequence) {
    $node = $nodes[$sequence];
    $check($node['state'] === 'completed' && $node['type'] === 'Task'
        && (int) $node['remote_id'] === $result['children'][$sequence - 1] && (int) $node['attempts'] === 1,
        'Exactly one verified send per approved new child');
    $check(!str_contains($node['payload'], $expectedTitles[$sequence - 1]), 'Approved child encrypted at rest');
    $approved = json_decode($key->decrypt($node['payload']), true, 32, JSON_THROW_ON_ERROR);
    $item = $reader->get((int) $node['remote_id']);
    $check($item->type === 'Task' && $item->parents === [2338]
        && ($item->fields['System.Title'] ?? '') === $expectedTitles[$sequence - 1]
        && ($approved['System.Title'] ?? '') === $expectedTitles[$sequence - 1]
        && in_array($node['correlation'], $item->correlations, true), 'Real child hierarchy, approved title and correlation verified');
    $check(!in_array($node['correlation'], $parent->correlations, true), 'New child correlation not written to existing parent');
    $check($queries->findCorrelation($node['correlation']) === [(int) $node['remote_id']], 'Unique remote child correlation after repeated confirmation');
    $check(!str_contains(json_encode($item->fields), 'SYNTHETIC TICKET BODY MUST NOT BE COPIED'), 'Ticket body not copied');
    printf("PASS: existing parent=2338 appended sequence=%d remote=%d verified\n", $sequence, $item->id);
}
foreach ([2339, 2340] as $existingChild) {
    $check($reader->get($existingChild)->parents === [2338], 'Earlier child relation retained');
}
$rights = ProfileRight::getProfileRights(9);
foreach ([Rights::VIEW => READ, Rights::CREATE => READ, Rights::CONFIGURE => 0, Rights::CATALOG => 0,
    Rights::LINK => 0, 'config' => 0, 'user' => 0, 'profile' => 0] as $right => $value) {
    $check((int) ($rights[$right] ?? -1) === $value, 'Creator requires no configuration, catalog or link rights');
}
$ticket = new Ticket();
$check($ticket->getFromDB(6) && !in_array((int) $ticket->fields['status'], [Ticket::SOLVED, Ticket::CLOSED], true),
    'Ticket remains open for GLPI validation');
echo "PASS: $checks native/live read-only append checks; no remote mutation by this probe.\n";
