<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Explicit sandbox QA only. Never print credentials, tokens or provider bodies.
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TicketAccess;

$stage = 'tracked_session';
$checks = 0;
if (getenv('DEVOPSBRIDGE_ENTRA_LIVE_QA') !== 'YES') exit(2);
$expected = [];
foreach (['CONNECTION_NAME', 'TENANT_ID', 'CLIENT_ID', 'ORGANIZATION', 'PROJECT_GUID', 'PROJECT_NAME'] as $key) {
    $value = getenv('DEVOPSBRIDGE_ENTRA_' . $key);
    if (!is_string($value) || trim($value) === '' || strlen($value) > 255 || preg_match('/[\x00-\x1f\x7f]/', $value)) exit(2);
    $expected[$key] = $value;
}
foreach (['TENANT_ID', 'CLIENT_ID', 'PROJECT_GUID'] as $key) {
    if (!preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/D', $expected[$key])) exit(2);
}
$check = static function (bool $ok) use (&$checks): void {
    if (!$ok) throw new RuntimeException('Entra sandbox invariant failed');
    ++$checks;
};
try {
    require __DIR__ . '/native-qa-bootstrap.php';
    TicketAccess::check(6);
    Session::checkRight('config', UPDATE);
    Session::checkRight(Rights::CONFIGURE, READ);
    $stage = 'connection_scope';
    $rows = $DB->request(['SELECT' => ['id'], 'FROM' => ConnectionRecord::getTable(),
        'WHERE' => ['name' => $expected['CONNECTION_NAME'], 'entities_id' => 0]]);
    $check(count($rows) === 1);
    $connection = new ConnectionRecord();
    $check($connection->getFromDB((int) $rows->current()['id']));
    $check($connection->fields['auth_type'] === 'entra' && (int) $connection->fields['is_active'] === 1);
    $check(Session::haveAccessToEntity(0));
    $check($connection->fields['tenant_id'] === $expected['TENANT_ID']);
    $check($connection->fields['client_id'] === $expected['CLIENT_ID']);
    if (($argv[1] ?? '') === '--describe') {
        echo json_encode(['connection' => (int) $connection->fields['id'],
            'organization' => $connection->fields['organization'], 'project' => $connection->fields['project']], JSON_THROW_ON_ERROR) . "\n";
        exit(0);
    }
    // GLPI accepts a project name or GUID. Bind the actual response to the sandbox GUID below.
    $check(strcasecmp($connection->fields['organization'], $expected['ORGANIZATION']) === 0);
    $check(strcasecmp($connection->fields['project'], $expected['PROJECT_NAME']) === 0
        || strcasecmp($connection->fields['project'], $expected['PROJECT_GUID']) === 0);
    $stage = 'encrypted_credential';
    $before = $connection->fields;
    $key = new GLPIKey();
    $plain = $key->decrypt($before['credential']);
    $check(is_string($plain) && $plain !== '' && $plain !== $before['credential']);
    unset($plain);
    $stage = 'connectivity';
    if (($argv[1] ?? '') === '--diagnose') {
        $limits = Config::getConfigurationValues('plugin:devopsbridge');
        $stage = 'entra_token';
        $authentication = new GlpiPlugin\Devopsbridge\Authentication\ServicePrincipal(
            $before['tenant_id'], $before['client_id'], $key->decrypt($before['credential']),
            new GlpiPlugin\Devopsbridge\Provider\Azure\SecureTransport(), $limits);
        $header = $authentication->authorizationHeader();
        $check(str_starts_with($header, 'Bearer '));
        unset($header);
        echo "PASS: Entra issued the application token; token and secret remain private.\n";
        $stage = 'azure_project';
        $project = (new GlpiPlugin\Devopsbridge\Provider\Azure\ReadOnlyClient(
            new GlpiPlugin\Devopsbridge\Provider\Azure\Connection($before['organization'], $before['project']),
            $authentication, $limits))->testConnection();
    } else {
        $project = $connection->testConnection();
    }
    $check(strtolower($project['id']) === $expected['PROJECT_GUID']);
    $check($project['name'] === $expected['PROJECT_NAME']);
    if (($argv[1] ?? '') === '--discover') {
        $stage = 'discovery';
        Session::checkRight(Rights::CATALOG, READ);
        $metadata = $connection->discoverMetadata();
        $check(($metadata['parent_supported'] ?? false) && ($metadata['child_supported'] ?? false));
        $check(isset($metadata['selected_types']['User Story'], $metadata['selected_types']['Task']));
    }
    $stage = 'preservation';
    $check($connection->getFromDB((int) $before['id']));
    foreach (['credential', 'tenant_id', 'client_id', 'auth_type', 'is_active', 'allow_ticket_transfer', 'sync_enabled'] as $field) {
        $check($connection->fields[$field] === $before[$field]);
    }
    echo 'PASS: ' . $checks . ' native Entra service-principal checks; connection=' . (int) $before['id']
        . '; discovery=' . (($argv[1] ?? '') === '--discover' ? 'YES' : 'NO') . '; no remote Work Item writes.' . "\n";
} catch (Throwable $error) {
    $http = $error instanceof RemoteRequestException ? $error->httpStatus : 0;
    $curl = $error instanceof RemoteRequestException ? $error->curlCode : 0;
    echo "FAIL: Entra QA stage=$stage checks=$checks HTTP=$http curl=$curl; response and credentials redacted.\n";
    exit(1);
}
