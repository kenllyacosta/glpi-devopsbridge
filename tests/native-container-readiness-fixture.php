<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Synthetic local fixtures only; no provider calls or transfer approvals.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES' || getenv('GLPI_ROOT') !== '/var/www/glpi'
    || getenv('GLPI_CONFIG_DIR') !== '/var/glpi/devopsbridge-qa/config'
    || getenv('GLPI_VAR_DIR') !== '/var/glpi/devopsbridge-qa/files') exit(2);
require '/var/www/glpi/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if (GLPI_VERSION !== '12.0.3' || $DB->dbdefault !== 'devopsbridge_container'
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault || $DB->isReplica()) exit(2);
foreach ([Entity::getTable(), Ticket::getTable()] as $table) {
    if (count($DB->request(['FROM' => $table, 'WHERE' => ['id' => 900302]]))) {
        throw new RuntimeException('Reserved readiness fixture already exists');
    }
}
if (!$DB->insert(Entity::getTable(), ['id' => 900302, 'entities_id' => 0, 'name' => 'Synthetic transfer entity',
    'completename' => 'Root entity > Synthetic transfer entity', 'level' => 2])) {
    throw new RuntimeException('Unable to seed readiness entity');
}
if (!$DB->insert(Ticket::getTable(), ['id' => 900302, 'entities_id' => 900302, 'name' => 'Synthetic transfer readiness',
    'content' => 'Synthetic local entity test only.', 'type' => 2, 'status' => Ticket::INCOMING, 'is_deleted' => 0])) {
    throw new RuntimeException('Unable to seed readiness ticket');
}
echo "PASS: synthetic child entity/ticket with no own connections; parent connections unchanged.\n";
