<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Explicit disposable VM only. Uses installed classes; never exports tokens or provider bodies.
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Contract\RemoteOperationException;
use GlpiPlugin\Devopsbridge\Contract\WorkItemGatewayInterface;
use GlpiPlugin\Devopsbridge\Persistence\NativeWorkStore;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException;
use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use GlpiPlugin\Devopsbridge\Work\WorkItemProcessor;
use GlpiPlugin\Devopsbridge\TicketWorkPolicy;

if (getenv('DEVOPSBRIDGE_ENTRA_WRITE_QA') !== 'YES') exit(2);
$mode = $argv[1] ?? '';
if (!in_array($mode, ['prepare', 'faults', 'recover', 'negative', 'cleanup', 'verify-ui', 'layout-prepare'], true)) exit(2);
$run = getenv('DEVOPSBRIDGE_ENTRA_QA_RUN');
$rich = getenv('DEVOPSBRIDGE_ENTRA_RICH_TEXT_QA') === 'YES';
if (!is_string($run) || !preg_match('/\Aqa-[0-9]{8}-[a-z0-9]{1,16}\z/D', $run)) exit(2);
$checks = 0;
$stage = 'bootstrap';
$check = static function (bool $ok) use (&$checks): void {
    if (!$ok) throw new RuntimeException('Entra write QA invariant failed');
    ++$checks;
};
set_exception_handler(static function (Throwable $error) use (&$stage, &$checks): void {
    $http = $error instanceof RemoteRequestException ? $error->httpStatus : 0;
    echo "FAIL: stage=$stage checks=$checks HTTP=$http; diagnostics redacted; do not repeat creates blindly.\n";
    exit(1);
});
require __DIR__ . '/native-qa-bootstrap.php';
Session::checkRight('config', UPDATE);
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CONFIGURE, READ);
$source = new ConnectionRecord();
$check($source->getFromDB(15) && $source->fields['name'] === 'Prueba 02-02');
$check($source->fields['auth_type'] === 'entra' && (int) $source->fields['is_active'] === 1);
$check($source->fields['organization'] === 'kacosta' && $source->fields['project'] === 'Aslan-Backlog-Central');
$check((int) $source->fields['entities_id'] === 0);
$sourceBefore = $source->fields;
$name = 'QA Entra writes ' . $run;
$qa = new ConnectionRecord();
$change = static function (ConnectionRecord $record, array $changes): void {
    $input = $record->fields;
    unset($input['credential']);
    if (!$record->update(array_replace($input, $changes))) throw new RuntimeException('QA connection update failed');
};
$ticketName = '[DevOps Bridge QA] Entra faults ' . $run;
if ($mode === 'prepare') {
    $stage = 'fixture_connection';
    if (!$qa->getFromDBByCrit(['name' => $name, 'entities_id' => 0])) {
        $input = $source->fields;
        unset($input['id']);
        $input['name'] = $name;
        $input['allow_ticket_transfer'] = 1;
        $input['sync_enabled'] = 0;
        $input['credential'] = (new GLPIKey())->decrypt($source->fields['credential']);
        $id = $qa->add($input);
        unset($input);
        $check($id > 0 && $qa->getFromDB($id));
    }
    $check($qa->fields['auth_type'] === 'entra' && (int) $qa->fields['allow_ticket_transfer'] === 1);
    $project = $qa->testConnection();
    $check(strtolower($project['id']) === 'f38077f7-8b38-456c-b3f2-1c2fded79c65');
    $catalog = $qa->discoverMetadata();
    $check($catalog['parent_supported'] && $catalog['child_supported']);
    $ids = [];
    foreach ([$ticketName, '[DevOps Bridge QA] Entra ' . ($rich ? 'rich UI ' : 'UI ') . $run] as $title) {
        $ticket = new Ticket();
        if (!$ticket->getFromDBByCrit(['name' => $title, 'entities_id' => 0])) {
            $id = $ticket->add(['name' => $title, 'content' => 'Synthetic authorized Entra QA. No customer data.',
                'entities_id' => 0, 'type' => Ticket::DEMAND_TYPE]);
            $check($id > 0 && $ticket->getFromDB($id));
        }
        $check((int) $ticket->fields['entities_id'] === 0 && (int) $ticket->fields['is_deleted'] === 0);
        $ids[] = (int) $ticket->fields['id'];
    }
    $check($source->getFromDB(15) && $source->fields === $sourceBefore);
    echo json_encode(['result' => 'PASS', 'checks' => $checks, 'connection' => (int) $qa->fields['id'],
        'fault_ticket' => $ids[0], 'ui_ticket' => $ids[1], 'remote_writes' => 0], JSON_THROW_ON_ERROR) . "\n";
    exit;
}
$check($qa->getFromDBByCrit(['name' => $name, 'entities_id' => 0]));
$check($qa->fields['client_id'] === $source->fields['client_id']
    && $qa->fields['tenant_id'] === $source->fields['tenant_id'] && $qa->fields['auth_type'] === 'entra');
