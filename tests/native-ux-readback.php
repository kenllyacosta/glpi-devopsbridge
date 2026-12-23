<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Independent read-only verification, using the genuine browser session; never creates/retries remote items.
require __DIR__ . '/native-qa-bootstrap.php';
$fixturePath = getenv('DEVOPSBRIDGE_UX_FIXTURE');
if ($fixturePath !== '/var/tmp/devopsbridge-stable-100-readback.json'
    || !is_file($fixturePath) || filesize($fixturePath) > 4096
    || PLUGIN_DEVOPSBRIDGE_VERSION !== '1.0.0'
    || (Config::getConfigurationValues('plugin:devopsbridge')['schema_version'] ?? '') !== '0.1.10') exit(2);
$fixture = json_decode(file_get_contents($fixturePath), true, 16, JSON_THROW_ON_ERROR);
if (($fixture['connection'] ?? 0) !== 15 || !str_starts_with($fixture['title'] ?? '', '[DevOps Bridge UX QA]')) exit(2);
$policy = new GlpiPlugin\Devopsbridge\TicketWorkPolicy((int) $fixture['ticket'], 15);
$scope = $policy->scope();
$connection = $policy->connection();
if ($connection->fields['organization'] !== 'kacosta' || $connection->fields['project'] !== 'Aslan-Backlog-Central'
    || $connection->fields['auth_type'] !== 'entra') exit(2);
$operations = $DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\WorkSchema::OPERATIONS,
    'WHERE' => $scope->identity() + ['kind' => 'create']]);
if (count($operations) !== 1) throw new RuntimeException('One original durable UX creation required');
$operation = $operations->current();
$nodes = iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\WorkSchema::NODES,
    'WHERE' => ['operations_id' => (int) $operation['id']], 'ORDER' => ['sequence ASC']]), false);
if (count($nodes) !== 2) throw new RuntimeException('Exactly one parent and child required');
$reader = $connection->readerForTicket($policy);
$gateway = $connection->gatewayForTicket($policy);
$key = new GLPIKey(); $parentId = (int) $nodes[0]['remote_id']; $checks = 0;
foreach ($nodes as $index => $node) {
    if ($node['state'] !== 'completed' || (int) $node['remote_id'] < 1) throw new RuntimeException('Unfinished UX operation');
    $remote = $reader->get((int) $node['remote_id']);
    if ($remote->state !== 'New' || $remote->type !== ($index === 0 ? 'User Story' : 'Task')
        || $remote->parents !== ($index === 0 ? [] : [$parentId])) throw new RuntimeException('Remote state/type/hierarchy mismatch');
    $checks += 3;
    $fields = json_decode($key->decrypt($node['payload']), true, 32, JSON_THROW_ON_ERROR);
    foreach (['System.Title', 'System.Description', 'System.AreaPath', 'System.IterationPath', 'System.State'] as $reference) {
        if (!isset($fields[$reference])) continue;
        $expected = $fields[$reference]; $actual = $remote->fields[$reference] ?? null;
        if ($reference === 'System.Description') {
            $normalize = static fn($value) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if ($normalize($expected) !== $normalize($actual)) throw new RuntimeException('Remote authored description mismatch');
        } elseif ($actual !== $expected) throw new RuntimeException('Remote authored field mismatch');
        ++$checks;
    }
    if ($gateway->findCorrelation($node['correlation']) !== [(int) $node['remote_id']]) {
        throw new RuntimeException('Duplicate or missing remote correlation');
    }
    ++$checks;
    if (strcasecmp($remote->fields['System.AssignedTo']['uniqueName'] ?? '', $fixture['assignee']) !== 0) {
        throw new RuntimeException('Authorized synthetic assignee mismatch');
    }
    ++$checks;
}
echo "PASS: $checks independent live Entra field/state/assignee/hierarchy/correlation checks; IDs="
    . (int) $nodes[0]['remote_id'] . ',' . (int) $nodes[1]['remote_id'] . "; read-only provider requests.\n";
