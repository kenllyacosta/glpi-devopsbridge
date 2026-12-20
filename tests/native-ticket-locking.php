<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Storage-only experiment. No native authorization or ticket business-update acceptance.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true)) exit(2);
$config = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/config' : $root . '/tests/config';
$files = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/files' : $root . '/tests/files';
if (getenv('GLPI_CONFIG_DIR') !== $config || getenv('GLPI_VAR_DIR') !== $files) exit(2);
require $root . '/vendor/autoload.php';
global $kernel;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
global $DB;
if (GLPI_VERSION !== '12.0.3'
    || !in_array($DB->dbdefault, ['devopsbridge_catalog_lifecycle', 'devopsbridge_ci', 'devopsbridge_container'], true)
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault
    || (($root === '/var/www/glpi') !== ($DB->dbdefault === 'devopsbridge_container'))) {
    throw new RuntimeException('Explicit isolated locking database required');
}
const LOCKING_TICKET = 901090;
const LOCKING_NAME = 'Synthetic ticket row locking experiment';
function lockingRow(): array
{
    global $DB;
    $row = $DB->request(['FROM' => 'glpi_tickets', 'WHERE' => ['id' => LOCKING_TICKET]])->current();
    if (!$row || $row['name'] !== LOCKING_NAME) throw new RuntimeException('Expected synthetic locking row');
    return $row;
}
function lockingRead($stream): string
{
    // Check PHP's buffered data before polling the descriptor: two messages may
    // arrive together even when the OS pipe no longer has unread bytes.
    stream_set_blocking($stream, false);
    $deadline = microtime(true) + 8;
    $line = '';
    do {
        $part = fgets($stream);
        if ($part !== false) {
            $line .= $part;
            if (str_ends_with($line, "\n")) return trim($line);
        }
        if (feof($stream)) throw new RuntimeException('Locking contender ended unexpectedly');
        $read = [$stream]; $write = []; $except = [];
        if (stream_select($read, $write, $except, 0, 50000) === false) {
            throw new RuntimeException('Cannot poll locking contender');
        }
    } while (microtime(true) < $deadline);
    throw new RuntimeException('Locking contender timed out');
}
if (($argv[1] ?? '') === '--writer') {
    lockingRow();
    echo "READY\n"; flush();
    if (trim((string) fgets(STDIN)) !== 'GO') exit(3);
    echo "ATTEMPT\n"; flush();
    $DB->beginTransaction();
    $DB->update('glpi_tickets', ['status' => 2], ['id' => LOCKING_TICKET]);
    $DB->commit();
    echo "COMMITTED\n";
    exit(0);
}
$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) throw new RuntimeException('Native ticket locking invariant failed');
};
$running = [];
$start = static function () use (&$running, $check): int {
    $process = proc_open([PHP_BINARY, __FILE__, '--writer'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot launch locking contender');
    $running[] = [$process, $pipes];
    $index = array_key_last($running);
    $check(lockingRead($pipes[1]) === 'READY');
    fwrite($pipes[0], "GO\n"); fflush($pipes[0]);
    $check(lockingRead($pipes[1]) === 'ATTEMPT');
    return $index;
};
$finish = static function (int $index) use (&$running, $check): void {
    [$process, $pipes] = $running[$index];
    $check(lockingRead($pipes[1]) === 'COMMITTED');
    fclose($pipes[0]); fclose($pipes[1]);
    $error = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $check(proc_close($process) === 0 && $error === '');
    unset($running[$index]);
};
$existing = $DB->request(['FROM' => 'glpi_tickets', 'WHERE' => ['id' => LOCKING_TICKET]])->current();
if ($existing) throw new RuntimeException('Reserved locking fixture must not already exist');
$created = false; $transaction = false;
try {
    $DB->insert('glpi_tickets', ['id' => LOCKING_TICKET, 'name' => LOCKING_NAME, 'entities_id' => 0,
        'status' => 1, 'type' => 2, 'is_deleted' => 0, 'content' => 'Synthetic storage-only locking fixture']);
    $created = true;
    $original = lockingRow();
    // A native parameterized identity UPDATE must lock without changing any column.
    $DB->beginTransaction(); $transaction = true;
    $DB->update('glpi_tickets', ['id' => LOCKING_TICKET], ['id' => LOCKING_TICKET]);
    $check($DB->getAffectedRows() === 0);
    $check(lockingRow() === $original);
    $index = $start();
    $read = [$running[$index][1][1]]; $write = []; $except = [];
    $check(stream_select($read, $write, $except, 0, 250000) === 0);
    $ticket = new Ticket();
    $check($ticket->getFromDB(LOCKING_TICKET) && (int) $ticket->fields['status'] === 1);
    $DB->commit(); $transaction = false;
    $finish($index);
    $after = lockingRow();
    $check((int) $after['status'] === 2);
    $after['status'] = $original['status'];
    $check($after === $original);

    // Diagnostic: observe whether a pre-lock consistent read remains stale.
    $DB->update('glpi_tickets', ['status' => 1], ['id' => LOCKING_TICKET]);
    $DB->beginTransaction(); $transaction = true;
    $check((int) lockingRow()['status'] === 1);
    $index = $start(); $finish($index);
    $DB->update('glpi_tickets', ['id' => LOCKING_TICKET], ['id' => LOCKING_TICKET]);
    $snapshotBeforeLockIsStale = (int) lockingRow()['status'] === 1;
    $DB->rollBack(); $transaction = false;
    $check((int) lockingRow()['status'] === 2);

    // With no prior snapshot, lock-before-read must expose the committed current row.
    $DB->beginTransaction(); $transaction = true;
    $DB->update('glpi_tickets', ['id' => LOCKING_TICKET], ['id' => LOCKING_TICKET]);
    $ticket = new Ticket();
    $check($ticket->getFromDB(LOCKING_TICKET) && (int) $ticket->fields['status'] === 2);
    $DB->rollBack(); $transaction = false;
    $DB->update('glpi_tickets', ['status' => 1], ['id' => LOCKING_TICKET]);
    $check(lockingRow() === $original);
    echo 'Pre-lock consistent-read snapshot stale: ' . ($snapshotBeforeLockIsStale ? 'YES' : 'NO') . "\n";
    echo "PASS: $checks native independent-process ticket row locking checks; storage-only experiment.\n";
} finally {
    if ($transaction) $DB->rollBack();
    foreach ($running as [$process, $pipes]) {
        proc_terminate($process);
        foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
        proc_close($process);
    }
    if ($created) $DB->delete('glpi_tickets', ['id' => LOCKING_TICKET, 'name' => LOCKING_NAME]);
}
