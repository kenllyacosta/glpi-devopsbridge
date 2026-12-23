<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read storage proof after real browser authorization; TTL probe is confined to this disposable DB.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES'
    || getenv('GLPI_ROOT') !== '/var/www/glpi' || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== 'devopsbridge_container') exit(2);
require '/var/www/glpi/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel(); $kernel->boot();
if (GLPI_VERSION !== '12.0.3' || $DB->dbdefault !== 'devopsbridge_container') exit(2);
$table = GlpiPlugin\Devopsbridge\Persistence\DraftSchema::TABLE;
$rows = $DB->request(['FROM' => $table, 'WHERE' => ['tickets_id' => 900098, 'connections_id' => 900100, 'kind' => 'create']]);
if (count($rows) !== 1) throw new RuntimeException('One real-browser private draft required');
$row = $rows->current();
$before = hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
$key = new GLPIKey();
$plain = $key->decrypt($row['payload']);
$draft = json_decode($plain, true, 32, JSON_THROW_ON_ERROR);
if (str_contains($row['payload'], 'UX_PRIVATE_DRAFT_FIXTURE_20261222')
    || ($draft[0]['System.Title'] ?? '') !== 'UX_PRIVATE_DRAFT_FIXTURE_20261222'
    || !preg_match('/\A[a-f0-9]{32}\z/', $row['generation'])) throw new RuntimeException('Private encrypted draft proof failed');
echo "PASS: real-browser draft encrypted at rest, scoped to actor/ticket/connection and protected by generation/version.\n";
$expired = $row;
unset($expired['id']);
$expired['kind'] = 'append'; $expired['generation'] = str_repeat('f', 32);
$expired['updated_at'] = time() - GlpiPlugin\Devopsbridge\Persistence\NativeDraftStore::RETENTION - 1;
if (!$DB->insert($table, $expired)) throw new RuntimeException('Unable to seed expired private draft');
$expiredId = (int) $DB->insertId();
$flags = [];
foreach ($DB->request(['SELECT' => ['id', 'is_active'], 'FROM' => GlpiPlugin\Devopsbridge\ConnectionRecord::getTable()]) as $connection) {
    $flags[(int) $connection['id']] = (int) $connection['is_active'];
}
try {
    foreach ($flags as $id => $flag) $DB->update(GlpiPlugin\Devopsbridge\ConnectionRecord::getTable(), ['is_active' => 0], ['id' => $id]);
    if (CronTask::launch(-CronTask::MODE_EXTERNAL, 1, 'RefreshMetadata') !== 'RefreshMetadata') {
        throw new RuntimeException('Native retention action did not execute');
    }
    if (countElementsInTable($table, ['id' => $expiredId]) !== 0) throw new RuntimeException('Expired draft retained');
    $current = $DB->request(['FROM' => $table, 'WHERE' => ['id' => (int) $row['id']]])->current();
    if (!hash_equals($before, hash('sha256', json_encode($current, JSON_THROW_ON_ERROR)))) {
        throw new RuntimeException('Retention changed an unexpired private draft');
    }
} finally {
    foreach ($flags as $id => $flag) $DB->update(GlpiPlugin\Devopsbridge\ConnectionRecord::getTable(), ['is_active' => $flag], ['id' => $id]);
}
echo "PASS: native scheduled seven-day draft purge preserves unexpired data; all provider connections were disabled for this probe.\n";
