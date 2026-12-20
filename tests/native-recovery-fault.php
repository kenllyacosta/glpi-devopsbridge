<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Explicit pre-send synthetic provider fault; no HTTP transport is constructed.
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\Contract\WorkItemGatewayInterface;
use GlpiPlugin\Devopsbridge\Persistence\NativeWorkStore;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\TicketWorkPolicy;
use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use GlpiPlugin\Devopsbridge\Work\WorkItemProcessor;

if ((int) Session::getLoginUserID() !== 9 || getenv('DEVOPSBRIDGE_RECOVERY_FAULT') !== 'YES') {
    throw new RuntimeException('Explicit creator-owned synthetic fault required');
}
$policy = new TicketWorkPolicy(8, 8);
$scope = $policy->scope();
$operation = $DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => $scope->criteria()])->current();
if (!$operation) {
    throw new RuntimeException('Approved creator-owned operation required');
}
$nodes = array_values(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
    'WHERE' => ['operations_id' => $operation['id']], 'ORDER' => ['sequence ASC']])));
if (count($nodes) !== 2 || $nodes[0]['state'] !== 'completed' || (int) $nodes[0]['remote_id'] < 1
    || $nodes[1]['state'] !== 'ready' || (int) $nodes[1]['remote_id'] !== 0) {
    throw new RuntimeException('Expected verified real parent and unsent child');
}
$gateway = new class implements WorkItemGatewayInterface {
    public int $validations = 0;
    public function validate(string $type, array $fields, string $correlation, ?int $parentId = null): void
    {
        ++$this->validations;
        throw new RuntimeException('Synthetic pre-send failure');
    }
    public function create(string $type, array $fields, string $correlation, ?int $parentId = null): CreatedWorkItem
    {
        throw new LogicException('No remote creation allowed in fault injection');
    }
    public function get(int $id): RemoteWorkItem
    {
        throw new LogicException('No remote read allowed in fault injection');
    }
    public function findCorrelation(string $correlation): array
    {
        throw new LogicException('No remote query allowed in fault injection');
    }
};
$processor = new WorkItemProcessor(new NativeWorkStore($scope, $policy->authorize(...)), $gateway, $policy->authorize(...));
$result = $processor->advance((int) $operation['id']);
if ($result->status !== 'blocked' || $result->nodeId !== (int) $nodes[1]['id'] || $gateway->validations !== 1) {
    throw new RuntimeException('Expected one pre-send rejected child');
}
printf("PASS: injected pre-send failure on child node=%d; retained real parent=%d; no HTTP calls.\n",
    $result->nodeId, $nodes[0]['remote_id']);
