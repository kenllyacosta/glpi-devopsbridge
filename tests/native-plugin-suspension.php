<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Native lifecycle/history experiment in an isolated clone; never a mutation authorization proof.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true)) exit(2);
$config = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/config' : $root . '/tests/config';
$files = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/files' : $root . '/tests/files';
if (getenv('GLPI_CONFIG_DIR') !== $config || getenv('GLPI_VAR_DIR') !== $files) exit(2);
require $root . '/vendor/autoload.php';

global $kernel, $DB, $CFG_GLPI, $PLUGIN_HOOKS;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if (GLPI_VERSION !== '12.0.3'
    || !in_array($DB->dbdefault, ['devopsbridge_catalog_lifecycle', 'devopsbridge_ci', 'devopsbridge_container'], true)
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault
    || (($root === '/var/www/glpi') !== ($DB->dbdefault === 'devopsbridge_container'))
    || $DB->isReplica() || Log::$use_queue) exit(2);

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    if (!$ok) throw new RuntimeException('Isolated native suspension invariant failed.');
    ++$checks;
};
$plugin = new Plugin();
$check($plugin->getFromDBByCrit(['directory' => 'devopsbridge']) && (int) $plugin->fields['state'] === Plugin::ACTIVATED);
foreach ($DB->request(['FROM' => Plugin::getTable(), 'WHERE' => ['state' => Plugin::ACTIVATED]]) as $active) {
    $check($active['directory'] === 'devopsbridge');
}
$check(!$plugin->isPluginsExecutionSuspended());
$criteria = ['context' => 'core', 'name' => 'plugins_execution_mode'];
$original = $DB->request(['FROM' => Config::getTable(), 'WHERE' => $criteria])->current();
$check(!$original || $original['value'] === Plugin::EXECUTION_MODE_ON);
$originalClock = $_SESSION['glpi_currenttime'] ?? null;
$hook = Glpi\Plugin\Hooks::POST_PLUGIN_ENABLE;
$originalHook = $PLUGIN_HOOKS[$hook]['devopsbridge'] ?? null;
$calls = 0;
$PLUGIN_HOOKS[$hook]['devopsbridge'] = static function () use (&$calls): void { ++$calls; };
$history = static function () use ($DB): array {
    $row = $DB->request(['SELECT' => ['id', 'old_value', 'new_value', 'date_mod'], 'FROM' => Log::getTable(),
        'WHERE' => ['itemtype' => Config::class, 'items_id' => 1,
            'old_value' => ['LIKE', 'plugins_execution_mode %']], 'ORDER' => ['id DESC'], 'LIMIT' => 1])->current();
    return $row ?: ['id' => 0, 'old_value' => '', 'new_value' => '', 'date_mod' => ''];
};
try {
    $_SESSION['glpi_currenttime'] = '2026-12-21 00:00:00';
    if (!$original) Config::setConfigurationValues('core', ['plugins_execution_mode' => Plugin::EXECUTION_MODE_ON]);
    $baseline = $history();
    $before = $DB->request(['FROM' => Config::getTable(), 'WHERE' => $criteria])->current();
    $check($before !== null && $before['value'] === Plugin::EXECUTION_MODE_ON);
    Plugin::doHook($hook, 'devopsbridge');
    $check($calls === 1);
    $last = $baseline;
    for ($round = 0; $round < 2; ++$round) {
        $check($plugin->suspendAllPluginsExecution());
        $check($plugin->isPluginsExecutionSuspended());
        $suspended = $DB->request(['FROM' => Config::getTable(), 'WHERE' => $criteria])->current();
        $check($suspended['value'] === Plugin::EXECUTION_MODE_SUSPENDED_MANUALLY);
        Plugin::doHook($hook, 'devopsbridge');
        $check($calls === $round + 1);
        $during = $history();
        $check((int) $during['id'] > (int) $last['id']);
        $check($during['new_value'] === Plugin::EXECUTION_MODE_SUSPENDED_MANUALLY);
        $check($plugin->resumeAllPluginsExecution());
        $check(!$plugin->isPluginsExecutionSuspended());
        Plugin::doHook($hook, 'devopsbridge');
        $check($calls === $round + 2);
        $after = $DB->request(['FROM' => Config::getTable(), 'WHERE' => $criteria])->current();
        $check($after['id'] === $before['id'] && $after['value'] === $before['value']);
        $last = $history();
        $check((int) $last['id'] > (int) $during['id'] && $last['new_value'] === Plugin::EXECUTION_MODE_ON);
        $check($last['date_mod'] === $during['date_mod']);
        $check($plugin->getFromDBByCrit(['directory' => 'devopsbridge']) && (int) $plugin->fields['state'] === Plugin::ACTIVATED);
    }
    $check((int) $last['id'] > (int) $baseline['id']);
} finally {
    if ($original) Config::setConfigurationValues('core', ['plugins_execution_mode' => $original['value']]);
    else Config::deleteConfigurationValues('core', ['plugins_execution_mode']);
    if ($originalHook !== null) $PLUGIN_HOOKS[$hook]['devopsbridge'] = $originalHook;
    else unset($PLUGIN_HOOKS[$hook]['devopsbridge']);
    if ($originalClock === null) unset($_SESSION['glpi_currenttime']);
    else $_SESSION['glpi_currenttime'] = $originalClock;
}
$restored = $DB->request(['FROM' => Config::getTable(), 'WHERE' => $criteria])->current();
$check($restored === $original);
$check(!$plugin->isPluginsExecutionSuspended());
echo "PASS: $checks isolated native suspension/history checks; same-value/same-second cycles observed; no ticket or Azure writes.\n";
