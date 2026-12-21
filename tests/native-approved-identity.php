<?php

// SPDX-License-Identifier: GPL-3.0-or-later
$stage = 'bootstrap';
set_exception_handler(static function (Throwable $error) use (&$stage): void {
    $status = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException ? $error->httpStatus : 0;
    echo "FAIL: approved identity stage=$stage HTTP=$status; details withheld.\n"; exit(1);
});
$context = require __DIR__ . '/native-delivery-context.php';
require __DIR__ . '/qa-delivery-http.php';
$stage = 'lookup';
$data = (new QaDeliveryHttp($context['authentication']))->call('GET', 'kenllyacosta@hotmail.com', identity: true);
if (!is_array($data['value'] ?? null) || !array_is_list($data['value']) || count($data['value']) > 10) exit(2);
$matches = [];
foreach ($data['value'] as $identity) {
    $name = $identity['customDisplayName'] ?? $identity['providerDisplayName'] ?? '';
    if (($identity['isActive'] ?? false) !== true) continue;
    $id = GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::guid($identity['id'] ?? null);
    if (($identity['properties']['SchemaClassName']['$value'] ?? '') !== 'User') continue;
    $account = $identity['properties']['Account']['$value'] ?? $identity['properties']['Mail']['$value'] ?? null;
    $mail = $identity['properties']['Mail']['$value'] ?? '';
    if (strcasecmp((string) $account, 'kenllyacosta@hotmail.com') !== 0 && strcasecmp($mail, 'kenllyacosta@hotmail.com') !== 0) continue;
    $matches[$id] = ['id' => $id, 'display_name' => $name, 'unique_name' => is_string($account) && $account !== '' ? $account : $id];
}
if (count($matches) !== 1) {
    echo json_encode(['result' => 'HOLD', 'active_exact_matches' => count($matches), 'returned_count' => count($data['value'])]) . "\n";
    exit(1);
}
umask(0077);
file_put_contents('/var/tmp/devopsbridge-approved-assignee.json', json_encode(array_values($matches)[0], JSON_THROW_ON_ERROR), LOCK_EX);
chmod('/var/tmp/devopsbridge-approved-assignee.json', 0600);
echo json_encode(['result' => 'PASS', 'display_name' => array_values($matches)[0]['display_name'], 'identity_id' => array_keys($matches)[0],
    'remote_writes' => 0], JSON_THROW_ON_ERROR) . "\n";
