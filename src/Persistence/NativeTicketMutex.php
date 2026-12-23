<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use DBmysql;
use Glpi\DBAL\QueryExpression;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** Native per-connection advisory lock only; no authorization or transaction ownership. */
final class NativeTicketMutex
{
    /** @var array<string, array{db:DBmysql,database:string,connection:int,name:string,count:int,failed:bool}> */
    private static array $owned = [];
    private static bool $shutdownRegistered = false;
    private bool $released = false;

    private function __construct(private readonly string $key)
    {
    }

    public static function acquire(int $ticketId): self
    {
        return self::acquireNamed($ticketId, 'dbf.');
    }

    public static function acquireMetadata(int $connectionId): self
    {
        return self::acquireNamed($connectionId, 'dbm.');
    }

    public static function acquireDraft(int $userId): self
    {
        return self::acquireNamed($userId, 'dbd.');
    }

    private static function acquireNamed(int $ticketId, string $prefix): self
    {
        global $DB;
        if ($ticketId < 1 || $ticketId > 2147483647) {
            throw new InvalidArgumentException('A native ticket ID is required.');
        }
        if ($DB->isReplica()) {
            throw new RuntimeException('Field coordination requires the native primary database.');
        }
        $name = $prefix . base_convert((string) $ticketId, 10, 36);
        // DBmysql prepends the database name. MySQL advisory names have a 64-byte limit.
        if (strlen($DB->dbdefault . '.' . $name) > 64) {
            throw new RuntimeException('The database name exceeds the native field-lock budget.');
        }
        $key = spl_object_id($DB) . ':' . $DB->dbdefault . ':' . $name;
        try {
            $connection = self::connectionId($DB, isset(self::$owned[$key]) ? $name : null);
        } catch (Throwable $error) {
            if (isset(self::$owned[$key])) {
                self::$owned[$key]['failed'] = true;
            }
            throw $error;
        }
        if (isset(self::$owned[$key])) {
            if (self::$owned[$key]['connection'] !== $connection) {
                self::$owned[$key]['failed'] = true;
                throw new RuntimeException('The native ticket lock requires review.');
            }
            if (self::$owned[$key]['failed'] || self::$owned[$key]['count'] >= 32) {
                throw new RuntimeException('The native ticket lock requires review.');
            }
            ++self::$owned[$key]['count'];
        } else {
            if (!$DB->getLock($name)) {
                throw new RuntimeException('A concurrent ticket update requires a fresh attempt.');
            }
            self::$owned[$key] = ['db' => $DB, 'database' => $DB->dbdefault, 'connection' => $connection,
                'name' => $name, 'count' => 1, 'failed' => false];
        }
        if (!self::$shutdownRegistered) {
            register_shutdown_function(self::cleanup(...));
            self::$shutdownRegistered = true;
        }
        return new self($key);
    }

    /** Every token releases once; nested callers share one native acquisition. */
    public function release(): void
    {
        if ($this->released) {
            return;
        }
        $this->assertHeld();
        $this->released = true;
        if (--self::$owned[$this->key]['count'] !== 0) {
            return;
        }
        $entry = self::$owned[$this->key];
        // Poison ownership before I/O so a caught release exception cannot grant a new token.
        self::$owned[$this->key]['failed'] = true;
        if (!$entry['db']->releaseLock($entry['name'])) {
            throw new RuntimeException('The native ticket lock could not be released.');
        }
        unset(self::$owned[$this->key]);
    }

    /** Call again immediately before protected writes; cached ownership is not sufficient. */
    public function assertHeld(): void
    {
        global $DB;
        if ($this->released || !isset(self::$owned[$this->key]) || self::$owned[$this->key]['failed']) {
            throw new RuntimeException('The native ticket lock ownership changed.');
        }
        $entry = self::$owned[$this->key];
        try {
            if (
                $DB !== $entry['db'] || $entry['db']->dbdefault !== $entry['database']
                || self::connectionId($entry['db'], $entry['name']) !== $entry['connection']
            ) {
                throw new RuntimeException('The native database connection changed.');
            }
        } catch (Throwable $error) {
            self::$owned[$this->key]['failed'] = true;
            throw $error;
        }
    }

    /** Covers failed/no-op native update paths that do not emit ITEM_UPDATE. */
    public static function cleanup(): void
    {
        foreach (self::$owned as $key => $entry) {
            try {
                if (
                    $entry['db']->dbdefault === $entry['database']
                    && self::connectionId($entry['db'], $entry['name']) === $entry['connection']
                ) {
                    $entry['db']->releaseLock($entry['name']);
                }
            } catch (Throwable) {
                // Connection closure also releases native advisory locks. Never expose DB errors.
            }
            unset(self::$owned[$key]);
        }
    }

    private static function connectionId(DBmysql $database, ?string $ownedName = null): int
    {
        // Native query builders require FROM; the fixed derived function reads no table
        // and therefore does not establish an InnoDB consistent-read snapshot.
        $owner = $ownedName === null ? 'NULL' : 'IS_USED_LOCK(?)';
        $parameters = $ownedName === null ? [] : [$database->dbdefault . '.' . $ownedName];
        $row = $database->request(['SELECT' => ['connection_id', 'lock_owner'],
            'FROM' => new QueryExpression(
                '(SELECT CONNECTION_ID() AS connection_id, ' . $owner . ' AS lock_owner) AS dbf_connection',
                null,
                $parameters
            )])->current();
        $id = $row['connection_id'] ?? null;
        if (!is_int($id) || $id < 1) {
            throw new RuntimeException('The native database connection cannot be identified.');
        }
        if ($ownedName !== null && ($row['lock_owner'] ?? null) !== $id) {
            throw new RuntimeException('The native ticket advisory lock was lost.');
        }
        return $id;
    }

    /** @return array<string, bool> */
    public function __debugInfo(): array
    {
        return ['released' => $this->released];
    }

    private function __clone(): void
    {
    }

    public function __serialize(): array
    {
        throw new RuntimeException('Native ticket lock tokens cannot be serialized.');
    }

    public function __unserialize(array $data): void
    {
        throw new RuntimeException('Native ticket lock tokens cannot be restored.');
    }
}
