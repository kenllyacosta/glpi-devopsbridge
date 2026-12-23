<?php

// SPDX-License-Identifier: GPL-3.0-or-later
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true)) exit(2);
$config = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/config' : $root . '/tests/config';
$files = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/files' : $root . '/tests/files';
if (getenv('GLPI_CONFIG_DIR') !== $config || getenv('GLPI_VAR_DIR') !== $files) exit(2);
require $root . '/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel(); $kernel->boot();
if (GLPI_VERSION !== '12.0.3'
    || $DB->dbdefault !== ($root === '/var/www/glpi' ? 'devopsbridge_container' : 'devopsbridge_catalog_lifecycle')
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault) exit(2);
$installed = realpath(Plugin::getPhpDir('devopsbridge'));
if (!in_array($installed, [$root . '/plugins/devopsbridge', '/var/glpi/marketplace/devopsbridge'], true)) exit(2);
foreach (['Provider\\Azure\\LinkedPullRequests', 'Provider\\Azure\\ArtifactRelations', 'Provider\\Azure\\RepositoryReader',
    'Provider\\Azure\\DeliveryValue', 'NativeExecutionState', 'TicketDeliveries', 'Provider\\Azure\\LinkedPipelineRun'] as $name) {
    $class = new ReflectionClass('GlpiPlugin\\Devopsbridge\\' . $name);
    if (realpath($class->getFileName()) !== $installed . '/src/' . str_replace('\\', '/', $name) . '.php') exit(2);
}
require __DIR__ . '/linked-delivery.php';
require __DIR__ . '/linked-pipeline.php';
echo "PASS: native clone bootstrap and seven installed linked-delivery class provenance checks. Synthetic transport only.\n";