$check($qa->fields['organization'] === 'kacosta' && $qa->fields['project'] === 'Aslan-Backlog-Central');
if ($mode === 'cleanup') {
    $change($qa, ['is_active' => 0, 'allow_ticket_transfer' => 0, 'sync_enabled' => 0]);
    $check($source->getFromDB(15) && $source->fields === $sourceBefore);
    echo "PASS: QA connection deactivated; original Entra connection unchanged.\n";
    exit;
}
if ($mode === 'layout-prepare') {
    $stage = 'layout_fixture';
    $ready = false;
    try {
        $change($qa, ['is_active' => 1, 'allow_ticket_transfer' => 1, 'sync_enabled' => 0]);
        $project = $qa->testConnection();
        $check(strtolower($project['id']) === 'f38077f7-8b38-456c-b3f2-1c2fded79c65');
        $catalog = $qa->discoverMetadata();
        $check($catalog['parent_supported'] && $catalog['child_supported']);
        $ticket = new Ticket();
        $title = '[DevOps Bridge QA] Layout ' . $run;
        if (!$ticket->getFromDBByCrit(['name' => $title, 'entities_id' => 0])) {
            $id = $ticket->add(['name' => $title, 'content' => 'Synthetic layout QA. No customer data or remote creation.',
                'entities_id' => 0, 'type' => Ticket::DEMAND_TYPE]);
            $check($id > 0 && $ticket->getFromDB($id));
        }
        $check((int) $ticket->fields['entities_id'] === 0 && (int) $ticket->fields['is_deleted'] === 0);
        $check($source->getFromDB(15) && $source->fields === $sourceBefore);
        $ready = true;
        echo json_encode(['result' => 'PASS', 'mode' => $mode, 'checks' => $checks, 'connection' => (int) $qa->fields['id'],
            'ui_ticket' => (int) $ticket->fields['id'], 'remote_writes' => 0], JSON_THROW_ON_ERROR) . "\n";
    } finally {
        if (!$ready) $change($qa, ['is_active' => 0, 'allow_ticket_transfer' => 0, 'sync_enabled' => 0]);
    }
    exit;
}
if ($mode === 'negative') {
    $stage = 'connection_revocation';
    $ticket = new Ticket();
    $check($ticket->getFromDBByCrit(['name' => $ticketName, 'entities_id' => 0]));
    $policy = new TicketWorkPolicy((int) $ticket->fields['id'], (int) $qa->fields['id']);
    $policy->authorize();
    try {
        $change($qa, ['is_active' => 0]);
        $denied = false;
        try { $policy->authorize(); } catch (RuntimeException) { $denied = true; }
        $check($denied);
    } finally {
        $change($qa, ['is_active' => 1]);
    }
    $stage = 'invalid_client_secret';
    $bad = new ConnectionRecord();
    $badName = 'QA Entra invalid credential ' . $run;
    if (!$bad->getFromDBByCrit(['name' => $badName, 'entities_id' => 0])) {
        $input = $source->fields;
        unset($input['id']);
        $input = array_replace($input, ['name' => $badName, 'credential' => 'synthetic-intentionally-invalid-client-secret',
            'allow_ticket_transfer' => 0, 'sync_enabled' => 0]);
        $id = $bad->add($input);
        unset($input);
        $check($id > 0 && $bad->getFromDB($id));
    }
    try {
        $denied = false;
        try { $bad->testConnection(); } catch (RemoteRequestException $error) {
            $denied = $error->endpoint === 'entra_token' && in_array($error->httpStatus, [400, 401], true);
        }
        $check($denied);
    } finally {
        $change($bad, ['is_active' => 0]);
    }
    $check($source->getFromDB(15) && $source->fields === $sourceBefore);
    echo "PASS: $checks native connection revocation/real invalid-secret checks; original credentials unchanged.\n";
    exit;
}
$stage = 'durable_intent';
$ticket = new Ticket();
$check($ticket->getFromDBByCrit(['name' => $ticketName, 'entities_id' => 0]));
$ticketId = (int) $ticket->fields['id'];
$policy = new TicketWorkPolicy($ticketId, (int) $qa->fields['id']);
$store = new NativeWorkStore($policy->scope(), $policy->authorize(...));
$real = $qa->gatewayForTicket($policy);
$gateway = new class($real) implements WorkItemGatewayInterface {
    public string $fault = '';
    public int $creates = 0;
    public int $lostId = 0;
    public function __construct(private readonly WorkItemGatewayInterface $real) {}
    public function validate(string $type, array $fields, string $correlation, ?int $parentId = null): void {
        if ($this->fault === 'reject403') throw new RemoteOperationException('http_403', true);
        $this->real->validate($type, $fields, $correlation, $parentId);
    }
    public function create(string $type, array $fields, string $correlation, ?int $parentId = null): CreatedWorkItem {
        ++$this->creates;
        $created = $this->real->create($type, $fields, $correlation, $parentId);
        if ($this->fault === 'lost_response') {
            $this->lostId = $created->id;
            throw new RemoteOperationException('response_lost', false);
        }
        return $created;
    }
    public function get(int $id): RemoteWorkItem { return $this->real->get($id); }
    public function findCorrelation(string $correlation): array { return $this->real->findCorrelation($correlation); }
};
$approved = [
    ['type' => 'User Story', 'fields' => ['System.Title' => '[QA Entra] Parent ' . $run]],
    ['type' => 'Task', 'fields' => ['System.Title' => '[QA Entra] Lost response child ' . $run]],
    ['type' => 'Task', 'fields' => ['System.Title' => '[QA Entra] Remaining child ' . $run]],
];
if (in_array($mode, ['recover', 'verify-ui'], true)) {
    $stage = 'existing_operation_read_only';
    if ($mode === 'verify-ui') {
        $prefix = getenv('DEVOPSBRIDGE_ENTRA_LAYOUT_FIXTURE_QA') === 'YES' ? 'Layout ' : 'Entra ' . ($rich ? 'rich UI ' : 'UI ');
        $check($ticket->getFromDBByCrit(['name' => '[DevOps Bridge QA] ' . $prefix . $run, 'entities_id' => 0]));
        $ticketId = (int) $ticket->fields['id'];
        $policy = new TicketWorkPolicy($ticketId, (int) $qa->fields['id']);
        $store = new NativeWorkStore($policy->scope(), $policy->authorize(...));
        $real = $qa->gatewayForTicket($policy);
    }
    $operations = $DB->request(['FROM' => WorkSchema::OPERATIONS,
        'WHERE' => $policy->scope()->criteria() + ['kind' => 'create']]);
    $check(count($operations) === 1);
    $operation = (int) $operations->current()['id'];
    if ($mode === 'recover') {
        $processor = new WorkItemProcessor($store, $gateway, $policy->authorize(...));
        $stage = 'existing_uncertain_reconciliation';
        for ($attempt = 0; $attempt < 3; ++$attempt) {
            $result = $processor->reconcile($operation);
            if ($result->status === 'completed') break;
            if ($result->code !== 'correlation_not_found') break;
            sleep(2);
        }
        $check($result->status === 'completed' && $gateway->creates === 0);
        $check($store->enqueue($approved) === $operation);
        $changed = $approved;
        $changed[0]['fields']['System.Title'] .= ' changed';
        $denied = false;
        try { $store->enqueue($changed); } catch (RuntimeException) { $denied = true; }
        $check($denied);
    }
    $rows = array_values(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
        'WHERE' => ['operations_id' => $operation], 'ORDER' => ['sequence ASC']])));
    $expected = $mode === 'recover' ? 3 : 2;
    $check(count($rows) === $expected && array_column($rows, 'state') === array_fill(0, $expected, 'completed'));
    $parent = (int) $rows[0]['remote_id'];
    foreach ($rows as $index => $row) {
        $item = $real->get((int) $row['remote_id']);
        $check(in_array($row['correlation'], $item->correlations, true));
        $check($item->type === ($index === 0 ? 'User Story' : 'Task'));
        $check($index === 0 || $item->parents === [$parent]);
        $check($real->findCorrelation($row['correlation']) === [(int) $row['remote_id']]);
        if ($mode === 'verify-ui') {
            $check(is_string($item->fields['System.Description'] ?? null)
                && str_contains($item->fields['System.Description'], 'Synthetic Entra QA'));
            if ($rich) {
                $check(str_contains($item->fields['System.Description'], '<strong>')
                    && str_contains($item->fields['System.Description'], '<ul>'));
            }
            $check(($item->fields['System.AreaPath'] ?? '') === 'Aslan-Backlog-Central'
                && ($item->fields['System.IterationPath'] ?? '') === 'Aslan-Backlog-Central');
            $check(($item->fields['Microsoft.VSTS.Common.Priority'] ?? 0) === 2);
            $check(str_contains($item->fields['System.Tags'] ?? '', 'DevOpsBridge-QA'));
            $assignee = getenv('DEVOPSBRIDGE_ENTRA_QA_ASSIGNEE');
            if (is_string($assignee) && $assignee !== '') {
                $identity = $item->fields['System.AssignedTo'] ?? [];
                $check(is_array($identity) && count(array_filter(['uniqueName', 'displayName', 'id'],
                    static fn(string $key): bool => isset($identity[$key]) && strcasecmp($identity[$key], $assignee) === 0)) > 0);
            }
            if ($index === 0) {
                $check((float) ($item->fields['Microsoft.VSTS.Scheduling.StoryPoints'] ?? -1) === 1.0);
                $check(str_contains($item->fields['Microsoft.VSTS.Common.AcceptanceCriteria'] ?? '', 'One approved operation'));
            } else {
                $check(($item->fields['Microsoft.VSTS.Common.Activity'] ?? '') === 'Testing');
                foreach (['OriginalEstimate' => 2, 'RemainingWork' => 2, 'CompletedWork' => 0] as $field => $value) {
                    $check((float) ($item->fields['Microsoft.VSTS.Scheduling.' . $field] ?? -1) === (float) $value);
                }
            }
        }
    }
    $check($ticket->getFromDB($ticketId) && !in_array((int) $ticket->fields['status'], [Ticket::SOLVED, Ticket::CLOSED], true));
    $check($source->getFromDB(15) && $source->fields === $sourceBefore);
    echo json_encode(['result' => 'PASS', 'mode' => $mode, 'checks' => $checks, 'ticket' => $ticketId,
        'operation' => $operation, 'parent' => $parent, 'remote_ids' => array_map('intval', array_column($rows, 'remote_id')),
        'create_calls_this_mode' => 0], JSON_THROW_ON_ERROR) . "\n";
    exit;
}
foreach ($approved as $index => &$entry) {
    $entry['fields']['System.Description'] = 'Synthetic Entra QA: ' . ($index === 0
        ? 'verify durable parent creation and preserve its identity during child recovery.'
        : 'verify a real child relation and recovery without duplicate creation.');
    $entry['fields'] = GlpiPlugin\Devopsbridge\WorkItemHtml::normalize($qa->cachedMetadata(), $entry['type'], $entry['fields']);
}
unset($entry);
$operation = $store->enqueue($approved);
$check($store->enqueue($approved) === $operation);
$nodes = static fn(): array => array_values(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
    'WHERE' => ['operations_id' => $operation], 'ORDER' => ['sequence ASC']])));
