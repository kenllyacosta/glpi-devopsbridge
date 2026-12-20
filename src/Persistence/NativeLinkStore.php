<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use Closure;
use GLPIKey;
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Links\RemoteRoot;
use GlpiPlugin\Devopsbridge\Links\TicketGuard;
use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use GlpiPlugin\Devopsbridge\Work\LeaseLostException;
use Log;
use RuntimeException;
use Ticket;
use Throwable;

/** Local associations only. This adapter never receives a remote write capability. */
final class NativeLinkStore
{
    private readonly Closure $authorize;

    /** @param callable():void $authorize Fresh native ticket, entity and action-specific rights. */
    public function __construct(private readonly WorkScope $scope, callable $authorize)
    {
        $this->authorize = Closure::fromCallable($authorize);
    }

    /** Called inside the enqueue transaction, before any remote creation is possible. */
    public function reserveCreation(int $operationId): void
    {
        ($this->authorize)();
        if ($operationId < 1) {
            throw new RuntimeException('Invalid creation reservation.');
        }
        $connection = $this->boundConnection();
        global $DB;
        $DB->insert(LinkSchema::GUARDS, $this->criteria() + [
            'users_id' => $this->scope->userId, 'creation_operations_id' => $operationId,
            'roots_id' => 0, 'organization' => strtolower($connection->fields['organization']),
            'project_guid' => $this->scope->projectGuid, 'state' => 'reserved', 'version' => 1,
            'created_at' => time(), 'updated_at' => time(),
        ]);
    }

    /** Claim/sending callers must use the same DB transaction for this CAS and their node mutation. */
    public function fenceCreation(int $operationId, ?int $parentRootId): void
    {
        ($this->authorize)();
        $row = $this->guardRow();
        if (!$row || !$this->hydrate($row)->permitsCreation($operationId, $parentRootId)) {
            throw new RuntimeException('The creation association is held for review.');
        }
        global $DB;
        $DB->update(
            LinkSchema::GUARDS,
            ['version' => (int) $row['version'] + 1, 'updated_at' => time()],
            $this->criteria() + ['id' => $row['id'], 'version' => $row['version'], 'state' => $row['state']]
        );
        if ($DB->getAffectedRows() !== 1) {
            throw new LeaseLostException();
        }
    }

