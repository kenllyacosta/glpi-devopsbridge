<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Contract\RemoteOperationException;
use GlpiPlugin\Devopsbridge\Contract\WorkItemGatewayInterface;
use GlpiPlugin\Devopsbridge\Contract\WorkStoreInterface;
use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use GlpiPlugin\Devopsbridge\Work\LeaseLostException;
use GlpiPlugin\Devopsbridge\Work\NodeState;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use GlpiPlugin\Devopsbridge\Work\WorkItemProcessor;
use GlpiPlugin\Devopsbridge\Work\WorkNode;

/** Fault injection fixtures; these do not qualify a database implementation. */
final class ProcessorStoreFixture implements WorkStoreInterface
{
    public array $rows = [];
    public array $events = [];
    public ?string $failAt = null;
    public bool $loseLease = false;
    public string $parentType = '';

    public function add(int $sequence = 0): void
    {
        $id = count($this->rows) + 1;
        $this->rows[$id] = ['sequence' => $sequence, 'remote' => 0, 'state' => 'ready'];
    }

    public function claim(int $operationId, string $owner, int $now, bool $reconcile = false): ?WorkNode
    {
        foreach ($this->rows as $id => &$row) {
            if ($row['state'] !== ($reconcile ? 'uncertain' : 'ready')) {
                continue;
            }
            if ($row['sequence'] > 0 && $this->rows[1]['state'] !== 'completed') {
                continue;
            }
            $row['state'] = $reconcile ? 'reconciling' : 'validating';
            $this->events[] = "claim:$id";
            return new WorkNode($id, $operationId, $row['sequence'], $id === 1 ? 'User Story' : 'Task',
                ['System.Title' => 'Synthetic'], 'DBRIDGE-' . str_pad((string) $id, 32, '0', STR_PAD_LEFT),
                $row['sequence'] === 0 ? null : $this->rows[1]['remote'], $row['remote'], 1, 1, $owner,
                $reconcile ? NodeState::RECONCILING : NodeState::VALIDATING,
                $row['sequence'] > 0 ? $this->parentType : '');
        }
        return null;
    }

    private function checkpoint(string $point): void
    {
        $this->events[] = $point;
        if ($this->failAt === $point) {
            if ($this->loseLease) {
                throw new LeaseLostException();
            }
            throw new RuntimeException('Synthetic storage failure');
        }
    }

    public function sending(WorkNode $node): void
    {
        $this->checkpoint('sending');
        $this->rows[$node->id]['state'] = 'sending';
    }

    public function created(WorkNode $node, CreatedWorkItem $item): void
    {
        $this->checkpoint('created');
        $this->rows[$node->id]['remote'] = $item->id;
        $this->rows[$node->id]['state'] = 'verifying';
    }

    public function complete(WorkNode $node, RemoteWorkItem $item): void
    {
        $this->checkpoint('complete');
        $this->rows[$node->id]['state'] = 'completed';
    }

    public function failed(WorkNode $node, string $code, bool $uncertain, int $retryAfter = 0): void
    {
        $this->checkpoint('failed');
        $this->rows[$node->id]['state'] = $uncertain ? 'uncertain' : 'blocked';
        $this->rows[$node->id]['code'] = $code;
        $this->rows[$node->id]['retry_after'] = $retryAfter;
    }
}

final class ProcessorGatewayFixture implements WorkItemGatewayInterface
{
    public array $calls = [];
    public array $items = [];
    public ?Closure $onValidate = null;
    public ?Throwable $createError = null;
    public ?Throwable $getError = null;
    public ?array $matches = null;
    public ?RemoteWorkItem $replacement = null;
    public ?ProcessorStoreFixture $store = null;

    public function validate(string $type, array $fields, string $correlation, ?int $parentId = null): void
    {
        $this->calls[] = 'validate';
        if ($this->onValidate !== null) {
            ($this->onValidate)();
        }
    }

    public function create(string $type, array $fields, string $correlation, ?int $parentId = null): CreatedWorkItem
    {
        $this->calls[] = 'create';
        if ($this->store !== null && end($this->store->events) !== 'sending') {
            throw new LogicException('POST before durable sending');
        }
        $id = 100 + count($this->items);
        $this->items[$id] = new RemoteWorkItem($id, 1, $type, [], $parentId === null ? [] : [$parentId], [$correlation]);
        if ($this->createError !== null) {
            // The provider may have committed before its response was lost.
            throw $this->createError;
        }
        return new CreatedWorkItem($id, 1);
    }