$rows = $nodes();
$check(count($rows) === 3 && array_column($rows, 'state') === ['ready', 'ready', 'ready']);
$processor = new WorkItemProcessor($store, $gateway, $policy->authorize(...));
$stage = 'real_parent';
$result = $processor->advance($operation);
$check($result->status === 'completed' && $result->remoteId > 0);
$parent = $result->remoteId;
$stage = 'injected_child_403';
$gateway->fault = 'reject403';
$result = $processor->advance($operation);
$rows = $nodes();
$check($result->status === 'blocked' && $rows[1]['state'] === 'blocked' && (int) $rows[1]['remote_id'] === 0);
$check((int) $rows[0]['remote_id'] === $parent && $rows[0]['state'] === 'completed' && $gateway->creates === 1);
$stage = 'explicit_child_retry';
$store->retryRejected($operation, (int) $rows[1]['id']);
$gateway->fault = 'lost_response';
$result = $processor->advance($operation);
$rows = $nodes();
$check($result->status === 'uncertain' && $gateway->lostId > 0 && (int) $rows[1]['remote_id'] === 0);
$check($rows[0]['state'] === 'completed' && (int) $rows[0]['remote_id'] === $parent && $gateway->creates === 2);
$gateway->fault = '';
$stage = 'remaining_child_only';
$check($processor->advance($operation)->status === 'completed' && $gateway->creates === 3);
$stage = 'read_only_reconciliation';
for ($attempt = 0; $attempt < 3; ++$attempt) {
    $result = $processor->reconcile($operation);
    if ($result->status === 'completed') break;
    if ($result->code !== 'correlation_not_found') break;
    sleep(2);
}
$check($result->status === 'completed' && $result->remoteId === $gateway->lostId && $gateway->creates === 3);
$check($processor->advance($operation)->status === 'idle' && $gateway->creates === 3);
$rows = $nodes();
$check(array_column($rows, 'state') === ['completed', 'completed', 'completed']);
$check(count(array_unique(array_column($rows, 'remote_id'))) === 3);
$check((int) $rows[0]['attempts'] === 1 && (int) $rows[2]['attempts'] === 1);
$stage = 'independent_remote_verification';
foreach ($rows as $index => $row) {
    $item = $real->get((int) $row['remote_id']);
    $check(in_array($row['correlation'], $item->correlations, true));
    $check($item->type === ($index === 0 ? 'User Story' : 'Task'));
    $check($index === 0 || $item->parents === [$parent]);
    $check($real->findCorrelation($row['correlation']) === [(int) $row['remote_id']]);
}
$stage = 'duplicate_and_changed_intent';
$check($store->enqueue($approved) === $operation && $gateway->creates === 3);
$approved[0]['fields']['System.Title'] .= ' changed';
$denied = false;
try { $store->enqueue($approved); } catch (RuntimeException) { $denied = true; }
$check($denied && $nodes() === $rows);
$check($ticket->getFromDB($ticketId) && !in_array((int) $ticket->fields['status'], [Ticket::SOLVED, Ticket::CLOSED], true));
$check($source->getFromDB(15) && $source->fields === $sourceBefore);
echo json_encode(['result' => 'PASS', 'checks' => $checks, 'ticket' => $ticketId, 'operation' => $operation,
    'parent' => $parent, 'children' => array_map('intval', array_slice(array_column($rows, 'remote_id'), 1)),
    'actual_create_calls' => $gateway->creates, 'injected' => ['child_403_before_send', 'lost_response_after_real_create']],
    JSON_THROW_ON_ERROR) . "\n";

