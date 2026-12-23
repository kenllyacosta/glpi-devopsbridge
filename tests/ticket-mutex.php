<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace Glpi\DBAL {
    final class QueryExpression
    {
        public function __construct(public string $expression, public ?string $alias = null, public array $values = []) {}
    }
}
namespace {
    // Failure/ownership policy only. Native SQL/engine behavior is tested independently.
    final class DBmysql
    {
        public string $dbdefault = 'synthetic';
        public int $connection = 1;
        public int $acquisitions = 0;
        public int $releases = 0;
        public bool $failRelease = false;
        public bool $replica = false;
        public array $locks = [];
        public function isReplica(): bool { return $this->replica; }
        public function getLock(string $name): bool
        {
            ++$this->acquisitions;
            $full = $this->dbdefault . '.' . $name;
            if (isset($this->locks[$full])) return false;
            $this->locks[$full] = $this->connection;
            return true;
        }
        public function releaseLock(string $name): bool
        {
            ++$this->releases;
            $full = $this->dbdefault . '.' . $name;
            if ($this->failRelease || ($this->locks[$full] ?? null) !== $this->connection) return false;
            unset($this->locks[$full]);
            return true;
        }
        public function request(array $query): object
        {
            $name = $query['FROM']->values[0] ?? null;
            return new class (['connection_id' => $this->connection, 'lock_owner' => $name === null ? null : ($this->locks[$name] ?? null)]) {
                public function __construct(private array $row) {}
                public function current(): array { return $this->row; }
            };
        }
    }
    require dirname(__DIR__) . '/tools/bootstrap.php';
    use GlpiPlugin\Devopsbridge\Persistence\NativeTicketMutex;
    $checks = 0;
    $check = static function (bool $ok) use (&$checks): void {
        ++$checks;
        if (!$ok) throw new RuntimeException('Mutex ownership policy failed');
    };
    $denied = static function (callable $action) use ($check): void {
        try { $action(); } catch (InvalidArgumentException | RuntimeException) { $check(true); return; }
        throw new RuntimeException('Unsafe mutex token accepted');
    };
    $DB = new DBmysql();
    foreach ([0, -1, 2147483648] as $id) $denied(static fn() => NativeTicketMutex::acquire($id));
    $check($DB->acquisitions === 0);
    $DB->replica = true;
    $denied(static fn() => NativeTicketMutex::acquire(1));
    $check($DB->acquisitions === 0);
    $DB->replica = false;
    $a = NativeTicketMutex::acquire(1);
    $b = NativeTicketMutex::acquire(1);
    $check($DB->acquisitions === 1);
    $a->assertHeld(); $b->assertHeld();
    $a->release(); $a->release();
    $check($DB->releases === 0);
    $denied(static fn() => $a->assertHeld());
    $b->release();
    $check($DB->releases === 1 && $DB->locks === []);

    $DB->dbdefault = str_repeat('a', 53);
    $a = NativeTicketMutex::acquire(2147483647); $a->release();
    $DB->dbdefault = str_repeat('a', 54);
    $before = $DB->acquisitions;
    $denied(static fn() => NativeTicketMutex::acquire(2147483647));
    $check($DB->acquisitions === $before);
    $DB->dbdefault = 'synthetic';
    $tokens = [];
    for ($i = 0; $i < 32; ++$i) $tokens[] = NativeTicketMutex::acquire(2);
    $denied(static fn() => NativeTicketMutex::acquire(2));
    foreach ($tokens as $token) $token->release();
    $check($DB->locks === []);

    $a = NativeTicketMutex::acquire(3);
    $DB->locks = [];
    $before = $DB->acquisitions;
    $denied(static fn() => $a->assertHeld());
    $denied(static fn() => NativeTicketMutex::acquire(3));
    $check($DB->acquisitions === $before);
    NativeTicketMutex::cleanup();
    $a = NativeTicketMutex::acquire(3); $a->release();

    $a = NativeTicketMutex::acquire(4);
    $DB->failRelease = true;
    $denied(static fn() => $a->release());
    $denied(static fn() => NativeTicketMutex::acquire(4));
    $DB->failRelease = false;
    NativeTicketMutex::cleanup();
    $check($DB->locks === []);

    $a = NativeTicketMutex::acquire(5);
    $DB->locks = []; ++$DB->connection;
    $denied(static fn() => $a->assertHeld());
    $denied(static fn() => NativeTicketMutex::acquire(5));
    NativeTicketMutex::cleanup();
    $a = NativeTicketMutex::acquire(5); $a->release();
    $check($DB->locks === []);

    $a = NativeTicketMutex::acquire(6);
    $DB->dbdefault = 'different';
    $denied(static fn() => $a->assertHeld());
    $DB->dbdefault = 'synthetic';
    NativeTicketMutex::cleanup();
    $check($DB->locks === []);
    $denied(static fn() => serialize($a));
    ob_start(); var_dump($a); $debug = ob_get_clean();
    $check(!str_contains($debug, 'synthetic') && !str_contains($debug, 'dbf.'));
    $a = NativeTicketMutex::acquire(7);
    $originalDB = $DB;
    $DB = new DBmysql();
    $denied(static fn() => $a->assertHeld());
    $DB = $originalDB;
    NativeTicketMutex::cleanup();
    $check($DB->locks === []);
    $ticketLock = NativeTicketMutex::acquire(77);
    $metadataLock = NativeTicketMutex::acquireMetadata(77);
    $check(count($DB->locks) === 2);
    $ticketLock->assertHeld();
    $metadataLock->assertHeld();
    $ticketLock->release();
    $metadataLock->release();
    $check($DB->locks === []);
    echo "PASS: $checks isolated mutex ownership/failure checks; native behavior separate.\n";
}
