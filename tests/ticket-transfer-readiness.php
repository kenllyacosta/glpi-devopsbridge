<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Isolated adapter regression tests. Native GLPI acceptance is separate.
namespace {
    const READ = 1;
    const UPDATE = 2;
    function __(string $text, string $domain = ''): string { return $text; }
    final class Session
    {
        public static bool $create = true;
        public static function getCurrentInterface(): string { return 'central'; }
        public static function haveRight(string $right, int $level): bool { return self::$create; }
    }
    final class Ticket
    {
        public array $fields = ['entities_id' => 7, 'is_deleted' => 0];
        public bool $update = true;
        public function can(int $id, int $right): bool { return $this->update; }
    }
}
namespace GlpiPlugin\Devopsbridge {
    final class TicketAccess
    {
        public static bool $allowed = true;
        public static \Ticket $ticket;
        public static function check(int $id): \Ticket
        {
            if (!self::$allowed) { throw new \RuntimeException('denied'); }
            return self::$ticket;
        }
    }
    final class ConnectionRecord
    {
        public static array $record = ['id' => 10, 'entities_id' => 7, 'is_active' => 1, 'allow_ticket_transfer' => 1];
        public static ?array $catalog = ['parent_supported' => true, 'child_supported' => true];
        public static array $criteria = [];
        public static bool $movedDuringRead = false;
        public array $fields = [];
        public function getFromDBByCrit(array $criteria): bool
        {
            self::$criteria[] = $criteria;
            if (array_diff_assoc($criteria, self::$record)) { return false; }
            $this->fields = self::$record;
            if (self::$movedDuringRead) { $this->fields['entities_id'] = 99; }
            return true;
        }
        public function cachedMetadata(): ?array { return self::$catalog; }
    }
}
namespace {
    require dirname(__DIR__) . '/tools/bootstrap.php';
    use GlpiPlugin\Devopsbridge\ConnectionRecord;
    use GlpiPlugin\Devopsbridge\TicketAccess;
    use GlpiPlugin\Devopsbridge\TicketTransferReadiness;
    TicketAccess::$ticket = new Ticket();
    $count = 0;
    $check = static function (bool $result) use (&$count): void {
        ++$count;
        if (!$result) { throw new RuntimeException('Readiness regression failed: ' . $count); }
    };
    $inspect = static fn(): array => array_column(TicketTransferReadiness::inspect(1, 10), null, 'key');
    $check(TicketTransferReadiness::inspect(1, 0) === [] && ConnectionRecord::$criteria === []);
    $rows = $inspect();
    $check(count($rows) === 5 && !in_array(false, array_column($rows, 'ready'), true));
    $check(ConnectionRecord::$criteria[0] === ['id' => 10, 'entities_id' => 7]);
    $check(array_unique(array_column($rows, 'hint')) === ['']);
    Session::$create = false;
    $check(!$inspect()['permissions']['ready']);
    Session::$create = true;
    TicketAccess::$ticket->update = false;
    $check(!$inspect()['permissions']['ready']);
    TicketAccess::$ticket->update = true;
    TicketAccess::$ticket->fields['is_deleted'] = 1;
    $check(!$inspect()['permissions']['ready']);
    TicketAccess::$ticket->fields['is_deleted'] = 0;
    ConnectionRecord::$record['allow_ticket_transfer'] = 0;
    $rows = $inspect();
    $check(!$rows['transfer']['ready'] && $rows['metadata']['ready'] && $rows['transfer']['hint'] !== '');
    ConnectionRecord::$record['allow_ticket_transfer'] = 1;
    ConnectionRecord::$record['is_active'] = 0;
    $check(!$inspect()['active']['ready']);
    ConnectionRecord::$record['is_active'] = 1;
    ConnectionRecord::$catalog = null;
    $rows = $inspect();
    $check(!$rows['metadata']['ready'] && !$rows['types']['ready']);
    ConnectionRecord::$catalog = ['parent_supported' => true, 'child_supported' => false];
    $rows = $inspect();
    $check($rows['metadata']['ready'] && !$rows['types']['ready']);
    ConnectionRecord::$record['entities_id'] = 0;
    $check($inspect() === []);
    ConnectionRecord::$record['entities_id'] = 7;
    ConnectionRecord::$movedDuringRead = true;
    $check($inspect() === []);
    TicketAccess::$allowed = false;
    try {
        $inspect();
        $check(false);
    } catch (RuntimeException $error) {
        $check($error->getMessage() === 'denied');
    }
    echo "PASS: $count isolated readiness checks; no native GLPI/Azure execution.\n";
}
