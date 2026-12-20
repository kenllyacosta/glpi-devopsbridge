<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use Closure;
use GLPIKey;
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\Sync\ObservedHierarchy;
use GlpiPlugin\Devopsbridge\Sync\ProcessStates;
use Log;
use RuntimeException;
use Ticket;
use Throwable;

/** No provider capability and no generic CRUD. All state is bound to a native ticket/root/entity. */
final class NativeObservationStore
{
    private readonly Closure $authorize;

    /** @param callable():void $authorize Fresh native rights/root policy, including revocations. */
    public function __construct(private readonly WorkScope $scope, callable $authorize)
    {
        $this->authorize = Closure::fromCallable($authorize);
    }

    /** The caller must derive root/version from the native policy before provider reads. */
    public function save(#[\SensitiveParameter] ObservedHierarchy $observation, int $rootId, int $expectedGuardVersion): int
    {
        ($this->authorize)();
        global $DB;
        $DB->beginTransaction();
        try {
            (new NativeLinkStore($this->scope, $this->authorize))->fenceAppend($rootId, $expectedGuardVersion);
            [$root, $connection] = $this->root($rootId, true);
            $catalog = $connection->cachedMetadata();
            if (
                $catalog === null || !preg_match('/\A[0-9a-f]{64}\z/D', (string) ($catalog['snapshot'] ?? ''))
                || $observation->parent->id !== (int) $root['remote_id'] || $observation->parent->type !== $root['remote_type']
            ) {
                throw new RuntimeException('Observation does not match the authorized root/process.');
            }
            $process = ProcessStates::fromCatalog($catalog, $connection->fields['parent_type'], $connection->fields['child_type']);
            $process->validate($observation);
            foreach ($observation->children as $child) {
                if ($child->type !== $connection->fields['child_type']) {
                    throw new RuntimeException('An observed child has an unconfigured type.');
                }
            }
            $existing = $DB->request(['FROM' => ObservationSchema::SNAPSHOTS,
                'WHERE' => ['roots_id' => $rootId, 'entities_id' => $this->scope->entityId]])->current();
            $changed = true;
            if ($existing) {
                $previous = $this->decode($existing, $root);
                $changed = $observation->succeeds($previous['observation']) || $existing['metadata_snapshot'] !== $catalog['snapshot'];
            }
            if ($existing && ((int) $existing['version'] < 1 || (int) $existing['version'] >= PHP_INT_MAX)) {
                throw new RuntimeException('Observation version requires review.');
            }
            $version = $existing ? (int) $existing['version'] + 1 : 1;
            if ($version < 1) {
                throw new RuntimeException('Observation version cannot advance.');
            }
            $now = time();
            $values = ['entities_id' => $this->scope->entityId, 'roots_id' => $rootId,
                'connections_id' => $this->scope->connectionId, 'users_id' => $this->scope->userId,
                'version' => $version, 'remote_revision' => $observation->parent->snapshot->revision,
                'metadata_snapshot' => $catalog['snapshot'], 'checked_at' => $now,
                'payload' => $this->encrypt(['version' => 1, 'hierarchy' => $observation->data(), 'process' => $process->data()])];
            if ($existing) {
                $DB->update(ObservationSchema::SNAPSHOTS, $values, ['id' => $existing['id'], 'roots_id' => $rootId,
                    'entities_id' => $this->scope->entityId, 'version' => $existing['version']]);
                if ($DB->getAffectedRows() !== 1) {
                    throw new RuntimeException('A concurrent observation requires a fresh read.');
                }
            } else {
                $DB->insert(ObservationSchema::SNAPSHOTS, $values);
            }
            $this->updateRoot($root, $observation->parent->snapshot, $now);
            $DB->insert(ObservationSchema::HISTORY, ['entities_id' => $this->scope->entityId, 'roots_id' => $rootId,
                'connections_id' => $this->scope->connectionId, 'tickets_id' => $this->scope->ticketId,
                'users_id' => $this->scope->userId, 'remote_revision' => $observation->parent->snapshot->revision,
                'observation_version' => $version, 'result' => $changed ? 'observed' : 'unchanged', 'checked_at' => $now]);
            if (
                Log::$use_queue || !Log::history(
                    $this->scope->ticketId,
                    Ticket::class,
                    [0, '', 'DevOps Bridge: observed work item ' . (int) $root['remote_id'] . ' version ' . $version],
                    '',
                    Log::HISTORY_LOG_SIMPLE_MESSAGE
                )
            ) {
                throw new RuntimeException('Observation audit could not be recorded.');
            }
            $DB->commit();
            return $version;
        } catch (Throwable $error) {
            $DB->rollBack();
            throw $error;
        }
    }

    /** Read historical cache through a fresh VIEW/ticket policy; never acquires provider credentials.
     * @return array{observation:ObservedHierarchy, process:ProcessStates, version:int, checked_at:int}|null
     */
    public function current(int $rootId): ?array
    {
        [$root] = $this->root($rootId, false);
        global $DB;
        $row = $DB->request(['FROM' => ObservationSchema::SNAPSHOTS,
            'WHERE' => ['roots_id' => $rootId, 'entities_id' => $this->scope->entityId]])->current();
        return $row ? $this->decode($row, $root) + ['version' => (int) $row['version'], 'checked_at' => (int) $row['checked_at']] : null;
    }

    /** @return list<array<string, mixed>> */
    public function history(): array
    {
        ($this->authorize)();
        if (!Rights::allowed(Rights::HISTORY)) {
            throw new RuntimeException('Observation history is not authorized.');
        }
        global $DB;
        return array_values(iterator_to_array($DB->request(['SELECT' => ['result', 'checked_at', 'remote_revision', 'observation_version'],
            'FROM' => ObservationSchema::HISTORY, 'WHERE' => ['entities_id' => $this->scope->entityId,
                'tickets_id' => $this->scope->ticketId, 'connections_id' => $this->scope->connectionId],
            'ORDER' => ['id DESC'], 'LIMIT' => 100])));
    }

    /** @return array{array<string, mixed>, ConnectionRecord} */
    private function root(int $rootId, bool $write): array
    {
        ($this->authorize)();
        global $DB;
        $guard = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['entities_id' => $this->scope->entityId,
            'connections_id' => $this->scope->connectionId, 'tickets_id' => $this->scope->ticketId,
            'roots_id' => $rootId, 'state' => 'linked']])->current();
        $root = $rootId > 0 ? $DB->request(['FROM' => LinkSchema::ROOTS,
            'WHERE' => ['id' => $rootId, 'entities_id' => $this->scope->entityId]])->current() : null;
        $connection = new ConnectionRecord();
        if (
            !$guard || !$root || !$connection->getFromDB($this->scope->connectionId)
            || (int) $connection->fields['entities_id'] !== $this->scope->entityId || $root['provider'] !== 'azure'
            || $root['organization'] !== $guard['organization'] || $root['project_guid'] !== $guard['project_guid']
            || $root['project_guid'] !== $this->scope->projectGuid
        ) {
            throw new RuntimeException('Observation root is not accessible.');
        }
        if ($write) {
            $catalog = $connection->cachedMetadata();
            $owner = $DB->request(['SELECT' => ['id', 'entities_id', 'is_deleted'], 'FROM' => Ticket::getTable(),
                'WHERE' => ['id' => (int) $root['owner_tickets_id']]])->current();
            if (
                $catalog === null || (int) ($connection->fields['sync_enabled'] ?? 0) !== 1
                || !hash_equals(
                    $this->scope->connectionFingerprint,
                    hash('sha256', $connection->fingerprint() . ':' . $catalog['snapshot'])
                )
                || $root['organization'] !== strtolower($connection->fields['organization'])
                || strtolower($catalog['project']['id']) !== $this->scope->projectGuid
                || $root['remote_type'] !== $connection->fields['parent_type']
                || !$owner || (int) $owner['entities_id'] !== $this->scope->entityId
                || (int) $owner['is_deleted'] !== 0
                || count($DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => ['entities_id' => $this->scope->entityId,
                    'tickets_id' => (int) $root['owner_tickets_id'], 'roots_id' => $rootId, 'state' => 'linked'], 'LIMIT' => 1])) !== 1
            ) {
                throw new RuntimeException('The observation connection or source owner requires review.');
            }
        }
        return [$root, $connection];
    }

    /** @param array<string, mixed> $row
     * @param array<string, mixed> $root
     * @return array{observation:ObservedHierarchy, process:ProcessStates}
     */
    private function decode(array $row, array $root): array
    {
        $data = $this->decrypt($row['payload']);
        if (!is_array($data) || count($data) !== 3 || ($data['version'] ?? null) !== 1) {
            throw new RuntimeException('Saved observation schema requires review.');
        }
        $observation = ObservedHierarchy::fromData($data['hierarchy'] ?? null);
        $process = ProcessStates::fromData($data['process'] ?? null);
        $process->validate($observation);
        if (
            $observation->parent->id !== (int) $root['remote_id'] || $observation->parent->type !== $root['remote_type']
            || $observation->parent->snapshot->revision !== (int) $row['remote_revision']
        ) {
            throw new RuntimeException('Saved observation identity does not match its root.');
        }
        return ['observation' => $observation, 'process' => $process];
    }

    /** @param array<string, mixed> $root */
    private function updateRoot(array $root, WorkItemSnapshot $snapshot, int $now): void
    {
        if ($snapshot->revision < (int) $root['remote_revision']) {
            throw new RuntimeException('The root already has a newer provider revision.');
        }
        if ($snapshot->revision === (int) $root['remote_revision']) {
            $old = $this->decrypt($root['payload']);
            if (
                !is_array($old) || count($old) !== 3 || !is_int($old['revision'] ?? null)
                || $old['revision'] !== (int) $root['remote_revision'] || !is_string($old['title'] ?? null)
                || !is_string($old['state'] ?? null) || ($old['title'] !== '' && $old['title'] !== $snapshot->title)
                || ($old['state'] !== '' && $old['state'] !== $snapshot->state)
            ) {
                throw new RuntimeException('Conflicting content at the same root revision.');
            }
        }
        global $DB;
        $DB->update(
            LinkSchema::ROOTS,
            ['remote_revision' => $snapshot->revision,
            'payload' => $this->encrypt($snapshot->data()), 'updated_at' => $now],
            ['id' => $root['id'], 'entities_id' => $this->scope->entityId, 'remote_revision' => $root['remote_revision']]
        );
        if ($DB->getAffectedRows() !== 1) {
            throw new RuntimeException('A concurrent root observation requires review.');
        }
    }

    private function decrypt(#[\SensitiveParameter] string $cipher): mixed
    {
        $plain = $this->key()->decrypt($cipher);
        if (!is_string($plain) || hash_equals($plain, $cipher) || strlen($plain) > 2097152) {
            throw new RuntimeException('Encrypted observation is unavailable.');
        }
        try {
            return json_decode($plain, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException('Encrypted observation requires review.');
        }
    }

    /** @param array<string, mixed> $data */
    private function encrypt(#[\SensitiveParameter] array $data): string
    {
        $plain = json_encode($data, JSON_THROW_ON_ERROR);
        if (strlen($plain) > 2097152) {
            throw new RuntimeException('Observation exceeds its storage budget.');
        }
        $cipher = $this->key()->encrypt($plain);
        if ($cipher === '' || hash_equals($plain, $cipher)) {
            throw new RuntimeException('Observation encryption failed.');
        }
        return $cipher;
    }

    private function key(): GLPIKey
    {
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('GLPI encryption key is unavailable.');
        }
        return $key;
    }
}
