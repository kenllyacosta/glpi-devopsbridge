<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use Closure;
use GLPIKey;
use Glpi\Exception\Database\StatementException;
use GlpiPlugin\Devopsbridge\Contract\WorkStoreInterface;
use GlpiPlugin\Devopsbridge\Provider\Azure\Correlation;
use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use GlpiPlugin\Devopsbridge\Work\LeaseLostException;
use GlpiPlugin\Devopsbridge\Work\NodeState;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use GlpiPlugin\Devopsbridge\Work\RejectedRetry;
use GlpiPlugin\Devopsbridge\Work\WorkNode;
use InvalidArgumentException;
use Log;
use RuntimeException;
use Ticket;
use Throwable;

/** No generic CRUD/search exposure. Every operation is bound to an authorized scope. */
final class NativeWorkStore implements WorkStoreInterface
{
    private readonly Closure $authorize;

    /** @param callable():void $authorize Fresh native actor/ticket/connection policy, including revocations. */
    public function __construct(private readonly WorkScope $scope, callable $authorize)
    {
        $this->authorize = Closure::fromCallable($authorize);
    }

    /** Persist an immutable, explicitly approved parent and up to 50 children atomically.
     * @param list<array{type:string, fields:array<string, scalar>, correlation?:string}> $approved
     */
    public function enqueue(#[\SensitiveParameter] array $approved): int
    {
        ($this->authorize)();
        if (!array_is_list($approved) || count($approved) < 1 || count($approved) > 51) {
            throw new InvalidArgumentException('Invalid approved operation size.');
        }
        $key = $this->key();
        foreach ($approved as &$entry) {
            if (!is_string($entry['type'] ?? null) || $entry['type'] === '' || strlen($entry['type']) > 255) {
                throw new InvalidArgumentException('Invalid work item type.');
            }
            $this->validateFields($entry['fields'] ?? null);
            if (isset($entry['correlation'])) {
                Correlation::validate($entry['correlation']);
                $entry['fields'] = Correlation::apply($entry['fields'], $entry['correlation']);
            }
            ksort($entry['fields']);
        }
        unset($entry);
        $json = json_encode($approved, JSON_THROW_ON_ERROR);
        if (strlen($json) > 524288) {
            throw new InvalidArgumentException('Approved operation exceeds its budget.');
        }
        $digest = hash('sha256', $json);
        global $DB;
        $DB->beginTransaction();
        try {
            $DB->insert(WorkSchema::OPERATIONS, $this->scope->criteria() + ['intent_hash' => $digest, 'created_at' => time()]);
            $id = (int) $DB->insertId();
            (new NativeLinkStore($this->scope, $this->authorize))->reserveCreation($id);
            foreach ($approved as $sequence => $entry) {
                $plain = json_encode($entry['fields'], JSON_THROW_ON_ERROR);
                $cipher = $key->encrypt($plain);
                if ($cipher === '' || hash_equals($plain, $cipher)) {
                    throw new RuntimeException('Payload encryption failed.');
                }
                $DB->insert(WorkSchema::NODES, ['operations_id' => $id, 'sequence' => $sequence, 'type' => $entry['type'],
                    'payload' => $cipher, 'correlation' => $entry['correlation'] ?? Correlation::generate(), 'updated_at' => time()]);
            }
            $DB->commit();
            return $id;
        } catch (Throwable $error) {
            $DB->rollBack();
            if (!$error instanceof StatementException || (int) $error->getCode() !== 1062) {
                throw $error;
            }
            // The unique ticket/connection constraint serializes double clicks, including concurrent actors.
            $rows = iterator_to_array($DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => $this->scope->criteria()]));
            $existing = reset($rows);
            if (!$existing || !hash_equals($existing['intent_hash'], $digest)) {
                throw new RuntimeException('An existing operation requires review; its approved intent cannot be replaced.');
            }
            return (int) $existing['id'];
        }
    }

    public function claim(int $operationId, string $owner, int $now, bool $reconcile = false): ?WorkNode
    {
        $this->operation($operationId);
        global $DB;
        $DB->beginTransaction();
        try {
            $links = new NativeLinkStore($this->scope, $this->authorize);
            $links->fenceCreation($operationId, $links->creationRootId($operationId));
            $node = $this->claimNode($operationId, $owner, $now, $reconcile);
            $DB->commit();
            return $node;
        } catch (LeaseLostException) {
            $DB->rollBack();
            return null;
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    private function claimNode(int $operationId, string $owner, int $now, bool $reconcile): ?WorkNode
    {
        $this->operation($operationId);
        if (!preg_match('/\A[0-9a-f]{32}\z/D', $owner) || abs(time() - $now) > 5) {
            throw new InvalidArgumentException('Invalid lease parameters.');
        }
        global $DB;
        $rows = iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
            'WHERE' => ['operations_id' => $operationId], 'ORDER' => ['sequence ASC'], 'LIMIT' => 51]));
        $parentId = null;
        foreach ($rows as $row) {
            if ((int) $row['sequence'] === 0 && $row['state'] === 'completed') {
                $parentId = (int) $row['remote_id'];
            }
            $state = $row['state'];
            if (in_array($state, ['validating', 'sending', 'verifying', 'reconciling'], true) && (int) $row['lease_until'] <= $now) {
                $recovered = $state === 'validating' && (int) $row['remote_id'] === 0 ? 'ready' : 'uncertain';
                $DB->update(
                    WorkSchema::NODES,
                    ['state' => $recovered, 'lease_owner' => '', 'updated_at' => $now],
                    ['id' => $row['id'], 'fence' => $row['fence'], 'state' => $state, 'lease_until' => ['<=', $now]]
                );
                // A fresh call must observe recovery; never create based on a stale lease snapshot.
                return null;
            }
            if (
                $state !== ($reconcile ? 'uncertain' : 'ready') || (int) $row['retry_at'] > $now
                || ((int) $row['sequence'] > 0 && $parentId === null)
                || (int) $row['attempts'] >= 20
            ) {
                continue;
            }
            $next = $reconcile ? 'reconciling' : ((int) $row['remote_id'] > 0 ? 'verifying' : 'validating');
            $fence = (int) $row['fence'] + 1;
            $DB->update(
                WorkSchema::NODES,
                ['state' => $next, 'fence' => $fence, 'lease_owner' => $owner,
                'lease_until' => $now + 600, 'attempts' => (int) $row['attempts'] + 1, 'updated_at' => $now],
                ['id' => $row['id'], 'state' => $state, 'fence' => $row['fence'], 'lease_owner' => $row['lease_owner']]
            );
            if ($DB->getAffectedRows() !== 1) {
                return null;
            }
            $plain = $this->key()->decrypt($row['payload']);
            if (!is_string($plain) || hash_equals($row['payload'], $plain)) {
                throw new RuntimeException('Payload decryption failed.');
            }
            $fields = json_decode($plain, true, 32, JSON_THROW_ON_ERROR);
            $this->validateFields($fields);
            return new WorkNode(
                (int) $row['id'],
                $operationId,
                (int) $row['sequence'],
                $row['type'],
                $fields,
                $row['correlation'],
                (int) $row['sequence'] === 0 ? null : $parentId,
                (int) $row['remote_id'],
                (int) $row['attempts'] + 1,
                $fence,
                $owner,
                NodeState::from($next)
            );
        }
        return null;
    }

    public function sending(WorkNode $node): void
    {
        global $DB;
        $DB->beginTransaction();
        try {
            $links = new NativeLinkStore($this->scope, $this->authorize);
            $links->fenceCreation($node->operationId, $links->creationRootId($node->operationId));
            $this->change($node, ['state' => 'sending'], ['state' => 'validating', 'remote_id' => 0]);
            $DB->commit();
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    public function created(WorkNode $node, CreatedWorkItem $item): void
    {
        $this->change(
            $node,
            ['state' => 'verifying', 'remote_id' => $item->id, 'remote_revision' => $item->revision],
            ['state' => ['sending', 'reconciling'], 'remote_id' => [0, $item->id]]
        );
    }

    public function complete(WorkNode $node, RemoteWorkItem $item): void
    {
        global $DB;
        $DB->beginTransaction();
        try {
            $this->change($node, ['state' => 'completed', 'remote_revision' => $item->revision, 'lease_owner' => '',
                'lease_until' => 0, 'last_code' => ''], ['state' => ['verifying', 'reconciling'], 'remote_id' => $item->id]);
            if ($node->sequence === 0) {
                (new NativeLinkStore($this->scope, $this->authorize))->completeCreation($node->operationId, $item);
            }
            $DB->commit();
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    public function failed(WorkNode $node, string $code, bool $uncertain, int $retryAfter = 0): void
    {
        if (!preg_match('/\A[a-z0-9_]{1,80}\z/D', $code) || $retryAfter < 0 || $retryAfter > 3600) {
            throw new InvalidArgumentException('Invalid sanitized failure.');
        }
        $this->change(
            $node,
            ['state' => $uncertain ? 'uncertain' : 'blocked', 'last_code' => $code,
            'lease_owner' => '', 'lease_until' => 0, 'retry_at' => time() + $retryAfter],
            ['state' => ['validating', 'sending', 'verifying', 'reconciling']]
        );
    }

    /** Re-arm one definitely rejected node; no provider call or approved-payload change. */
    public function retryRejected(int $operationId, int $nodeId): void
    {
        $this->operation($operationId);
        global $DB;
        $row = $DB->request(['FROM' => WorkSchema::NODES,
            'WHERE' => ['id' => $nodeId, 'operations_id' => $operationId]])->current();
        $now = time();
        if (
            !$row || !RejectedRetry::eligible(
                $row['state'],
                (int) $row['remote_id'],
                (int) $row['attempts'],
                (int) $row['retry_at'],
                $row['last_code'],
                $now
            ) || $row['lease_owner'] !== '' || (int) $row['lease_until'] !== 0
        ) {
            throw new RuntimeException('Only an eligible definitely rejected node can be retried.');
        }
        $DB->beginTransaction();
        try {
            ($this->authorize)();
            $links = new NativeLinkStore($this->scope, $this->authorize);
            $links->fenceCreation($operationId, $links->creationRootId($operationId));
            $DB->update(
                WorkSchema::NODES,
                ['state' => 'ready', 'fence' => (int) $row['fence'] + 1, 'updated_at' => $now],
                ['id' => $nodeId, 'operations_id' => $operationId, 'state' => 'blocked', 'remote_id' => 0,
                    'fence' => $row['fence'], 'attempts' => $row['attempts'], 'retry_at' => $row['retry_at'],
                'lease_owner' => '',
                'lease_until' => 0]
            );
            if ($DB->getAffectedRows() !== 1) {
                throw new RuntimeException('The operation changed; reload before retrying.');
            }
            if (
                Log::$use_queue || !Log::history(
                    $this->scope->ticketId,
                    Ticket::class,
                    [0, '', 'DevOps Bridge: rejected node ' . $nodeId . ' re-armed in operation ' . $operationId],
                    '',
                    Log::HISTORY_LOG_SIMPLE_MESSAGE
                )
            ) {
                throw new RuntimeException('Retry audit could not be recorded.');
            }
            $DB->commit();
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    private function change(WorkNode $node, array $values, array $where): void
    {
        // Record outcomes even if authorization was revoked during the remote request.
        // Fresh authorization is required for claims/sending, never another remote write here.
        $this->operation($node->operationId, false);
        global $DB;
        $DB->update(WorkSchema::NODES, $values + ['updated_at' => time()], $where + ['id' => $node->id,
            'operations_id' => $node->operationId, 'fence' => $node->fence, 'lease_owner' => $node->leaseOwner,
            'lease_until' => ['>', time()]]);
        if ($DB->getAffectedRows() !== 1) {
            throw new LeaseLostException();
        }
    }

    private function operation(int $id, bool $authorize = true): void
    {
        if ($authorize) {
            ($this->authorize)();
        }
        global $DB;
        if ($id < 1 || count($DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => $this->scope->criteria() + ['id' => $id]])) !== 1) {
            throw new RuntimeException('Work operation is not accessible.');
        }
    }

    private function key(): GLPIKey
    {
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('GLPI encryption key is unavailable.');
        }
        return $key;
    }

    private function validateFields(mixed $fields): void
    {
        if (!is_array($fields) || array_is_list($fields) || count($fields) > 256) {
            throw new InvalidArgumentException('Invalid approved fields.');
        }
        foreach ($fields as $name => $value) {
            if (!is_string($name) || !preg_match('/\A[A-Za-z][A-Za-z0-9_.]{0,254}\z/D', $name) || !is_scalar($value)) {
                throw new InvalidArgumentException('Invalid approved field value.');
            }
        }
    }
}
