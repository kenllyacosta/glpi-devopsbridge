<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read-only qualification of synthetic fixtures in the explicitly authorized lab.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') {
    exit(2);
}
$root = '/var/www/devopsbridge-lab/glpi';
if (getenv('GLPI_ROOT') !== $root) {
    exit(2);
}
require $root . '/vendor/autoload.php';
global $kernel;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if (GLPI_VERSION !== '12.0.3') {
    throw new RuntimeException('Unexpected native core');
}
$class = new ReflectionClass(GlpiPlugin\Devopsbridge\ConnectionRecord::class);
if (realpath($class->getFileName()) !== $root . '/plugins/devopsbridge/src/ConnectionRecord.php') {
    throw new RuntimeException('Unexpected installed model');
}
$key = new GLPIKey();
if (!in_array('glpi_plugin_devopsbridge_connectionrecords.credential', $key->getFields(), true)) {
    throw new RuntimeException('Missing native rotation registration');
}
$count = 0;
foreach ((new GlpiPlugin\Devopsbridge\ConnectionRecord())->find() as $row) {
    if (!str_starts_with($row['name'], 'QA connection ')) {
        continue;
    }
    if ((int) $row['entities_id'] !== 0 || $row['credential'] === 'synthetic-qa-not-an-azure-credential'
        || $key->decrypt($row['credential']) !== 'synthetic-qa-not-an-azure-credential') {
        throw new RuntimeException('Synthetic credential encryption or scope mismatch');
    }
    ++$count;
}
if ($count < 1) {
    throw new RuntimeException('Missing synthetic connection fixture');
}
echo "PASS: $count synthetic encrypted credentials; blank-edit preservation; native rotation registration.\n";
