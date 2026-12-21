<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Explicitly authorized sandbox only. Never invoked by the normal CI suite.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES'
    || getenv('DEVOPSBRIDGE_LIVE_WRITES') !== 'YES'
    || getenv('GLPI_ROOT') !== '/var/www/devopsbridge-lab/glpi') {
    exit(2);
}
$root = getenv('GLPI_ROOT');
require $root . '/vendor/autoload.php';
$sessionFile = '/var/tmp/devopsbridge-qa-session.json';
if (!is_file($sessionFile) || filesize($sessionFile) > 4096) {
    throw new RuntimeException('A protected, authenticated QA browser session is required');
}
$session = json_decode(file_get_contents($sessionFile), true, 8, JSON_THROW_ON_ERROR);
if (!is_string($session['name'] ?? null) || !preg_match('/\Aglpi_[a-f0-9]{128}\z/D', $session['name'])
    || !is_string($session['value'] ?? null) || !preg_match('/\A[A-Za-z0-9,-]{16,256}\z/D', $session['value'])) {
    throw new RuntimeException('Invalid browser session transport');
}
session_name($session['name']);
session_id($session['value']);
unset($session);
global $kernel;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
global $DB;
if ($DB->dbdefault !== 'devopsbridge_lab' || GLPI_VERSION !== '12.0.3') {
    throw new RuntimeException('Unexpected disposable installation');
}
Session::setPath();
Session::start();
Session::checkValidSessionId();

use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Persistence\NativeWorkStore;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\TicketWorkPolicy;
use GlpiPlugin\Devopsbridge\Work\WorkItemProcessor;

$record = new ConnectionRecord();
$connectionId = (int) getenv('DEVOPSBRIDGE_LIVE_CONNECTION_ID');
if ($connectionId !== 8 || !$record->getFromDB($connectionId) || $record->fields['organization'] !== 'kacosta'
    || $record->fields['project'] !== 'Aslan-Backlog-Central' || (int) $record->fields['entities_id'] !== 0) {
    throw new RuntimeException('The explicitly authorized sandbox connection is required');
}
Session::checkRight('config', UPDATE);
$run = getenv('DEVOPSBRIDGE_HIERARCHY_RUN');
if (!is_string($run) || !preg_match('/\Aqa-[0-9]{8}-[a-z0-9]{1,16}\z/D', $run)) {
    throw new RuntimeException('A stable synthetic QA run identifier is required');
}
$original = (int) $record->fields['allow_ticket_transfer'];
$setTransfer = static function (int $value) use ($record): void {
    $input = $record->fields;
    unset($input['credential']);
    $input['allow_ticket_transfer'] = $value;
    if (!$record->update($input)) {
        throw new RuntimeException('Unable to apply sandbox-only transfer policy');
    }
};
try {
    $setTransfer(1);
    $record->discoverMetadata();
    $catalog = $record->cachedMetadata();
    foreach ([$record->fields['parent_type'], $record->fields['child_type']] as $type) {
        $fields = array_column($catalog['selected_types'][$type]['fields'] ?? [], null, 'reference');
        if (!($fields['System.Title']['writable'] ?? false) || !($fields['System.Tags']['writable'] ?? false)
            || !($fields['System.Description']['writable'] ?? false)) {
            throw new RuntimeException('Required title/tag fields are not explicitly writable');
        }
    }
    $title = '[DevOps Bridge QA] ' . $run;
    $ticket = new Ticket();
    if (!$ticket->getFromDBByCrit(['name' => $title, 'entities_id' => 0])) {
        $id = $ticket->add(['name' => $title, 'content' => 'Synthetic sandbox hierarchy qualification. No customer data.',
            'entities_id' => 0, 'type' => Ticket::DEMAND_TYPE]);
        if (!$id || !$ticket->getFromDB($id)) {
            throw new RuntimeException('Unable to create synthetic QA ticket');
        }
    }
    $ticketId = (int) $ticket->fields['id'];
    if (getenv('DEVOPSBRIDGE_HIERARCHY_FIXTURE_ONLY') === 'YES') {
        echo "PASS: synthetic UI ticket fixture=$ticketId (no remote work item creation).\n";
        return;
    }
    $policy = new TicketWorkPolicy($ticketId, $connectionId);
    $store = new NativeWorkStore($policy->scope(), $policy->authorize(...));
    $gateway = $record->gatewayForTicket($policy);
    $approved = [['type' => $record->fields['parent_type'], 'fields' => [
        'System.Title' => '[GLPI QA #' . $ticketId . '] Synthetic hierarchy ' . $run,
        'System.Description' => 'Synthetic QA: verify durable parent creation and the real hierarchy without copying customer data.',
    ]]];
    foreach (['Unit testing', 'Hierarchy verification'] as $task) {
        $approved[] = ['type' => $record->fields['child_type'], 'fields' => ['System.Title' => '[QA] ' . $task . ' ' . $run,
            'System.Description' => 'Synthetic QA Task: verify the approved parent relation and unique correlation.']];
    }
    foreach ($approved as &$entry) {
        $entry['fields'] = GlpiPlugin\Devopsbridge\WorkItemHtml::normalize($catalog, $entry['type'], $entry['fields']);
    }
    unset($entry);
    $operation = $store->enqueue($approved);
    $processor = new WorkItemProcessor($store, $gateway, $policy->authorize(...));
    for ($i = 0; $i < count($approved); ++$i) {
        $result = $processor->advance($operation);
        echo json_encode(['step' => $i, 'status' => $result->status, 'remote_id' => $result->remoteId, 'code' => $result->code]) . "\n";
        if (!in_array($result->status, ['completed', 'idle'], true)) {
            throw new RuntimeException('Live hierarchy requires review; no automatic resend was attempted');
        }
    }
    $rows = iterator_to_array($DB->request(['FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $operation],
        'ORDER' => ['sequence ASC']]));
    if (count($rows) !== 3 || count(array_filter($rows, static fn($row) => $row['state'] === 'completed')) !== 3) {
        throw new RuntimeException('Not all hierarchy nodes are verified');
    }
    $parent = (int) reset($rows)['remote_id'];
    foreach ($rows as $row) {
        $remote = $gateway->get((int) $row['remote_id']);
        if (!in_array($row['correlation'], $remote->correlations, true)
            || ((int) $row['sequence'] > 0 && $remote->parents !== [$parent])) {
            throw new RuntimeException('Independent live hierarchy verification failed');
        }
    }
    echo "PASS: sandbox parent and two real Hierarchy-Reverse children; ticket=$ticketId operation=$operation parent=$parent\n";
} finally {
    $setTransfer($original);
}