    public function get(int $id): RemoteWorkItem
    {
        $this->calls[] = 'get';
        if ($this->getError !== null) {
            throw $this->getError;
        }
        return $this->replacement ?? $this->items[$id];
    }

    public function findCorrelation(string $correlation): array
    {
        $this->calls[] = 'find';
        if ($this->matches !== null) {
            return $this->matches;
        }
        return array_keys(array_filter($this->items, static fn(RemoteWorkItem $item): bool => in_array($correlation, $item->correlations, true)));
    }
}

$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$fixture = static function (?callable $authorize = null): array {
    $store = new ProcessorStoreFixture();
    $store->add();
    $gateway = new ProcessorGatewayFixture();
    $gateway->store = $store;
    return [$store, $gateway, new WorkItemProcessor($store, $gateway, $authorize ?? static function (): void {})];
};

[$store, $gateway, $processor] = $fixture();
$store->add(1);
$store->add(2);
$check($processor->advance(1)->status === 'completed', 'Parent completes');
$check($store->rows[1]['remote'] === 100 && $store->rows[2]['state'] === 'ready', 'Parent ID durable before children');
$check($store->events === ['claim:1', 'sending', 'created', 'complete'], 'Sending and ID precede verification completion');
$check($processor->advance(1)->status === 'completed', 'First child completes');
$check($gateway->items[101]->parents === [100], 'Child references verified parent');
$gateway->createError = new RemoteOperationException('http_422', true);
$check($processor->advance(1)->status === 'blocked', 'Rejected child blocks');
$check($store->rows[1]['state'] === 'completed' && $store->rows[2]['state'] === 'completed', 'Partial failure preserves completed nodes');
$check($processor->advance(1)->status === 'idle', 'Blocked child never automatically resent');
$gateway->createError = null;
$store->rows[3]['state'] = 'ready'; // Explicit retry of a definitely rejected node.
$check($processor->advance(1)->status === 'completed', 'Explicit rejected-child retry');
$check(count(array_filter($gateway->items, static fn($item) => $item->type === 'User Story')) === 1, 'No duplicate parent after partial failure');

[$store, $gateway, $processor] = $fixture();
$store->add(1);
$gateway->createError = new RemoteOperationException('http_503', false, 30);
$result = $processor->advance(1);
$check($result->status === 'uncertain' && $store->rows[1]['remote'] === 0, 'Lost create response remains uncertain');
$check($store->rows[1]['retry_after'] === 30, 'Retry guidance retained without retry');
$check($processor->advance(1)->status === 'idle', 'Uncertain parent blocks normal advance and children');
$before = count(array_filter($gateway->calls, static fn($call) => $call === 'create'));
$check($processor->reconcile(1)->status === 'completed', 'Correlation recovers committed parent');
$check($store->rows[1]['remote'] === 100, 'Recovered ID persisted');
$check(count(array_filter($gateway->calls, static fn($call) => $call === 'create')) === $before, 'Reconciliation never POSTs');
$gateway->createError = null;
$check($processor->advance(1)->status === 'completed', 'Children proceed after parent reconciliation');

foreach ([[], [100, 101]] as $matches) {
    [$store, $gateway, $processor] = $fixture();
    $store->rows[1]['state'] = 'uncertain';
    $gateway->matches = $matches;
    $result = $processor->reconcile(1);
    $check($result->status === 'uncertain', 'Absent/ambiguous correlation is held');
    $check($gateway->calls === ['find'], 'No POST or arbitrary candidate selection');
}

[$store, $gateway, $processor] = $fixture();
$gateway->getError = new RuntimeException('Synthetic read failure');
$check($processor->advance(1)->status === 'uncertain', 'Read failure after create held');
$check($store->rows[1]['remote'] === 100, 'Read failure preserves known ID');
$gateway->getError = null;
$gateway->calls = [];
$check($processor->reconcile(1)->status === 'completed' && $gateway->calls === ['get'], 'Known ID reconciliation performs only GET');

$allowed = true;
[$store, $gateway, $processor] = $fixture(static function () use (&$allowed): void {
    if (!$allowed) {
        throw new RuntimeException('Permission revoked');
    }
});
$gateway->onValidate = static function () use (&$allowed): void { $allowed = false; };
$check($processor->advance(1)->status === 'blocked', 'Revocation after validation blocks send');
$check($gateway->calls === ['validate'] && $store->rows[1]['remote'] === 0, 'No POST after revocation');
try {
    $processor->advance(1);
    $check(false, 'Initial authorization must fail');
} catch (RuntimeException) {
    $check(count($store->events) === 2, 'Initial authorization failure does not claim');
}

