<?php

// SPDX-License-Identifier: GPL-3.0-or-later
if (PHP_SAPI !== 'cli' || getenv('GLPI_ANALYSIS_ROOT') !== '/var/www/devopsbridge-lab/glpi') {
    exit(2);
}
$projectRoot = dirname(__DIR__);
$temporaryDirectory = $projectRoot . '/.qa-tmp';
if (!is_dir($temporaryDirectory) && !mkdir($temporaryDirectory, 0700, true)) {
    throw new RuntimeException('Unable to create analysis configuration directory');
}
$configuration = $temporaryDirectory . '/phpstan-native.neon';
file_put_contents($configuration, "parameters:\n    level: 1\n    scanDirectories:\n"
    . "        - /var/www/devopsbridge-lab/glpi/src\n        - " . $projectRoot . "/src\n    bootstrapFiles:\n"
    . '        - ' . $projectRoot . "/tools/phpstan-native-bootstrap.php\n");
chdir($projectRoot);
$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($projectRoot . '/vendor/phpstan/phpstan/phpstan')
    . ' analyse --configuration=' . escapeshellarg($configuration)
    . ' --no-progress --memory-limit=1G src/ConfigTab.php src/ConnectionRecord.php src/Rights.php src/ProfileTab.php'
    . ' src/TicketAccess.php src/NativeExecutionState.php src/TicketSyncPolicy.php src/TicketObservations.php src/TicketDeliveries.php'
    . ' src/TicketWorkPolicy.php src/MetadataRefresh.php src/ConnectionReadinessException.php src/NativeTicketFlow.php'
    . ' src/TicketLinkPolicy.php src/TicketLinks.php src/TicketTab.php src/TicketTransferReadiness.php src/ActorAccess.php src/DashboardView.php'
    . ' src/TaskTemplateRecord.php src/WorkItemForm.php src/WorkItemHtml.php src/Persistence setup.php hook.php front';
passthru($command, $status);
exit($status);
