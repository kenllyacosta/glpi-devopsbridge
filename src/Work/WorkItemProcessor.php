<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

use Closure;
use GlpiPlugin\Devopsbridge\Contract\WorkItemGatewayInterface;
use GlpiPlugin\Devopsbridge\Contract\WorkStoreInterface;
use GlpiPlugin\Devopsbridge\Contract\RemoteOperationException;
use RuntimeException;
use Throwable;

/** One bounded durable step. There is deliberately no blind create retry loop. */
final class WorkItemProcessor
{
    /** @var Closure():void */
    private readonly Closure $authorize;

    /** @param callable():void $authorize */
    public function __construct(
        private readonly WorkStoreInterface $store,
        private readonly WorkItemGatewayInterface $gateway,
        callable $authorize,
    ) {
        $this->authorize = Closure::fromCallable($authorize);
    }

    public function advance(int $operationId): WorkStepResult
    {
        ($this->authorize)();
        $node = $this->store->claim($operationId, bin2hex(random_bytes(16)), time());
        if ($node === null) {
            return new WorkStepResult('idle');
        }
        $stage = $node->remoteId > 0 ? 'verifying' : 'validating';
        $remoteId = $node->remoteId;
        try {
            if ($remoteId === 0) {
                $this->verifyParent($node);
                $this->gateway->validate($node->type, $node->fields, $node->correlation, $node->parentId);
                $stage = 'authorization';
                ($this->authorize)();
                $this->store->sending($node);
                $stage = 'sending';
                $created = $this->gateway->create($node->type, $node->fields, $node->correlation, $node->parentId);
                $remoteId = $created->id;
                $this->store->created($node, $created);
                $stage = 'verifying';
            }
            $item = $this->gateway->get($remoteId);
            $this->verify($node, $item, $remoteId);
            $this->verifyParent($node);
            $this->store->complete($node, $item);
            return new WorkStepResult('completed', $node->id, $remoteId);
        } catch (LeaseLostException) {
            return new WorkStepResult('lease_lost', $node->id, $remoteId);
        } catch (Throwable $error) {
            $uncertain = in_array($stage, ['sending', 'verifying'], true);
            if ($stage === 'sending' && $error instanceof RemoteOperationException && $error->definitelyRejected) {
                $uncertain = false;
            }
            $code = $stage . ($error instanceof RemoteOperationException ? '_' . $error->reason : '_failed');
            return $this->fail($node, $code, $uncertain, $remoteId, $error instanceof RemoteOperationException ? $error->retryAfter : 0);
        }
    }

    public function reconcile(int $operationId): WorkStepResult
    {
        ($this->authorize)();
        $node = $this->store->claim($operationId, bin2hex(random_bytes(16)), time(), true);
        if ($node === null) {
            return new WorkStepResult('idle');
        }
        try {
            $ids = $node->remoteId > 0 ? [$node->remoteId] : $this->gateway->findCorrelation($node->correlation);
            if (count($ids) !== 1) {
                return $this->fail($node, $ids === [] ? 'correlation_not_found' : 'correlation_ambiguous', true, $node->remoteId);
            }
            $item = $this->gateway->get($ids[0]);
            $this->verify($node, $item, $ids[0]);
            if ($node->remoteId === 0) {
                $this->store->created($node, new CreatedWorkItem($item->id, $item->revision));
            }
            $this->verifyParent($node);
            $this->store->complete($node, $item);
            return new WorkStepResult('completed', $node->id, $item->id);
        } catch (LeaseLostException) {
            return new WorkStepResult('lease_lost', $node->id, $node->remoteId);
        } catch (Throwable) {
            return $this->fail($node, 'reconciliation_failed', true, $node->remoteId);
        }
    }

    private function verifyParent(WorkNode $node): void
    {
        if ($node->parentId === null || $node->expectedParentType === '') {
            return;
        }
        $parent = $this->gateway->get($node->parentId);
        if ($parent->id !== $node->parentId || $parent->type !== $node->expectedParentType) {
            throw new RuntimeException('The configured existing parent type changed.');
        }
        // A pre-existing parent is a reference, not a newly correlated creation for this batch.
    }

    private function verify(WorkNode $node, RemoteWorkItem $item, int $expectedId): void
    {
        if (
            $item->id !== $expectedId || $item->type !== $node->type
            || !in_array($node->correlation, $item->correlations, true)
            || ($node->parentId !== null && $item->parents !== [$node->parentId])
        ) {
            throw new RuntimeException('Work item identity, correlation or parent verification failed.');
        }
    }

    private function fail(WorkNode $node, string $code, bool $uncertain, int $remoteId, int $retryAfter = 0): WorkStepResult
    {
        try {
            $this->store->failed($node, $code, $uncertain, $retryAfter);
        } catch (LeaseLostException) {
            return new WorkStepResult('lease_lost', $node->id, $remoteId);
        }
        return new WorkStepResult($uncertain ? 'uncertain' : 'blocked', $node->id, $remoteId, $code);
    }
}
