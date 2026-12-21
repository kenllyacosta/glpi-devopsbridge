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
    'name' => 'DevOps Bridge synthetic delivery view', 'content' => 'Synthetic read-view fixture; no customer data.'])) {
    throw new RuntimeException('Unable to create disposable delivery UI fixture.');
}
echo "PASS: reserved synthetic delivery view ticket 900099 seeded in disposable container only.\n";
