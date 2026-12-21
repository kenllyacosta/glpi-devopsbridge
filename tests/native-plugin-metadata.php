<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Same-version metadata upgrade in the explicitly isolated clone; no provider calls.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if ($root !== '/var/www/devopsbridge-lab/glpi'
    || getenv('GLPI_CONFIG_DIR') !== $root . '/tests/config'
    || getenv('GLPI_VAR_DIR') !== $root . '/tests/files') exit(2);
require $root . '/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if (GLPI_VERSION !== '12.0.3' || $DB->dbdefault !== 'devopsbridge_catalog_lifecycle'
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault) exit(2);
require_once Plugin::getPhpDir('devopsbridge') . '/hook.php';
$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    if (!$ok) throw new RuntimeException('Native plugin metadata invariant failed.');
    ++$checks;
};
$check(realpath((new ReflectionFunction('plugin_devopsbridge_install'))->getFileName())
    === realpath(Plugin::getPhpDir('devopsbridge') . '/hook.php'));
$plugin = new Plugin();
$check($plugin->getFromDBByCrit(['directory' => 'devopsbridge']));
$id = $plugin->getID();
$before = $plugin->fields;
$others = array_values(iterator_to_array($DB->request(['FROM' => Plugin::getTable(),
    'WHERE' => ['NOT' => ['directory' => 'devopsbridge']], 'ORDER' => ['id ASC']])));
$connections = array_values(iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\ConnectionRecord::getTable(),
    'ORDER' => ['id ASC']])));
$users = countElementsInTable(User::getTable());
$check($plugin->update(['id' => $id, 'homepage' => '']));
$check(plugin_devopsbridge_install());
$check($plugin->getFromDB($id));
$check($plugin->fields['homepage'] === plugin_version_devopsbridge()['homepage']);
$check(array_diff_key($before, ['homepage' => true]) === array_diff_key($plugin->fields, ['homepage' => true]));
$upgraded = $plugin->fields;
$check(plugin_devopsbridge_install());
$check($plugin->getFromDB($id) && $plugin->fields === $upgraded);
$check($others === array_values(iterator_to_array($DB->request(['FROM' => Plugin::getTable(),
    'WHERE' => ['NOT' => ['directory' => 'devopsbridge']], 'ORDER' => ['id ASC']]))));
$check($connections === array_values(iterator_to_array($DB->request(['FROM' => GlpiPlugin\Devopsbridge\ConnectionRecord::getTable(),
    'ORDER' => ['id ASC']]))));
$check(countElementsInTable(User::getTable()) === $users);
echo "PASS: $checks isolated same-version metadata/install checks; other plugins, connections and native users preserved.\n";
