<?php

// SPDX-License-Identifier: GPL-3.0-or-later
$stage = 'bootstrap';
set_exception_handler(static function (Throwable $error) use (&$stage): void {
    $status = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException ? $error->httpStatus : 0;
    echo "FAIL: approved assignment stage=$stage HTTP=$status; diagnostics withheld; inspect persisted intent.\n"; exit(1);
});
$mode = $argv[1] ?? '';
if (!in_array($mode, ['prepare', 'verify', 'cleanup'], true)) exit(2);
$context = require __DIR__ . '/native-delivery-context.php';
$qa = $context['record'];
$identity = json_decode(file_get_contents('/var/tmp/devopsbridge-approved-assignee.json'), true, 8, JSON_THROW_ON_ERROR);
if (!is_string($identity['id'] ?? null) || strcasecmp($identity['unique_name'] ?? '', 'kenllyacosta@hotmail.com') !== 0) exit(2);
$source = new GlpiPlugin\Devopsbridge\ConnectionRecord();
if (!$source->getFromDB(15) || $source->fields['name'] !== 'Prueba 02-02') exit(2);
$stateFile = '/var/tmp/devopsbridge-approved-assignment-20261221-01.json';
umask(0077);
if (is_link($stateFile)) exit(2);
$state = is_file($stateFile) ? json_decode(file_get_contents($stateFile), true, 16, JSON_THROW_ON_ERROR) : null;
$save = static function () use (&$state, $stateFile): void {
    file_put_contents($stateFile, json_encode($state, JSON_THROW_ON_ERROR), LOCK_EX); chmod($stateFile, 0600);
};
$change = static function (array $flags) use ($qa): void {
    if (!$qa->getFromDB(16)) throw new RuntimeException('QA connection missing.');
    $input = $qa->fields; unset($input['credential']);
    if (!$qa->update(array_replace($input, $flags))) throw new RuntimeException('Unable to change QA flags.');
};
$check = static function (bool $ok): void { if (!$ok) throw new RuntimeException('Assignment QA invariant failed.'); };
if ($mode === 'prepare') {
    $stage = 'local_intent';
    if ($state !== null) throw new RuntimeException('Assignment fixture already exists; do not prepare again.');
    $state = ['source15_sha256' => hash('sha256', json_encode($source->fields)), 'credential_sha256' => hash('sha256', $qa->fields['credential']),
        'flags' => array_intersect_key($qa->fields, array_flip(['is_active', 'allow_ticket_transfer', 'sync_enabled'])),
        'identity_id' => $identity['id'], 'ticket' => null];
    $check(array_map('intval', $state['flags']) === ['is_active' => 0, 'allow_ticket_transfer' => 0, 'sync_enabled' => 0]);
    $save();
    try {
        $stage = 'metadata';
        $change(['is_active' => 1, 'allow_ticket_transfer' => 1, 'sync_enabled' => 0]);
        $check($qa->getFromDB(16)); $catalog = $qa->discoverMetadata();
        $check(strtolower($catalog['project']['id']) === $context['project'] && $catalog['parent_supported'] && $catalog['child_supported']);
        $stage = 'native_synthetic_ticket';
        $title = '[DevOps Bridge QA] Assigned identity 20261221-01';
        $ticket = new Ticket();
        if (!$ticket->getFromDBByCrit(['name' => $title, 'entities_id' => 0])) {
            $id = $ticket->add(['name' => $title, 'entities_id' => 0, 'type' => Ticket::DEMAND_TYPE, '_disablenotif' => true,
                'content' => 'Synthetic owner-approved Assigned To QA. No customer data or private attachments.']);
            $check($id > 0 && $ticket->getFromDB($id));
        }
        $state['ticket'] = (int) $ticket->getID(); $state['ticket_status'] = (int) $ticket->fields['status']; $save();
        echo json_encode(['result' => 'PASS', 'ticket' => $state['ticket'], 'connection' => 16, 'remote_writes' => 0]) . "\n";
    } catch (Throwable $error) {
        $change($state['flags']); throw $error;
    }
} elseif ($mode === 'verify') {
    $stage = 'known_native_intent';
    $check($state !== null && is_int($state['ticket']) && $state['identity_id'] === $identity['id']);
    $ticket = new Ticket(); $check($ticket->getFromDB($state['ticket']) && (int) $ticket->fields['status'] === $state['ticket_status']);
    $policy = new GlpiPlugin\Devopsbridge\TicketWorkPolicy($state['ticket'], 16);
    $policy->authorize();
    global $DB;
    $operations = array_values(iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\WorkSchema::OPERATIONS,
        'WHERE' => ['tickets_id' => $state['ticket'], 'connections_id' => 16, 'entities_id' => 0], 'LIMIT' => 2])));
    $check(count($operations) === 1);
    $nodes = array_values(iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\Persistence\WorkSchema::NODES,
        'WHERE' => ['operations_id' => (int) $operations[0]['id']], 'ORDER' => ['sequence ASC']])));
    $check(count($nodes) === 2); $ids = [];
    $gateway = $qa->gatewayForTicket($policy);
    foreach ($nodes as $index => $node) {
        $check($node['state'] === 'completed' && (int) $node['remote_id'] > 0);
        $item = $gateway->get((int) $node['remote_id']);
        $check(strtolower($item->fields['System.AssignedTo']['id'] ?? '') === strtolower($identity['id']));
        $check(is_string($item->fields['System.Description'] ?? null) && str_contains($item->fields['System.Description'], 'Synthetic Entra QA'));
        $check($item->type === ($index === 0 ? 'User Story' : 'Task'));
        $check($index === 0 || $item->parents === [$ids[0]]);
        $check($gateway->findCorrelation($node['correlation']) === [(int) $node['remote_id']]);
        $ids[] = $item->id;
    }
    $state['operation'] = (int) $operations[0]['id']; $state['remote_ids'] = $ids; $save();
    echo json_encode(['result' => 'PASS', 'ticket' => $state['ticket'], 'operation' => $state['operation'], 'parent' => $ids[0], 'task' => $ids[1],
        'assigned_identity_verified' => true, 'descriptions_verified' => true, 'real_hierarchy_verified' => true,
        'unique_correlations_verified' => true, 'ticket_status_unchanged' => true]) . "\n";
} else {
    $stage = 'cleanup';
    $check($state !== null); $change($state['flags']); $check($qa->getFromDB(16));
    $check(hash_equals($state['credential_sha256'], hash('sha256', $qa->fields['credential'])));
    $check($source->getFromDB(15) && hash_equals($state['source15_sha256'], hash('sha256', json_encode($source->fields))));
    echo "PASS: QA flags restored, original credential and connection 15 preserved.\n";
}
