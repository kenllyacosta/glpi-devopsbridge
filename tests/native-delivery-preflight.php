<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read-only repository metadata and Azure validateOnly identity resolution; no remote items created.
$stage = 'bootstrap';
set_exception_handler(static function (Throwable $error) use (&$stage): void {
    $status = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException ? $error->httpStatus : 0;
    echo "FAIL: delivery preflight stage=$stage HTTP=$status; details withheld.\n"; exit(1);
});
$context = require __DIR__ . '/native-delivery-context.php';
require __DIR__ . '/qa-delivery-http.php';
$stage = 'repository_metadata';
$http = new QaDeliveryHttp($context['authentication']);
$data = $http->call('GET', 'git/repositories/bcd8ef24-9886-44c4-b30b-8275e659b3e2/items?scopePath=%2F&recursionLevel=Full&api-version=7.1');
if (!is_array($data['value'] ?? null) || !array_is_list($data['value']) || count($data['value']) > 100) exit(2);
$yaml = [];
foreach ($data['value'] as $item) {
    $path = $item['path'] ?? '';
    if (!($item['isFolder'] ?? false) && is_string($path) && preg_match('/\.(?:yml|yaml)\z/i', $path)) $yaml[] = $path;
}
umask(0077);
file_put_contents('/var/tmp/devopsbridge-existing-yaml-preflight.json', json_encode(['paths' => $yaml], JSON_THROW_ON_ERROR), LOCK_EX);
chmod('/var/tmp/devopsbridge-existing-yaml-preflight.json', 0600);
echo json_encode(['repository_metadata' => 'PASS', 'yaml_count' => count($yaml), 'remote_writes' => 0]) . "\n";
if (($argv[1] ?? '') === 'repository') exit;
$stage = 'identity_validate_only';
$fields = ['System.Title' => '[DevOps Bridge QA] Authorized identity validation only',
    'System.Description' => '<p>Synthetic assignment validation. No ticket or Work Item is created.</p>',
    'System.AssignedTo' => 'Kenlly Acosta'];
$document = [];
foreach ($fields as $reference => $value) $document[] = ['op' => 'add', 'path' => '/fields/' . $reference, 'value' => $value];
$response = $context['transport']->postJsonPatch('https://dev.azure.com/kacosta/' . $context['project']
    . '/_apis/wit/workitems/$User%20Story?validateOnly=true&api-version=7.1', $document, $context['authentication']->authorizationHeader());
$identity = $response['fields']['System.AssignedTo'] ?? [];
if (!is_array($identity) || strcasecmp(trim($identity['displayName'] ?? ''), 'Kenlly Acosta') !== 0) {
    throw new RuntimeException('Assigned identity requires review.');
}
$approved = ['id' => GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::guid($identity['id'] ?? null),
    'display_name' => $identity['displayName'], 'unique_name' => $identity['uniqueName'] ?? $identity['id']];
file_put_contents('/var/tmp/devopsbridge-approved-assignee.json', json_encode($approved, JSON_THROW_ON_ERROR), LOCK_EX);
chmod('/var/tmp/devopsbridge-approved-assignee.json', 0600);
echo json_encode(['approved_identity' => 'PASS', 'display_name' => $approved['display_name'], 'identity_id' => $approved['id'],
    'validation_only' => true, 'remote_writes' => 0]) . "\n";