    /** @return array{root_id:int, identity:RemoteRoot, version:int} */
    public function linkedParent(): array
    {
        ($this->authorize)();
        $connection = $this->boundConnection();
        $guard = $this->guardRow();
        if (!$guard || $guard['state'] !== 'linked' || (int) $guard['roots_id'] < 1) {
            throw new RuntimeException('A verified active parent association is required.');
        }
        global $DB;
        $root = $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => [
            'id' => (int) $guard['roots_id'], 'entities_id' => $this->scope->entityId,
        ]])->current();
        if (
            !$root || $root['provider'] !== 'azure' || $root['organization'] !== strtolower($connection->fields['organization'])
            || $root['project_guid'] !== $this->scope->projectGuid || $root['remote_type'] !== $connection->fields['parent_type']
        ) {
            throw new RuntimeException('The parent no longer matches the configured project and type.');
        }
        return ['root_id' => (int) $root['id'], 'version' => (int) $guard['version'],
            'identity' => new RemoteRoot(
                $root['provider'],
                $root['organization'],
                $root['project_guid'],
                (int) $root['remote_id'],
                (int) $root['entities_id'],
                $root['remote_type']
            )];
    }

    /** Outer operation transaction required. */
    public function fenceAppend(int $rootId, ?int $expectedVersion = null): void
    {
        $parent = $this->linkedParent();
        if ($parent['root_id'] !== $rootId || ($expectedVersion !== null && $expectedVersion !== $parent['version'])) {
            throw new RuntimeException('The approved parent association changed.');
        }
        global $DB;
        $DB->update(
            LinkSchema::GUARDS,
            ['version' => $parent['version'] + 1, 'updated_at' => time()],
            $this->criteria() + ['roots_id' => $rootId, 'state' => 'linked', 'version' => $parent['version']]
        );
        if ($DB->getAffectedRows() !== 1) {
            throw new LeaseLostException();
        }
    }

    /** Select the immutable original or append binding; action authorization remains mandatory. */
    public function fenceOperation(int $operationId): void
    {
        ($this->authorize)();
        global $DB;
        $operation = $DB->request(['FROM' => WorkSchema::OPERATIONS,
            'WHERE' => $this->scope->authorized() + ['id' => $operationId]])->current();
        if (!$operation) {
            throw new RuntimeException('The work batch is not accessible.');
        }
        if ($operation['kind'] === 'append') {
            $this->fenceAppend((int) $operation['roots_id']);
        } elseif ($operation['kind'] === 'create') {
            $this->fenceCreation($operationId, $this->creationRootId($operationId));
        } else {
            throw new RuntimeException('Unknown batch kind.');
        }
    }

    /** Query all actors' batches on this ticket/connection/entity, without exposing their payloads. */
    public function hasPendingWork(bool $includeUnsent = false): bool
    {
        ($this->authorize)();
        global $DB;
        $operations = WorkSchema::OPERATIONS;
        $nodes = WorkSchema::NODES;
        $criteria = [];
        foreach ($this->criteria() as $field => $value) {
            $criteria[$operations . '.' . $field] = $value;
        }
        if ($includeUnsent) {
            $criteria['NOT'] = [$nodes . '.state' => 'completed'];
        } else {
            $criteria[$nodes . '.state'] = ['validating', 'sending', 'verifying', 'reconciling', 'uncertain'];
        }
        return count($DB->request(['SELECT' => [$nodes . '.id'], 'FROM' => $nodes,
            'INNER JOIN' => [$operations => ['ON' => [$nodes => 'operations_id', $operations => 'id']]],
            'WHERE' => $criteria, 'LIMIT' => 1])) > 0;
    }

    /** Record a verified in-flight parent outcome even after actor revocation. Outer node transaction required. */
    public function completeCreation(int $operationId, RemoteWorkItem $item): int
    {
        $row = $this->guardRow();
        if (!$row || (int) $row['users_id'] !== $this->scope->userId) {
            throw new RuntimeException('The original creation reservation is unavailable.');
        }
        $guard = $this->hydrate($row);
        $root = new RemoteRoot(
            'azure',
            $guard->organization,
            $guard->projectGuid,
            $item->id,
            $guard->entityId,
            $item->type
        );
        $rootId = $this->root($root, WorkItemSnapshot::fromRemote($item));
        $next = $guard->attach($root, $rootId, $guard->version, $operationId);
        global $DB;
        $DB->update(
            LinkSchema::GUARDS,
            ['roots_id' => $rootId, 'state' => 'linked',
            'version' => $next->version, 'updated_at' => time()],
            $this->criteria() + ['id' => $row['id'], 'version' => $guard->version, 'state' => 'reserved',
            'creation_operations_id' => $operationId]
        );
        if ($DB->getAffectedRows() !== 1) {
            throw new RuntimeException('The parent association changed during verification.');
        }
        $this->audit('verified created work item ' . $item->id);
        return $rootId;
    }

    /** Read only the current root ID for an already reserved creation; never disclose provider data. */
    public function creationRootId(int $operationId): ?int
    {
        $row = $this->guardRow();
        if (!$row || (int) $row['creation_operations_id'] !== $operationId) {
            throw new RuntimeException('Creation reservation is unavailable.');
        }
        return (int) $row['roots_id'] > 0 ? (int) $row['roots_id'] : null;
    }

    /** Caller must have independently verified the provider project and configured parent type. */
    public function link(RemoteRoot $root, WorkItemSnapshot $snapshot, int $expectedVersion): int
    {
        ($this->authorize)();
        if ($root->entityId !== $this->scope->entityId || $root->projectGuid !== $this->scope->projectGuid) {
            throw new RuntimeException('The work item is outside the authorized scope.');
        }
        global $DB;
        $DB->beginTransaction();
        try {
            ($this->authorize)();
            $connection = $this->boundConnection();
            if (
                $root->provider !== 'azure' || $root->organization !== strtolower($connection->fields['organization'])
                || $root->type !== $connection->fields['parent_type']
            ) {
                throw new RuntimeException('The remote identity does not match the authorized connection.');
            }
            $existing = $this->guardRow();
            if (($existing ? (int) $existing['version'] : 0) !== $expectedVersion) {
                throw new RuntimeException('The association changed; reload before confirming.');
            }
            $rootId = $this->root($root, $snapshot);
            if ($existing) {
                $guard = $this->hydrate($existing)->relink($root, $rootId, $expectedVersion);
                $DB->update(
                    LinkSchema::GUARDS,
                    ['roots_id' => $rootId, 'state' => 'linked',
                    'version' => $guard->version, 'updated_at' => time()],
                    $this->criteria() + ['id' => $existing['id'], 'version' => $expectedVersion, 'state' => 'detached']
                );
                if ($DB->getAffectedRows() !== 1) {
                    throw new RuntimeException('A concurrent association requires review.');
                }
            } else {
                $DB->insert(LinkSchema::GUARDS, $this->criteria() + [
                    'users_id' => $this->scope->userId, 'creation_operations_id' => 0, 'roots_id' => $rootId,
                    'organization' => $root->organization, 'project_guid' => $root->projectGuid,
                    'state' => 'linked', 'version' => 1, 'created_at' => time(), 'updated_at' => time(),
                ]);
            }
            $this->audit('linked work item ' . $root->remoteId);
            $DB->commit();
            return $rootId;
        } catch (Throwable $error) {
            $DB->rollBack();
            // A unique-key race rolls back the entire local transaction. It never retries a remote POST.
            throw $error;
        }
    }

    public function unlink(int $expectedVersion): void
    {
        global $DB;
        $DB->beginTransaction();
        try {
            ($this->authorize)();
            $row = $this->guardRow();
            if (!$row) {
                throw new RuntimeException('The ticket has no active association.');
            }
            $guard = $this->hydrate($row);
            // Acquire the shared row through CAS before inspecting nodes. Creation must acquire it first too.
            $DB->update(
                LinkSchema::GUARDS,
                ['version' => $guard->version + 1, 'updated_at' => time()],
                $this->criteria() + ['id' => $row['id'], 'version' => $expectedVersion, 'state' => 'linked']
            );
            if ($DB->getAffectedRows() !== 1) {
                throw new RuntimeException('A concurrent operation requires review.');
            }
            $hasPending = $this->hasPendingWork();
            $next = $guard->detach($expectedVersion, $hasPending);
            $DB->update(
                LinkSchema::GUARDS,
                ['state' => 'detached', 'version' => $next->version, 'updated_at' => time()],
                $this->criteria() + ['id' => $row['id'], 'version' => $next->version, 'state' => 'linked']
            );
            if ($DB->getAffectedRows() !== 1) {
                throw new RuntimeException('A concurrent operation requires review.');
            }
            $this->audit('unlinked local association');
            $DB->commit();
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    /** @return array<string, int> */
    private function criteria(): array
    {
        return ['entities_id' => $this->scope->entityId, 'connections_id' => $this->scope->connectionId,
            'tickets_id' => $this->scope->ticketId];
    }

    private function boundConnection(): ConnectionRecord
    {
        $connection = new ConnectionRecord();
        if (!$connection->getFromDB($this->scope->connectionId)) {
            throw new RuntimeException('Connection is unavailable.');
        }
        $catalog = json_decode((string) ($connection->fields['metadata_json'] ?? ''), true, 32, JSON_THROW_ON_ERROR);
        if (
            (int) $connection->fields['entities_id'] !== $this->scope->entityId || !is_array($catalog)
            || (int) $connection->fields['is_active'] !== 1
            || (int) $connection->fields['metadata_imported_at'] < time() - 3600
            || !hash_equals($connection->fingerprint(), (string) $connection->fields['metadata_fingerprint'])
            || strtolower((string) ($catalog['project']['id'] ?? '')) !== $this->scope->projectGuid
            || !is_string($catalog['snapshot'] ?? null)
            || !hash_equals($this->scope->connectionFingerprint, hash('sha256', $connection->fingerprint() . ':' . $catalog['snapshot']))
        ) {
            throw new RuntimeException('Connection changed before the association.');
        }
        return $connection;
    }

    /** Outer transaction required. Shared links never change field authority or the owner's snapshot. */
    private function root(RemoteRoot $root, WorkItemSnapshot $snapshot): int
    {
        global $DB;
        $row = $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => $root->identity()])->current();
        if ($row) {
            if ((int) $row['entities_id'] !== $root->entityId || $row['remote_type'] !== $root->type) {
                throw new RuntimeException('The work item cannot be shared in this scope.');
            }
            return (int) $row['id'];
        }
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('GLPI encryption key is unavailable.');
        }
        $plain = json_encode($snapshot->data(), JSON_THROW_ON_ERROR);
        $cipher = $key->encrypt($plain);
        if ($cipher === '' || hash_equals($plain, $cipher)) {
            throw new RuntimeException('Snapshot encryption failed.');
        }
        $DB->insert(LinkSchema::ROOTS, $root->identity() + [
            'entities_id' => $root->entityId, 'remote_type' => $root->type,
            'owner_tickets_id' => $this->scope->ticketId, 'users_id' => $this->scope->userId,
            'remote_revision' => $snapshot->revision, 'payload' => $cipher,
            'created_at' => time(), 'updated_at' => time(),
        ]);
        return (int) $DB->insertId();
    }

    /** @return array<string, mixed>|null */
    private function guardRow(): ?array
    {
        global $DB;
        return $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => $this->criteria()])->current();
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): TicketGuard
    {
        return new TicketGuard(
            (int) $row['entities_id'],
            (int) $row['connections_id'],
            (int) $row['tickets_id'],
            $row['organization'],
            $row['project_guid'],
            $row['state'],
            (int) $row['version'],
            (int) $row['creation_operations_id'],
            (int) $row['roots_id']
        );
    }

    private function audit(string $message): void
    {
        if (
            Log::$use_queue || !Log::history(
                $this->scope->ticketId,
                Ticket::class,
                [0, '', 'DevOps Bridge: ' . $message],
                '',
                Log::HISTORY_LOG_SIMPLE_MESSAGE
            )
        ) {
            throw new RuntimeException('Association audit could not be recorded.');
        }
    }
}
