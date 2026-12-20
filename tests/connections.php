<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\ServicePrincipal;
use GlpiPlugin\Devopsbridge\Configuration\ConnectionSettings;
use GlpiPlugin\Devopsbridge\Provider\Azure\SecureTransport;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use GlpiPlugin\Devopsbridge\Configuration\ConnectionTestReadiness;

$count = 0;
function verifyConnection(bool $condition): void
{
    global $count;
    if (!$condition) {
        throw new RuntimeException('Connection policy check failed.');
    }
    ++$count;
}
function invalidConnection(callable $callback): void
{
    try {
        $callback();
    } catch (InvalidArgumentException | RuntimeException) {
        verifyConnection(true);
        return;
    }
    verifyConnection(false);
}
$base = ['name' => 'Synthetic test', 'organization' => 'kacosta', 'project' => 'Aslan-Backlog-Central',
    'entities_id' => '0', 'auth_type' => 'pat'];
$active = $base + ['is_active' => 1];
verifyConnection(ConnectionTestReadiness::evaluate($active, $active) === ConnectionTestReadiness::READY);
verifyConnection(ConnectionTestReadiness::evaluate($base, $base + ['is_active' => 0]) === ConnectionTestReadiness::INACTIVE);
foreach ([['credential' => 'synthetic-unsaved'], ['credential' => ['invalid']], ['is_active' => 0],
    ['name' => 'Edited'], ['project' => 'Other-project'], ['organization' => 'different'], ['entities_id' => 1],
    ['name' => '']] as $change) {
    verifyConnection(ConnectionTestReadiness::evaluate(array_replace($active, $change), $active) === ConnectionTestReadiness::UNSAVED);
}
$validated = ConnectionSettings::validate($base + ['credential' => 'not-returned', 'is_recursive' => 1]);
verifyConnection($validated['entities_id'] === 0 && $validated['is_active'] === 0);
verifyConnection(!isset($validated['credential']) && !isset($validated['is_recursive']));
verifyConnection($validated['sync_enabled'] === 0);
verifyConnection(ConnectionSettings::validate($base + ['sync_enabled' => '1'])['sync_enabled'] === 1);
foreach ([2, -1, true, 'true', ['1']] as $invalidObservationFlag) {
    invalidConnection(fn () => ConnectionSettings::validate($base + ['sync_enabled' => $invalidObservationFlag]));
}
foreach ([['entities_id' => -1], ['entities_id' => true], ['entities_id' => 'all'], ['entities_id' => null],
    ['auth_type' => 'basic'], ['name' => ' '], ['name' => ['invalid']], ['is_active' => true],
    ['project' => '../other'], ['organization' => 'http://localhost'], ['team' => "x\n"], ['name' => str_repeat('a', 256)]] as $invalid) {
    invalidConnection(fn () => ConnectionSettings::validate(array_replace($base, $invalid)));
}
$guid = '00000000-0000-0000-0000-000000000001';
$entra = array_replace($base, ['auth_type' => 'entra', 'tenant_id' => $guid, 'client_id' => $guid]);
verifyConnection(ConnectionSettings::validate($entra)['auth_type'] === 'entra');
invalidConnection(fn () => ConnectionSettings::validate(array_replace($entra, ['tenant_id' => 'common'])));
invalidConnection(fn () => ConnectionSettings::validate(array_replace($entra, ['client_id' => '../token'])));
foreach (['127.0.0.1', '10.0.0.1', '192.168.1.1', '169.254.169.254', '0.0.0.0', '100.64.0.1', '100.127.255.254',
    '::1', '::ffff:127.0.0.1', '224.0.0.1', '255.255.255.255', '192.0.2.1', '198.18.0.1',
    '198.51.100.1', '203.0.113.1', '0.1.2.3', '192.0.0.8', 'invalid'] as $ip) {
    verifyConnection(!SecureTransport::publicAddress($ip));
}
verifyConnection(SecureTransport::publicAddress('20.37.158.0'));
$transport = new SecureTransport();
foreach (['http://dev.azure.com/path', 'https://localhost/path', 'https://dev.azure.com.evil.test/path',
    'https://user@dev.azure.com/path', 'https://dev.azure.com:443/path', 'https://dev.azure.com/path#fragment',
    "https://dev.azure.com/path\n"] as $url) {
    invalidConnection(fn () => $transport->json($url, 'Bearer synthetic'));
}
invalidConnection(fn () => $transport->json('https://dev.azure.com/path', "Bearer synthetic\r\nX: test"));
invalidConnection(fn () => new ServicePrincipal('common', $guid, 'synthetic', $transport));
invalidConnection(fn () => new ServicePrincipal($guid, $guid, '', $transport));
$principal = new ServicePrincipal($guid, $guid, 'synthetic-placeholder', $transport);
verifyConnection(!str_contains(print_r($principal, true), 'synthetic-placeholder'));
$fake = new class implements JsonTransportInterface {
    public int $calls = 0;
    public array $response = ['access_token' => 'synthetic-token', 'token_type' => 'Bearer', 'expires_in' => 3600];
    public array $request = [];
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        ++$this->calls;
        $this->request = [$url, $authorization, $form];
        return $this->response;
    }
};
$principal = new ServicePrincipal($guid, $guid, 'synthetic-placeholder', $fake);
verifyConnection($principal->authorizationHeader() === 'Bearer synthetic-token');
verifyConnection($principal->authorizationHeader() === 'Bearer synthetic-token' && $fake->calls === 1);
verifyConnection($fake->request[0] === 'https://login.microsoftonline.com/' . $guid . '/oauth2/v2.0/token');
parse_str($fake->request[2], $form);
verifyConnection($form['scope'] === 'https://app.vssps.visualstudio.com/.default' && $form['grant_type'] === 'client_credentials');
verifyConnection($form['client_secret'] === 'synthetic-placeholder' && $fake->request[1] === '');
foreach ([['token_type' => 'Basic'], ['expires_in' => 0], ['expires_in' => '3600'], ['access_token' => "x\r\nX: test"]] as $invalid) {
    $fake->response = array_replace(['access_token' => 'synthetic-token', 'token_type' => 'Bearer', 'expires_in' => 3600], $invalid);
    invalidConnection(fn () => (new ServicePrincipal($guid, $guid, 'synthetic-placeholder', $fake))->authorizationHeader());
}
echo "PASS: $count connection/authentication/HTTP boundary checks (offline).\n";
