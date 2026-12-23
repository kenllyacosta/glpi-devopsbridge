<?php

// SPDX-License-Identifier: GPL-3.0-or-later
if (PHP_SAPI !== 'cli') {
    exit(2);
}
if (isset($argv[1])) {
    define('GLPI_VERSION', $argv[1]);
    require dirname(__DIR__) . '/setup.php';
    exit(plugin_devopsbridge_check_prerequisites() ? 0 : 1);
}
$cases = ['11.0.0' => 1, '12.0.2' => 1, '12.0.3' => 0, '12.0.4' => 1, '12.0.99' => 1, '13.0.0' => 1];
foreach ($cases as $version => $expected) {
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($version);
    $output = [];
    exec($command, $output, $status);
    if ($status !== $expected) {
        throw new RuntimeException('Unexpected prerequisite decision for GLPI ' . $version);
    }
}
echo "PASS: 6 prerequisite compatibility checks.\n";