[$store, $gateway, $processor] = $fixture();
$store->failAt = 'sending';
$store->loseLease = true;
$check($processor->advance(1)->status === 'lease_lost', 'Stale sending fence stops worker');
$check($gateway->calls === ['validate'], 'No POST after lease loss');

[$store, $gateway, $processor] = $fixture();
$store->failAt = 'created';
$check($processor->advance(1)->status === 'uncertain', 'Database failure after remote commit held');
$check(count($gateway->items) === 1 && $store->rows[1]['remote'] === 0, 'Remote commit may exist without durable response');
$store->failAt = null;
$check($processor->reconcile(1)->status === 'completed', 'Storage failure recovers through correlation');
$check(count($gateway->items) === 1, 'Recovery does not duplicate committed item');

foreach (['id', 'type', 'correlation', 'parent'] as $mismatch) {
    [$store, $gateway, $processor] = $fixture();
    $store->rows[1] = ['sequence' => 0, 'remote' => 99, 'state' => 'completed'];
    $store->add(1);
    $gateway->replacement = new RemoteWorkItem($mismatch === 'id' ? 200 : 100, 1,
        $mismatch === 'type' ? 'Bug' : 'Task', [], $mismatch === 'parent' ? [999] : [99],
        $mismatch === 'correlation' ? [] : ['DBRIDGE-00000000000000000000000000000002']);
    $check($processor->advance(1)->status === 'uncertain', 'Verification holds mismatched ' . $mismatch);
    $check($store->rows[2]['remote'] === 100, 'Mismatched verification preserves known ID');
}

[$store, $gateway, $processor] = $fixture();
$store->rows[1]['state'] = 'uncertain';
$gateway->matches = [100];
$gateway->replacement = new RemoteWorkItem(200, 1, 'User Story', [], [], ['DBRIDGE-00000000000000000000000000000001']);
$check($processor->reconcile(1)->status === 'uncertain' && $store->rows[1]['remote'] === 0, 'Reconciliation rejects a response with another ID');

[$store, $gateway, $processor] = $fixture();
$store->rows[1] = ['sequence' => 0, 'remote' => 900, 'state' => 'completed'];
$store->parentType = 'User Story';
$store->add(1);
$existingParent = new RemoteWorkItem(900, 7, 'User Story', [], []); // No new-batch correlation tag.
$gateway->items[900] = $existingParent;
$check($processor->advance(1)->status === 'completed', 'Append accepts an unmodified parent without a new correlation tag');
$check($store->rows[1]['remote'] === 900 && $gateway->items[900] === $existingParent, 'Append never recreates or mutates parent');
$check(count(array_filter($gateway->calls, static fn($call) => $call === 'create')) === 1, 'Append POSTs one child only');
$check($gateway->items[101]->type === 'Task' && $gateway->items[101]->parents === [900], 'Appended child uses real existing parent');

[$store, $gateway, $processor] = $fixture();
$store->rows[1] = ['sequence' => 0, 'remote' => 900, 'state' => 'completed'];
$store->parentType = 'User Story';
$store->add(1);
$gateway->items[900] = new RemoteWorkItem(900, 7, 'Bug', [], []);
$check($processor->advance(1)->status === 'blocked', 'Unexpected parent type blocks before child validation/send');
$check($gateway->calls === ['get'] && $store->rows[2]['remote'] === 0, 'No child POST when parent type differs');

[$store, $gateway, $processor] = $fixture();
$store->rows[1] = ['sequence' => 0, 'remote' => 900, 'state' => 'completed'];
$store->parentType = 'User Story';
$store->add(1);
$gateway->items[900] = $existingParent;
$gateway->onValidate = static function () use ($gateway): void {
    $gateway->items[900] = new RemoteWorkItem(900, 8, 'Bug', [], []);
};
$check($processor->advance(1)->status === 'uncertain', 'Parent changed during child send requires review');
$check($store->rows[2]['remote'] === 101 && $store->rows[1]['remote'] === 900, 'Known child and existing parent IDs retained');
$check($processor->advance(1)->status === 'idle', 'Changed-parent uncertainty cannot blindly repeat child POST');
$gateway->items[900] = $existingParent;
$gateway->onValidate = null;
$check($processor->reconcile(1)->status === 'completed', 'Read-only reconciliation verifies existing parent and known child');
$check(count(array_filter($gateway->calls, static fn($call) => $call === 'create')) === 1, 'Parent-change recovery does not duplicate child');

echo "Work processor: $checks checks passed.\n";
