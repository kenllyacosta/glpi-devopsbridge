<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use Closure;
use GLPIKey;
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Contract\WorkItemReaderInterface;
use GlpiPlugin\Devopsbridge\Work\AuthorizationRenewal;
use Log;
use RuntimeException;
use Ticket;
use Throwable;

/** Review saved work with a GET-only provider. No payload/state/remote-ID mutation capability. */
final class NativeWorkAuthorization
{
    private readonly Closure $authorize;

    /** @param callable():void $authorize Fresh native VIEW/CREATE and ticket/entity/connection rights. */
    public function __construct(private readonly WorkScope $scope, callable $authorize, private readonly WorkItemReaderInterface $reader)
    {
        $this->authorize = Closure::fromCallable($authorize);
    }

    /** @return array<string, mixed> */
    public function preview(int $operationId): array
    {
        [$operation, $guard, $nodes, $connection] = $this->inspect($operationId);
        $parent = $nodes[0];
        $remote = null;
        if ((int) $parent['remote_id'] > 0) {
            $remote = $this->reader->get((int) $parent['remote_id']);
            if ($remote->id !== (int) $parent['remote_id'] || $remote->type !== $parent['type']) {
                throw new RuntimeException('The saved parent identity no longer matches Azure DevOps.');
            }
        }
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('GLPI encryption key is unavailable.');
        }
        $rows = [];
        foreach ($nodes as $node) {
            $fields = [];
            if ($node['state'] !== 'completed') {
                $plain = $key->decrypt($node['payload']);
                if (!is_string($plain) || hash_equals($plain, $node['payload'])) {
                    throw new RuntimeException('Approved payload could not be decrypted.');
                }
                $fields = json_decode($plain, true, 32, JSON_THROW_ON_ERROR);
                if (!is_array($fields)) {
                    throw new RuntimeException('Approved payload is invalid.');
                }
                foreach ($fields as $name => $value) {
                    if (!is_string($name) || !is_scalar($value)) {
                        throw new RuntimeException('Approved payload is invalid.');
                    }
                }
            }
            $rows[] = ['sequence' => (int) $node['sequence'], 'type' => $node['type'], 'state' => $node['state'],
                'remote_id' => (int) $node['remote_id'], 'fields' => $fields];
        }
        return ['operation_id' => $operationId, 'authorization_revision' => (int) $operation['authorization_revision'],
            'guard_version' => (int) $guard['version'], 'organization' => $connection->fields['organization'],
            'project' => $this->scope->projectGuid, 'nodes' => $rows,
            'parent_revision' => $remote?->revision ?? 0, 'digest' => $this->digest($operation, $guard, $nodes)];
    }

    /** Confirmation repeats GET verification, then fences the unchanged local approval atomically. */
    public function renew(int $operationId, string $expectedDigest, int $expectedParentRevision): void
    {
        $preview = $this->preview($operationId);
        if (!hash_equals($preview['digest'], $expectedDigest) || $preview['parent_revision'] !== $expectedParentRevision) {
            throw new RuntimeException('The authorization preview changed; review it again.');
        }
        global $DB;
        $DB->beginTransaction();
        try {
            [$operation, $guard, $nodes] = $this->inspect($operationId);
            $DB->update(LinkSchema::GUARDS, ['version' => (int) $guard['version'] + 1, 'updated_at' => time()], [
                'id' => (int) $guard['id'], 'entities_id' => $this->scope->entityId, 'connections_id' => $this->scope->connectionId,
                'tickets_id' => $this->scope->ticketId, 'version' => (int) $guard['version'], 'state' => $guard['state'],
            ]);
            if ($DB->getAffectedRows() !== 1) {
                throw new RuntimeException('A concurrent action changed the authorization review.');
            }
            // Read again after obtaining the same guard CAS used by claim/send/unlink.
            [$current, $currentGuard, $currentNodes] = $this->inspect($operationId);
            $currentGuard['version'] = $guard['version'];
            $currentGuard['updated_at'] = $guard['updated_at'];
            if (!hash_equals($expectedDigest, $this->digest($current, $currentGuard, $currentNodes))) {
                throw new RuntimeException('Pending work changed before authorization could be renewed.');
            }
            $authorization = $this->authorization($operation)->renew(
                $this->scope->connectionFingerprint,
                $this->scope->userId,
                (int) $operation['authorization_revision'],
                $this->leaseStates($nodes),
                time()
            );
            $DB->update(WorkSchema::OPERATIONS, [
                'authorization_fingerprint' => $authorization->fingerprint, 'authorization_revision' => $authorization->revision,
                'authorization_users_id' => $this->scope->userId, 'authorization_reviewed_at' => time(),
            ], $this->scope->identity() + ['id' => $operationId, 'authorization_revision' => (int) $operation['authorization_revision'],
                'authorization_fingerprint' => $operation['authorization_fingerprint']]);
            if ($DB->getAffectedRows() !== 1) {
                throw new RuntimeException('The authorization revision changed.');
            }
            if (
                Log::$use_queue || !Log::history(
                    $this->scope->ticketId,
                    Ticket::class,
                    [0, '', 'DevOps Bridge: authorization renewed for operation ' . $operationId . ' revision ' . $authorization->revision],
                    '',
                    Log::HISTORY_LOG_SIMPLE_MESSAGE
                )
            ) {
                throw new RuntimeException('Authorization renewal audit could not be recorded.');
            }
            $DB->commit();
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    /** @return array{array<string, mixed>, array<string, mixed>, list<array<string, mixed>>, ConnectionRecord} */
    private function inspect(int $operationId): array
    {
        ($this->authorize)();
        global $DB;
        $operation = $operationId > 0 ? $DB->request(['FROM' => WorkSchema::OPERATIONS,
            'WHERE' => $this->scope->identity() + ['id' => $operationId]])->current() : null;
        $guard = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['entities_id' => $this->scope->entityId,
            'connections_id' => $this->scope->connectionId, 'tickets_id' => $this->scope->ticketId]])->current();
        $connection = new ConnectionRecord();
        if (!$operation || !$guard || !$connection->getFromDB($this->scope->connectionId)) {
            throw new RuntimeException('Work authorization is not accessible.');
        }
        $catalog = $connection->cachedMetadata();
        if (
            $catalog === null || (int) $connection->fields['entities_id'] !== $this->scope->entityId
            || (int) $connection->fields['is_active'] !== 1 || (int) $connection->fields['allow_ticket_transfer'] !== 1
            || strtolower((string) $catalog['project']['id']) !== $this->scope->projectGuid
            || !hash_equals($this->scope->connectionFingerprint, hash('sha256', $connection->fingerprint() . ':' . $catalog['snapshot']))
            || $guard['organization'] !== strtolower($connection->fields['organization'])
            || $guard['project_guid'] !== $this->scope->projectGuid
            || !in_array($guard['state'], ['reserved', 'linked'], true)
        ) {
            throw new RuntimeException('The immutable origin or current connection requires review.');
        }
        $kind = $operation['kind'];
        if (
            ($kind === 'create' && (int) $guard['creation_operations_id'] !== $operationId)
            || ($kind === 'append' && ($guard['state'] !== 'linked' || (int) $operation['roots_id'] < 1
                || (int) $guard['roots_id'] !== (int) $operation['roots_id'])) || !in_array($kind, ['create', 'append'], true)
        ) {
            throw new RuntimeException('The original operation association cannot be replaced.');
        }
        $nodes = array_values(iterator_to_array($DB->request(['FROM' => WorkSchema::NODES,
            'WHERE' => ['operations_id' => $operationId], 'ORDER' => ['sequence ASC'], 'LIMIT' => 52])));
        $authorization = $this->authorization($operation);
        $authorization->renew(
            $this->scope->connectionFingerprint,
            $this->scope->userId,
            $authorization->revision,
            $this->leaseStates($nodes),
            time()
        );
        foreach ($nodes as $index => $node) {
            if ((int) $node['sequence'] !== $index || $node['type'] !== $connection->fields[$index === 0 ? 'parent_type' : 'child_type']) {
                throw new RuntimeException('Saved node types no longer match the configured process.');
            }
        }
        if ((int) $operation['roots_id'] > 0) {
            $root = (new NativeLinkStore($this->scope, $this->authorize))->linkedParent();
            if ($root['root_id'] !== (int) $operation['roots_id'] || $root['identity']->remoteId !== (int) $nodes[0]['remote_id']) {
                throw new RuntimeException('The saved parent root changed.');
            }
        }
        return [$operation, $guard, $nodes, $connection];
    }

    /** @param array<string, mixed> $operation */
    private function authorization(array $operation): AuthorizationRenewal
    {
        return new AuthorizationRenewal(
            $operation['authorization_fingerprint'],
            (int) $operation['authorization_revision'],
            (int) $operation['users_id']
        );
    }

    /** @param list<array<string, mixed>> $nodes
     * @return list<array{state:string, lease_until:int}>
     */
    private function leaseStates(array $nodes): array
    {
        return array_map(static fn(array $node): array => ['state' => $node['state'], 'lease_until' => (int) $node['lease_until']], $nodes);
    }

    /** @param array<string, mixed> $operation
     * @param array<string, mixed> $guard
     * @param list<array<string, mixed>> $nodes
     */
    private function digest(array $operation, array $guard, array $nodes): string
    {
        return hash('sha256', json_encode([$this->scope->criteria(), $operation, $guard, $nodes], JSON_THROW_ON_ERROR));
    }
}
