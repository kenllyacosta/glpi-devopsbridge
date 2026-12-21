<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Configuration\ConnectionDiagnostics;
use GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) throw new RuntimeException('Safe connection diagnostic invariant failed');
};
$token = 'Entra ID could not issue an access token. Check the tenant, client ID and client secret validity.';
$entra = 'Azure DevOps denied project access. Check the enterprise application membership, tenant, access level and project permissions.';
$pat = 'Azure DevOps denied project access. Check PAT validity, scopes and project permissions.';
$missing = 'Azure DevOps organization or project was not found. Check the organization and project values.';
$network = 'The secure connection failed. Check DNS, network access and trusted TLS certificates.';
$rate = 'Microsoft limited this request. Wait before trying again.';
$generic = 'Connection failed. Check credentials, project permissions and network access.';
foreach ([400, 401, 403, 404] as $status) {
    $check(ConnectionDiagnostics::messageKey(new RemoteRequestException($status, 0, 0, 'entra_token'), 'entra') === $token);
}
foreach ([401, 403] as $status) {
    $error = new RemoteRequestException($status);
    $check(ConnectionDiagnostics::messageKey($error, 'entra') === $entra);
    $check(ConnectionDiagnostics::messageKey($error, 'pat') === $pat);
    $check(ConnectionDiagnostics::messageKey($error, 'unknown') === $generic);
    $check($error->definitelyRejected());
}
$check(ConnectionDiagnostics::messageKey(new RemoteRequestException(404), 'pat') === $missing);
foreach ([6, 7, 28, 60] as $curl) {
    $check(ConnectionDiagnostics::messageKey(new RemoteRequestException(0, $curl), 'entra') === $network);
}
foreach (['azure', 'entra_token'] as $endpoint) {
    $check(ConnectionDiagnostics::messageKey(new RemoteRequestException(429, 0, 60, $endpoint), 'entra') === $rate);
}
foreach ([0, 200, 400, 500, 503] as $status) {
    $check(ConnectionDiagnostics::messageKey(new RemoteRequestException($status), 'pat') === $generic);
}
$check(ConnectionDiagnostics::messageKey(new RuntimeException('PRIVATE TOKEN, URL AND RESPONSE'), 'entra') === $generic);
try {
    new RemoteRequestException(401, 0, 0, 'PRIVATE RAW ENDPOINT');
    throw new RuntimeException('Unexpected endpoint accepted');
} catch (InvalidArgumentException $error) {
    $check(!str_contains($error->getMessage(), 'PRIVATE'));
}
echo "PASS: $checks fixed connection diagnostic/redaction checks (offline).\n";
