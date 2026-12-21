<?php

// SPDX-License-Identifier: GPL-3.0-or-later
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if ($root !== '/var/www/devopsbridge-lab/glpi' || getenv('GLPI_CONFIG_DIR') !== $root . '/tests/config'
    || getenv('GLPI_VAR_DIR') !== $root . '/tests/files') exit(2);
require $root . '/vendor/autoload.php';
global $kernel, $DB, $CFG_GLPI;
$kernel = new Glpi\Kernel\Kernel(); $kernel->boot();
if (GLPI_VERSION !== '12.0.3' || $DB->dbdefault !== 'devopsbridge_catalog_lifecycle'
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault || $DB->isReplica()) exit(2);
$class = new ReflectionClass(GlpiPlugin\Devopsbridge\NativeExecutionState::class);
if (realpath($class->getFileName()) !== $root . '/plugins/devopsbridge/src/NativeExecutionState.php') exit(2);
$plugin = new Plugin();
if (!$plugin->getFromDBByCrit(['directory' => 'devopsbridge']) || (int) $plugin->fields['state'] !== Plugin::ACTIVATED) exit(2);
$originalPlugin = $plugin->fields;
$originalMode = Config::getConfigurationValues('core', ['plugins_execution_mode']);
$originalCache = $CFG_GLPI['plugins_execution_mode'] ?? null;
$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    if (!$ok) throw new RuntimeException('Native execution fence invariant failed.');
    ++$checks;
};
$deny = static function () use ($check): void {
    try { GlpiPlugin\Devopsbridge\NativeExecutionState::check(); }
    catch (RuntimeException) { $check(true); return; }
    $check(false);
};
GlpiPlugin\Devopsbridge\NativeExecutionState::check();
try {
    Config::setConfigurationValues('core', ['plugins_execution_mode' => Plugin::EXECUTION_MODE_ON]);
    GlpiPlugin\Devopsbridge\NativeExecutionState::check(); $check(true);
    foreach ([Plugin::EXECUTION_MODE_SUSPENDED_MANUALLY, Plugin::EXECUTION_MODE_SUSPENDED_BY_UPDATE, 'unsupported'] as $mode) {
        Config::setConfigurationValues('core', ['plugins_execution_mode' => $mode]);
        $CFG_GLPI['plugins_execution_mode'] = Plugin::EXECUTION_MODE_ON; // Deliberately stale request cache.
        $deny();
    }
    Config::deleteConfigurationValues('core', ['plugins_execution_mode']);
    GlpiPlugin\Devopsbridge\NativeExecutionState::check(); $check(true);
    $check($plugin->update(['id' => $plugin->getID(), 'state' => Plugin::NOTACTIVATED]));
    $deny();
} finally {
    $plugin->update(['id' => (int) $originalPlugin['id'], 'state' => $originalPlugin['state']]);
    if ($originalMode) Config::setConfigurationValues('core', $originalMode);
    else Config::deleteConfigurationValues('core', ['plugins_execution_mode']);
    if ($originalCache === null) unset($CFG_GLPI['plugins_execution_mode']);
    else $CFG_GLPI['plugins_execution_mode'] = $originalCache;
}
$check($plugin->getFromDB((int) $originalPlugin['id']) && $plugin->fields === $originalPlugin);
$check(Config::getConfigurationValues('core', ['plugins_execution_mode']) === $originalMode);
GlpiPlugin\Devopsbridge\NativeExecutionState::check(); $check(true);
echo "PASS: $checks isolated current execution-state fence checks; stale cache ignored, original state restored.\n";
