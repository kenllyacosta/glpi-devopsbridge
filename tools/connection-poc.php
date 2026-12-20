<?php

// SPDX-License-Identifier: GPL-3.0-or-later
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\ReadOnlyClient;

try {
    $client = new ReadOnlyClient(
        new Connection(getenv('DEVOPSBRIDGE_ORG') ?: '', getenv('DEVOPSBRIDGE_PROJECT') ?: ''),
        new EnvironmentToken(getenv('DEVOPSBRIDGE_AUTH') ?: 'entra', getenv('DEVOPSBRIDGE_TOKEN') ?: '')
    );
    $client->testConnection();
    echo "Connection PASS\n";
} catch (Throwable $exception) {
    // Never emit exception bodies, request headers or provider response data.
    fwrite(STDERR, "Connection test failed. Check configuration, permissions and network.\n");
    exit(1);
}
