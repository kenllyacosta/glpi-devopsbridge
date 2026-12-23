<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use GLPIKey;
use GlpiPlugin\Devopsbridge\MetadataRefresh;
use GlpiPlugin\Devopsbridge\TicketWorkPolicy;
use GlpiPlugin\Devopsbridge\WorkItemForm;
use GlpiPlugin\Devopsbridge\WorkItemHtml;
use RuntimeException;

/** Private editable suggestions, never an approval or a remote mutation capability. */
final class NativeDraftStore
{
    public const RETENTION = 604800;

    public function __construct(private readonly TicketWorkPolicy $policy, private readonly bool $append)
    {
    }

    /** @return array{rows:array,revision:string,stale:bool} */
    public function load(): array
    {
        $scope = $this->policy->scope();
        $row = $this->row($scope);
        if ($row === null) {
            return ['rows' => [], 'revision' => '0', 'stale' => false];
        }
        $stale = !hash_equals($scope->connectionFingerprint, $row['connection_fingerprint'])
            || $scope->projectGuid !== $row['project_guid'];
        if ($stale) {
            return ['rows' => [], 'revision' => $this->revision($row), 'stale' => true];
        }
        $plain = $this->key()->decrypt($row['payload']);
        if (!is_string($plain) || hash_equals($plain, $row['payload'])) {
            throw new RuntimeException('Draft decryption failed.');
        }
        $rows = WorkItemForm::rows(json_decode($plain, true, 32, JSON_THROW_ON_ERROR), $this->append ? 50 : 51);
        $this->policy->authorize();
        return ['rows' => $rows, 'revision' => $this->revision($row), 'stale' => false];
    }

    public function save(#[\SensitiveParameter] array $rows, string $expected): string
    {
        $scope = $this->policy->scope();
        $rows = WorkItemForm::rows($rows, $this->append ? 50 : 51);
        $connection = $this->policy->connection();
        $catalog = $connection->cachedMetadata();
        if ($catalog === null) {
            throw new RuntimeException('Current metadata required.');
        }
        foreach ($rows as $index => $fields) {
            $type = !$this->append && $index === 0 ? $connection->fields['parent_type'] : $connection->fields['child_type'];
            $rows[$index] = WorkItemHtml::normalize($catalog, $type, $fields);
        }
        $plain = json_encode($rows, JSON_THROW_ON_ERROR);
        if (strlen($plain) > 524288) {
            throw new RuntimeException('Draft exceeds the private storage budget.', 413);
        }
        $cipher = $this->key()->encrypt($plain);
        if ($cipher === '' || hash_equals($plain, $cipher)) {
            throw new RuntimeException('Draft encryption failed.');
        }
        $lock = NativeTicketMutex::acquireDraft($scope->userId);
        try {
            $this->policy->authorize();
            global $DB;
            $DB->delete(DraftSchema::TABLE, ['users_id' => $scope->userId, 'updated_at' => ['<', time() - self::RETENTION]]);
            $row = $this->row($scope);
            if (($row === null ? '0' : $this->revision($row)) !== $expected) {
                throw new RuntimeException('Draft changed in another tab.', 409);
            }
            $version = $row === null ? 1 : (int) $row['version'] + 1;
            if ($version > 2147483646) {
                throw new RuntimeException('Draft version requires review.');
            }
            $generation = $row['generation'] ?? bin2hex(random_bytes(16));
            $values = $scope->criteria() + ['kind' => $this->append ? 'append' : 'create', 'payload' => $cipher,
                'updated_at' => time(), 'version' => $version, 'generation' => $generation];
            if ($row === null) {
                if (
                    countElementsInTable(DraftSchema::TABLE, ['users_id' => $scope->userId]) >= 10
                    || countElementsInTable(DraftSchema::TABLE) >= 1000
                ) {
                    throw new RuntimeException('Private draft storage is full.', 507);
                }
                if (!$DB->insert(DraftSchema::TABLE, $values)) {
                    throw new RuntimeException('Unable to save draft.');
                }
            } elseif (
                !$DB->update(DraftSchema::TABLE, $values, ['id' => (int) $row['id'], 'version' => (int) $row['version']])
                || $DB->getAffectedRows() !== 1
            ) {
                throw new RuntimeException('Draft changed in another tab.', 409);
            }
            $lock->assertHeld();
            return $generation . '.' . $version;
        } finally {
            $lock->release();
        }
    }

    public function discard(string $expected): void
    {
        $scope = $this->policy->scope();
        $lock = NativeTicketMutex::acquireDraft($scope->userId);
        try {
            $this->policy->authorize();
            $row = $this->row($scope);
            if (($row === null ? '0' : $this->revision($row)) !== $expected) {
                throw new RuntimeException('Draft changed in another tab.', 409);
            }
            if ($row !== null) {
                global $DB;
                if (
                    !$DB->delete(DraftSchema::TABLE, ['id' => (int) $row['id'], 'version' => (int) $row['version']])
                    || $DB->getAffectedRows() !== 1
                ) {
                    throw new RuntimeException('Unable to discard draft.');
                }
            }
        } finally {
            $lock->release();
        }
    }

    public static function purgeExpired(\CronTask $task): void
    {
        MetadataRefresh::assertRunning($task);
        global $DB;
        $DB->delete(DraftSchema::TABLE, ['updated_at' => ['<', time() - self::RETENTION]]);
    }

    private function row(WorkScope $scope): ?array
    {
        global $DB;
        $key = $scope->identity();
        unset($key['project_guid']);
        $rows = $DB->request(['FROM' => DraftSchema::TABLE, 'WHERE' => $key
            + ['kind' => $this->append ? 'append' : 'create', 'updated_at' => ['>=', time() - self::RETENTION]], 'LIMIT' => 1]);
        return count($rows) === 1 ? $rows->current() : null;
    }

    private function key(): GLPIKey
    {
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('Encryption unavailable.');
        }
        return $key;
    }

    public static function validateRevision(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A(?:0|[0-9a-f]{32}\.[1-9][0-9]{0,9})\z/', $value)) {
            throw new \InvalidArgumentException('Invalid draft revision.');
        }
        return $value;
    }

    private function revision(array $row): string
    {
        return $row['generation'] . '.' . $row['version'];
    }
}
