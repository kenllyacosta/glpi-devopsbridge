<?php

// SPDX-License-Identifier: GPL-3.0-or-later
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if ($root !== '/var/www/devopsbridge-lab/glpi' || getenv('GLPI_CONFIG_DIR') !== $root . '/tests/config'
    || getenv('GLPI_VAR_DIR') !== $root . '/tests/files') exit(2);
require $root . '/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel(); $kernel->boot();
if (GLPI_VERSION !== '12.0.3' || $DB->dbdefault !== 'devopsbridge_catalog_lifecycle'
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault) exit(2);
foreach (['Provider\\Azure\\LinkedPullRequests', 'Provider\\Azure\\ArtifactRelations', 'Provider\\Azure\\RepositoryReader',
    'Provider\\Azure\\DeliveryValue', 'NativeExecutionState', 'TicketDeliveries'] as $name) {
    $class = new ReflectionClass('GlpiPlugin\\Devopsbridge\\' . $name);
    if (realpath($class->getFileName()) !== $root . '/plugins/devopsbridge/src/' . str_replace('\\', '/', $name) . '.php') exit(2);
}
require __DIR__ . '/linked-delivery.php';
echo "PASS: native clone bootstrap and six installed linked-delivery class provenance checks. Synthetic transport only.\n";
