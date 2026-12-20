<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Static discovery only: never boot the kernel or connect to a database here.
$analysisRoot = getenv('GLPI_ANALYSIS_ROOT');
if ($analysisRoot !== '/var/www/devopsbridge-lab/glpi' || !is_file($analysisRoot . '/vendor/autoload.php')) {
    throw new RuntimeException('Pinned disposable GLPI analysis root is required');
}
require_once $analysisRoot . '/vendor/autoload.php';
if (GLPI_VERSION !== '12.0.3') {
    throw new RuntimeException('Unexpected GLPI version for adapter analysis');
}
$configurationSource = file_get_contents($analysisRoot . '/src/Glpi/Application/SystemConfigurator.php');
foreach ([
    'GLPI_VAR_DIR' => [$analysisRoot . '/files', '$this->root_dir . \'/files\''],
    'GLPI_DOC_DIR' => [$analysisRoot . '/files', "'{GLPI_VAR_DIR}'"],
    'GLPI_TMP_DIR' => [$analysisRoot . '/files/_tmp', "'{GLPI_VAR_DIR}/_tmp'"],
] as $constant => [$value, $expression]) {
    if (!is_string($configurationSource)
        || !preg_match("/'" . $constant . "'\\s*=>\\s*" . preg_quote($expression, '/') . '/', $configurationSource)) {
        throw new RuntimeException('Native path defaults changed: ' . $constant);
    }
    if (!defined($constant)) {
        define($constant, $value);
    }
}
