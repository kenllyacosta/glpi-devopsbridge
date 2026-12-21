<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Native advisory-lock experiment only. No ticket or remote data is changed.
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
    throw new RuntimeException('Explicit isolated mutex database required');
}

use GlpiPlugin\Devopsbridge\Persistence\NativeTicketMutex;

$reflection = new ReflectionClass(NativeTicketMutex::class);
if (realpath($reflection->getFileName()) !== realpath(Plugin::getPhpDir('devopsbridge') . '/src/Persistence/NativeTicketMutex.php')) {
    throw new RuntimeException('Mutex must load from installed candidate bytes');
}
const MUTEX_TICKET = 901090;
if (in_array($argv[1] ?? '', ['--try', '--abandon'], true)) {
    try {
        $token = NativeTicketMutex::acquire(MUTEX_TICKET);
    } catch (RuntimeException $error) {
        if ($error->getMessage() !== 'A concurrent ticket update requires a fresh attempt.') throw $error;
        echo "BUSY\n";
        exit(0);
    }
    if ($argv[1] === '--try') $token->release();
    echo "ACQUIRED\n";
    exit(0);
}
$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) throw new RuntimeException('Native advisory mutex invariant failed');
};
$denied = static function (callable $action) use ($check): void {
    try {
        $action();
    } catch (InvalidArgumentException | RuntimeException) {
        $check(true);
        return;
    }
    throw new RuntimeException('Unsafe mutex operation accepted');
};
$contender = static function (string $mode = '--try') use ($check): string {
    $process = proc_open([PHP_BINARY, __FILE__, $mode],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot launch mutex contender');
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $output = ''; $error = ''; $deadline = microtime(true) + 8;
    do {
        $output .= stream_get_contents($pipes[1]);
        $error .= stream_get_contents($pipes[2]);
        if (feof($pipes[1]) && feof($pipes[2])) break;
        usleep(10000);
    } while (microtime(true) < $deadline);
    if (!feof($pipes[1]) || !feof($pipes[2])) {
        proc_terminate($process);
        fclose($pipes[1]); fclose($pipes[2]); proc_close($process);
        throw new RuntimeException('Mutex contender timed out');
    }
    fclose($pipes[1]); fclose($pipes[2]);
    $check(proc_close($process) === 0 && $error === '');
    return trim($output);
};
$transaction = false;
try {
    foreach ([0, -1, 2147483648] as $bad) $denied(static fn() => NativeTicketMutex::acquire($bad));
    $first = NativeTicketMutex::acquire(MUTEX_TICKET);
    $nested = NativeTicketMutex::acquire(MUTEX_TICKET);
    $check($contender() === 'BUSY');
    $first->release();
    $check($contender() === 'BUSY');
    $first->release();
    $check($contender() === 'BUSY');
    $nested->release();
    $check($contender() === 'ACQUIRED');

    $token = NativeTicketMutex::acquire(MUTEX_TICKET);
    $token->assertHeld();
    $DB->beginTransaction(); $transaction = true;
    $DB->commit(); $transaction = false;
    $check($contender() === 'BUSY');
    $DB->beginTransaction(); $transaction = true;
    $DB->rollBack(); $transaction = false;
    $check($contender() === 'BUSY');
    $denied(static fn() => serialize($token));
    $token->release();
    $check($contender('--abandon') === 'ACQUIRED');
    $check($contender() === 'ACQUIRED');

    $tokens = [];
    for ($index = 0; $index < 32; ++$index) $tokens[] = NativeTicketMutex::acquire(MUTEX_TICKET);
    $denied(static fn() => NativeTicketMutex::acquire(MUTEX_TICKET));
    foreach (array_reverse($tokens) as $held) $held->release();
    $check($contender() === 'ACQUIRED');

    $token = NativeTicketMutex::acquire(MUTEX_TICKET);
    NativeTicketMutex::cleanup();
    $check($contender() === 'ACQUIRED');
    $denied(static fn() => $token->release());

    $token = NativeTicketMutex::acquire(MUTEX_TICKET);
    $check((bool) $DB->releaseLock('dbf.' . base_convert((string) MUTEX_TICKET, 10, 36)));
    $denied(static fn() => $token->assertHeld());
    $denied(static fn() => NativeTicketMutex::acquire(MUTEX_TICKET));
    NativeTicketMutex::cleanup();
    $check($contender() === 'ACQUIRED');

    $token = NativeTicketMutex::acquire(MUTEX_TICKET);
    $DB->connect();
    $denied(static fn() => $token->assertHeld());
    $denied(static fn() => NativeTicketMutex::acquire(MUTEX_TICKET));
    NativeTicketMutex::cleanup();
    $check($contender() === 'ACQUIRED');
    $token = NativeTicketMutex::acquire(MUTEX_TICKET);
    $token->assertHeld(); $token->release();
    echo "PASS: $checks native advisory mutex contention/reentrancy/transaction/shutdown checks; no mutations.\n";
} finally {
    if ($transaction) $DB->rollBack();
    NativeTicketMutex::cleanup();
}
