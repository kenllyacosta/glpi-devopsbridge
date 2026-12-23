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
// CLI model add() filters fields through the current interactive actor. Seed only
// this guarded storage fixture, then let GLPI rebuild its actual ancestry/cache.
if (!$DB->insert(Entity::getTable(), ['id' => 900302, 'entities_id' => 0, 'name' => 'Synthetic transfer entity',
    'completename' => 'Synthetic transfer entity', 'level' => 2])) {
    throw new RuntimeException('Unable to seed readiness entity');
}
$entity = new Entity();
$entity->regenerateTreeUnderID(900302, true, true);
if (!$entity->getFromDB(900302) || $entity->fields['name'] !== 'Synthetic transfer entity'
    || !str_contains($entity->fields['completename'], 'Synthetic transfer entity')) {
    throw new RuntimeException('Native hierarchy fixture must have a persisted name');
}
if (!$DB->insert(Ticket::getTable(), ['id' => 900302, 'entities_id' => 900302, 'name' => 'Synthetic transfer readiness',
    'content' => 'Synthetic local entity test only.', 'type' => 2, 'status' => Ticket::INCOMING, 'is_deleted' => 0])) {
    throw new RuntimeException('Unable to seed readiness ticket');
}
// The default lab login has a root-only grant. Add a real native assignment for this
// synthetic child; web callers must still derive and check it from GLPI's database.
$admin = new User();
if (!$admin->getFromDBByCrit(['name' => 'glpi'])) throw new RuntimeException('Expected disposable administrator');
$assigned = false;
foreach ($DB->request(['FROM' => Profile_User::getTable(), 'WHERE' => [
    'users_id' => (int) $admin->getID(), 'entities_id' => 0,
]]) as $grant) {
    $profile = new Profile();
    if (!$profile->getFromDB((int) $grant['profiles_id']) || $profile->fields['interface'] !== 'central') continue;
    $assignment = new Profile_User();
    if (!$assignment->add(['users_id' => (int) $admin->getID(), 'profiles_id' => (int) $grant['profiles_id'],
        'entities_id' => 900302, 'is_recursive' => 0, 'is_dynamic' => 0])) {
        throw new RuntimeException('Unable to authorize synthetic child-entity read');
    }
    $assigned = true;
}
if (!$assigned) throw new RuntimeException('Expected central administrator assignment');
echo "PASS: synthetic child entity/ticket with no own connections; parent connections unchanged.\n";
