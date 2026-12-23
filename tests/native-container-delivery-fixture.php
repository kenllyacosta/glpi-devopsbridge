<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Storage-only read-view fixture. Destroyed with the disposable container volume.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES'
    || getenv('GLPI_ROOT') !== '/var/www/glpi'
    || getenv('GLPI_CONFIG_DIR') !== '/var/glpi/devopsbridge-qa/config'
    || getenv('GLPI_VAR_DIR') !== '/var/glpi/devopsbridge-qa/files') exit(2);
require '/var/www/glpi/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel(); $kernel->boot();
if (GLPI_VERSION !== '12.0.3' || $DB->dbdefault !== 'devopsbridge_container'
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault || $DB->isReplica()) exit(2);
if (count($DB->request(['FROM' => Ticket::getTable(), 'WHERE' => ['id' => 900099]]))) {
    throw new RuntimeException('Reserved disposable delivery UI fixture already exists.');
}
if (!$DB->insert(Ticket::getTable(), ['id' => 900099, 'entities_id' => 0, 'status' => 1, 'type' => 2, 'is_deleted' => 0,
    'name' => 'DevOps Bridge synthetic delivery view', 'content' => '<p>Synthetic <strong>authored description</strong>.</p>'])) {
    throw new RuntimeException('Unable to create disposable delivery UI fixture.');
}
echo "PASS: reserved synthetic delivery view ticket 900099 seeded in disposable container only.\n";
$fields = [];
foreach (['System.Title' => 'string', 'System.Description' => 'html'] as $reference => $type) {
    $fields[] = ['reference' => $reference, 'name' => $reference, 'type' => $type, 'writable' => true,
        'required' => true, 'read_only' => false, 'allowed_values' => [], 'structured_values' => false];
}
$fields[] = ['reference' => 'System.Tags', 'name' => 'Tags', 'type' => 'string', 'writable' => true,
    'required' => false, 'read_only' => false, 'allowed_values' => [], 'structured_values' => false];
foreach (['System.State' => 'string', 'System.AreaPath' => 'treePath', 'System.IterationPath' => 'treePath',
    'Custom.Required' => 'string', 'Custom.Estimate' => 'double'] as $reference => $type) {
    $fields[] = ['reference' => $reference, 'name' => $reference, 'type' => $type, 'writable' => true,
        'required' => $reference === 'Custom.Required', 'read_only' => false, 'default_value' => null,
        'allowed_values' => [], 'structured_values' => false];
}
$catalog = ['parent_type' => 'User Story', 'child_type' => 'Task',
    'project' => ['id' => '11111111-1111-4111-8111-111111111111', 'name' => 'Synthetic story defaults'],
    'snapshot' => str_repeat('e', 64), 'parent_supported' => true, 'child_supported' => true,
    'selected_types' => ['User Story' => ['fields' => $fields, 'states' => [['name' => 'New'], ['name' => 'Active']]],
        'Task' => ['fields' => $fields, 'states' => [['name' => 'New'], ['name' => 'Active']]]],
    'routing' => ['areas' => [['path' => 'Synthetic story defaults'], ['path' => 'Synthetic story defaults\\Squad']],
        'iterations' => [['path' => 'Synthetic story defaults'], ['path' => 'Synthetic story defaults\\Sprint 1']], 'teams' => []]];
$record = new GlpiPlugin\Devopsbridge\ConnectionRecord();
if ($record->getFromDB(900100)) throw new RuntimeException('Reserved synthetic defaults connection exists');
if (!$DB->insert($record::getTable(), ['id' => 900100, 'entities_id' => 0, 'name' => 'Synthetic story defaults',
    'organization' => 'sandbox', 'project' => 'Synthetic story defaults', 'auth_type' => 'pat',
    'credential' => (new GLPIKey())->encrypt('nonworking-synthetic-fixture'), 'is_active' => 1,
    'allow_ticket_transfer' => 1, 'parent_type' => 'User Story', 'child_type' => 'Task',
    'metadata_json' => json_encode($catalog, JSON_THROW_ON_ERROR), 'metadata_imported_at' => time()])) {
    throw new RuntimeException('Unable to seed synthetic defaults connection');
}
$record->getFromDB(900100);
$DB->update($record::getTable(), ['metadata_fingerprint' => $record->fingerprint()], ['id' => 900100]);
if (count($DB->request(['FROM' => Ticket::getTable(), 'WHERE' => ['id' => 900098]]))) {
    throw new RuntimeException('Reserved private draft fixture exists');
}
$DB->insert(Ticket::getTable(), ['id' => 900098, 'entities_id' => 0, 'status' => 1, 'type' => 2, 'is_deleted' => 0,
    'name' => 'Synthetic private draft fixture', 'content' => '<p>Synthetic description for private drafts.</p>']);
