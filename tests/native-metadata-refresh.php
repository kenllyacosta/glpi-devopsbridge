<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Scheduler integration only, isolated synthetic database; no provider requests.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true)) exit(2);
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if (GLPI_VERSION !== '12.0.3'
    || !in_array($DB->dbdefault, ['devopsbridge_container', 'devopsbridge_catalog_lifecycle'], true)
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault) exit(2);

use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\MetadataRefresh;

$checks = 0;
$check = static function (bool $condition) use (&$checks): void {
    ++$checks;
    if (!$condition) throw new RuntimeException('Native metadata scheduler invariant failed');
};
$denied = static function (callable $call) use ($check): void {
    $blocked = false;
    try { $call(); } catch (RuntimeException) { $blocked = true; }
    $check($blocked);
};
$task = new CronTask();
$check($task->getFromDBbyName(MetadataRefresh::class, 'RefreshMetadata'));
$check((int) $task->fields['frequency'] === 900);
$check((int) $task->fields['state'] === CronTask::STATE_WAITING);
$check($DB->fieldExists(ConnectionRecord::getTable(), 'metadata_attempted_at', false));
$denied(static fn() => MetadataRefresh::assertRunning($task));
$denied(static fn() => ConnectionRecord::refreshScheduled($task, 1, microtime(true) + 60));

$originalMode = (int) $task->fields['mode'];
$originalFrequency = (int) $task->fields['frequency'];
$originalFlags = [];
foreach ($DB->request(['SELECT' => ['id', 'is_active'], 'FROM' => ConnectionRecord::getTable()]) as $row) {
    $originalFlags[(int) $row['id']] = (int) $row['is_active'];
}
try {
    $DB->update(CronTask::getTable(), ['frequency' => 300, 'mode' => CronTask::MODE_EXTERNAL], ['id' => $task->getID()]);
    require_once Plugin::getPhpDir('devopsbridge') . '/hook.php';
    $check(plugin_devopsbridge_install());
    $check($task->getFromDB($task->getID()));
    $check((int) $task->fields['frequency'] === 300 && (int) $task->fields['mode'] === CronTask::MODE_EXTERNAL);
    $check(countElementsInTable(CronTask::getTable(), ['itemtype' => MetadataRefresh::class, 'name' => 'RefreshMetadata']) === 1);
    foreach ($originalFlags as $id => $flag) $DB->update(ConnectionRecord::getTable(), ['is_active' => 0], ['id' => $id]);
    $result = CronTask::launch(-CronTask::MODE_EXTERNAL, 1, 'RefreshMetadata');
    $check($result === 'RefreshMetadata');
    $check($task->getFromDB($task->getID()));
    $check((int) $task->fields['state'] === CronTask::STATE_WAITING);
    $check((int) $task->fields['lastcode'] === 0);
} finally {
    foreach ($originalFlags as $id => $flag) $DB->update(ConnectionRecord::getTable(), ['is_active' => $flag], ['id' => $id]);
    $DB->update(CronTask::getTable(), ['frequency' => $originalFrequency, 'mode' => $originalMode], ['id' => $task->getID()]);
}
echo "PASS: $checks native metadata scheduler checks (synthetic, no provider calls)\n";
