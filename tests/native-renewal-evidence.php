<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\ConnectionRecord;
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
$check(in_array(Config::getConfigurationValues('plugin:devopsbridge')['schema_version'] ?? '', ['0.1.7', '0.1.8', '0.1.10'], true), 'Expected renewal schema');
$read = static function (string $path): array {
    if (!is_file($path) || filesize($path) > 4096) {
        throw new RuntimeException('Protected renewal evidence required');
    }
    return json_decode(file_get_contents($path), true, 16, JSON_THROW_ON_ERROR);
};
$result = $read('/var/tmp/devopsbridge-qa-renewal-results.json');
$before = $read('/var/tmp/devopsbridge-qa-renewal-before.json');
$check(($result['ticket'] ?? 0) === 6 && ($result['parent'] ?? 0) === 2338
    && is_int($result['operation'] ?? null) && $result['operation'] === ($before['operation_id'] ?? null)
    && is_int($result['child'] ?? null) && $result['child'] > 2346, 'Expected synthetic renewal result');
$operation = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['id' => $result['operation'],
    'tickets_id' => 6, 'connections_id' => 8, 'entities_id' => 0, 'users_id' => 9, 'kind' => 'append']])->current();
$check((bool) $operation, 'Original actor and scope preserved');
$check($operation['connection_fingerprint'] === $before['original_fingerprint']
    && $operation['intent_hash'] === $before['intent_hash'], 'Original approval identity and intent remain unchanged');
$check($operation['authorization_fingerprint'] !== $operation['connection_fingerprint']
    && (int) $operation['authorization_revision'] === 2 && (int) $operation['authorization_users_id'] === 9,
    'Exactly one effective authorization revision approved by original creator');
$connection = new ConnectionRecord();
$check($connection->getFromDB(8) && (int) $connection->fields['allow_ticket_transfer'] === 0, 'Transfer policy restored');
$metadata = $connection->cachedMetadata();
$check($metadata !== null && hash_equals($operation['authorization_fingerprint'],
    hash('sha256', $connection->fingerprint() . ':' . $metadata['snapshot'])), 'Effective authorization matches current connection and metadata');
$nodes = array_values(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
    'WHERE' => ['operations_id' => $operation['id']], 'ORDER' => ['sequence ASC']])));
$check(count($nodes) === 2 && count($before['nodes']) === 2, 'No node was duplicated');
foreach ($nodes as $index => $node) {
    $proof = $before['nodes'][$index];
    $check((int) $node['id'] === $proof['id'] && (int) $node['sequence'] === $proof['sequence']
        && $node['type'] === $proof['type'] && hash('sha256', $node['payload']) === $proof['payload_hash']
        && $node['correlation'] === $proof['correlation'], 'Approved encrypted fields and correlation preserved');
    $check($node['state'] === 'completed' && (int) $node['attempts'] === $index, 'Only the child was claimed once');
}
$check((int) $nodes[0]['remote_id'] === 2338 && (int) $nodes[1]['remote_id'] === $result['child'], 'Known parent and new child correctly retained');
$key = new GLPIKey();
$check($key->get() !== null && json_decode($key->decrypt($nodes[0]['payload']), true, 8, JSON_THROW_ON_ERROR) === [],
    'No outgoing parent payload');
$approved = json_decode($key->decrypt($nodes[1]['payload']), true, 32, JSON_THROW_ON_ERROR);
$reader = $connection->readerForTicket(new TicketLinkPolicy(6, 8));
$parent = $reader->get(2338);
$child = $reader->get($result['child']);
$check($parent->type === 'User Story' && ($parent->fields['System.Title'] ?? '') === '[GLPI QA #6] Reviewed template hierarchy',
    'Original parent title/type retained');
$check($child->type === 'Task' && $child->parents === [2338]
    && ($child->fields['System.Title'] ?? '') === '[QA] Explicit authorization renewal child'
    && ($approved['System.Title'] ?? '') === '[QA] Explicit authorization renewal child'
    && in_array($nodes[1]['correlation'], $child->correlations, true), 'Real child hierarchy and original approved fields verified');
$check(!in_array($nodes[1]['correlation'], $parent->correlations, true), 'Parent tags were not replaced');
foreach ([2339, 2340, 2345, 2346] as $priorChild) {
    $check($reader->get($priorChild)->parents === [2338], 'Prior child hierarchy preserved');
}
$secret = $key->decrypt($connection->fields['credential']);
if (!$secret || hash_equals($secret, $connection->fields['credential'])) {
    throw new RuntimeException('Protected sandbox credential required');
}
$query = new GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemGateway(
    new GlpiPlugin\Devopsbridge\Provider\Azure\Connection('kacosta', $operation['project_guid']),
    'Aslan-Backlog-Central', new GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken('pat', $secret),
    limits: Config::getConfigurationValues('plugin:devopsbridge')
);
unset($secret);
$check($query->findCorrelation($nodes[1]['correlation']) === [$result['child']], 'Exactly one Azure correlation result');
$history = iterator_to_array($DB->request(['SELECT' => ['new_value'], 'FROM' => 'glpi_logs',
    'WHERE' => ['itemtype' => Ticket::class, 'items_id' => 6]]));
$check(substr_count(json_encode($history, JSON_THROW_ON_ERROR),
    'DevOps Bridge: authorization renewed for operation ' . $operation['id'] . ' revision 2') === 1, 'One native successful renewal audit');
$ticket = new Ticket();
$check($ticket->getFromDB(6) && !in_array((int) $ticket->fields['status'], [Ticket::SOLVED, Ticket::CLOSED], true), 'Ticket still requires GLPI validation');
echo "PASS: $checks native/live renewal checks; parent=2338 child=" . $child->id . "; no remote mutation by this probe.\n";
