<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Load the exact installed candidate, then run synthetic transport fixtures, never Azure.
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
$installed = realpath(Plugin::getPhpDir('devopsbridge'));
if ($installed !== $root . '/plugins/devopsbridge') exit(2);
foreach (['Provider\\Azure\\DeliveryValue', 'Provider\\Azure\\PipelineReader',
    'Provider\\Azure\\RepositoryReader', 'Provider\\Azure\\ArtifactRelations',
    'Contract\\PipelineServiceInterface', 'Contract\\RepositoryServiceInterface'] as $name) {
    $class = new ReflectionClass('GlpiPlugin\\Devopsbridge\\' . $name);
    if (realpath($class->getFileName()) !== $installed . '/src/' . str_replace('\\', '/', $name) . '.php') {
        throw new RuntimeException('Installed delivery reader provenance mismatch.');
    }
}
require __DIR__ . '/delivery-readers.php';
echo "PASS: native clone bootstrap and six installed class/interface provenance checks. No provider or native item writes.\n";
