<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// One explicitly approved temporary credential, passed through a private FIFO, never a disk payload.
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException;

if (getenv('DEVOPSBRIDGE_ENTRA_REVOCATION_QA') !== 'YES') exit(2);
require __DIR__ . '/native-qa-bootstrap.php';
Session::checkRight('config', UPDATE);
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CONFIGURE, READ);
$directory = '/var/tmp/devopsbridge-entra-revocation-qa-20261220-entra01';
if (realpath($directory) !== $directory || is_link($directory)) exit(2);
$pipePath = $directory . '/secret.fifo';
$stat = lstat($pipePath);
if (!$stat || ($stat['mode'] & 0170000) !== 0010000 || ($stat['mode'] & 0777) !== 0620
    || !function_exists('posix_geteuid') || $stat['uid'] !== posix_geteuid()) exit(2);
$pipe = fopen($pipePath, 'r+');
if ($pipe === false) exit(2);
stream_set_blocking($pipe, false);
$line = static function () use ($pipe): string {
    $buffer = '';
    $until = microtime(true) + 40;
    while (microtime(true) < $until && strlen($buffer) <= 8192) {
        $read = [$pipe];
        $write = $except = [];
        if (stream_select($read, $write, $except, 1) > 0) {
            $part = fread($pipe, 8193 - strlen($buffer));
            if ($part === false) break;
            $buffer .= $part;
            if (str_contains($buffer, "\n")) {
                if (substr_count($buffer, "\n") !== 1 || !str_ends_with($buffer, "\n")) break;
                return substr($buffer, 0, -1);
            }
        }
    }
    throw new RuntimeException('Bounded private credential transport failed');
};
$status = static function (string $phase, array $data) use ($directory): void {
    if (!in_array($phase, ['ready', 'before', 'after'], true)) throw new RuntimeException('Unknown QA phase');
    $file = fopen($directory . '/' . $phase . '.json', 'x');
    if ($file === false) throw new RuntimeException('QA status already exists');
    chmod($directory . '/' . $phase . '.json', 0640);
    fwrite($file, json_encode($data, JSON_THROW_ON_ERROR));
    fclose($file);
};
$source = new ConnectionRecord();
$qa = new ConnectionRecord();
$stage = 'private_transport';
$beforePassed = false;
$qaCreated = false;
$exit = 1;
try {
    if (!$source->getFromDB(15) || $source->fields['name'] !== 'Prueba 02-02'
        || $source->fields['auth_type'] !== 'entra' || $source->fields['client_id'] !== 'f30f523f-dddd-4dce-ba1b-51cb1187a5ec'
        || $source->fields['organization'] !== 'kacosta' || $source->fields['project'] !== 'Aslan-Backlog-Central'
        || (int) $source->fields['entities_id'] !== 0) throw new RuntimeException('Unexpected source identity');
    $sourceBefore = $source->fields;
    $status('ready', ['result' => 'READY', 'sourceVerified' => true]);
    $payload = json_decode($line(), true, 4, JSON_THROW_ON_ERROR);
    if (!is_array($payload) || count($payload) !== 2 || !is_string($payload['secret'] ?? null)
        || strlen($payload['secret']) < 16 || strlen($payload['secret']) > 256 || preg_match('/[\x00-\x20\x7f]/', $payload['secret'])
        || !is_string($payload['keyId'] ?? null) || !preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/D', $payload['keyId'])) {
        throw new RuntimeException('Invalid private credential envelope');
    }
    $keyId = $payload['keyId'];
    $stage = 'native_temporary_connection';
    $name = 'QA Entra revocation qa-20261220-entra01';
    if ($qa->getFromDBByCrit(['name' => $name, 'entities_id' => 0])) throw new RuntimeException('Existing fixture requires review');
    $input = $source->fields;
    unset($input['id']);
    $input = array_replace($input, ['name' => $name, 'credential' => $payload['secret'], 'is_active' => 1,
        'allow_ticket_transfer' => 0, 'sync_enabled' => 0]);
    $id = $qa->add($input);
    unset($input, $payload);
    if (!$id || !$qa->getFromDB($id)) throw new RuntimeException('Temporary native connection failed');
    $qaCreated = true;
    $stage = 'positive_native_authentication';
    $project = null;
    for ($positiveAttempt = 1; $positiveAttempt <= 5; ++$positiveAttempt) {
        try { $project = $qa->testConnection(); break; } catch (RemoteRequestException $error) {
            if ($error->endpoint !== 'entra_token' || !in_array($error->httpStatus, [400, 401], true)
                || $positiveAttempt === 5) throw $error;
        }
        sleep(2);
    }
    if (strtolower($project['id']) !== 'f38077f7-8b38-456c-b3f2-1c2fded79c65'
        || !$source->getFromDB(15) || $source->fields !== $sourceBefore) throw new RuntimeException('Unexpected project or source change');
    $status('before', ['result' => 'PASS', 'connection' => (int) $id, 'keyId' => $keyId,
        'sourceUnchanged' => true, 'freshTokenAttempts' => $positiveAttempt]);
    $beforePassed = true;
    $stage = 'explicit_revocation_signal';
    if ($line() !== 'REVOKED:' . $keyId) throw new RuntimeException('Unexpected revocation signal');
    $stage = 'fresh_token_after_revocation';
    $denied = false;
    // Each call constructs a fresh ServicePrincipal; no previously issued token can hide revocation.
    for ($attempt = 1; $attempt <= 5; ++$attempt) {
        try { $qa->testConnection(); } catch (RemoteRequestException $error) {
            $denied = $error->endpoint === 'entra_token' && in_array($error->httpStatus, [400, 401], true);
            if (!$denied) throw $error;
        }
        if ($denied) break;
        sleep(2);
    }
    if (!$denied || !$source->getFromDB(15) || $source->fields !== $sourceBefore) throw new RuntimeException('Revocation invariant failed');
    $status('after', ['result' => 'PASS', 'connection' => (int) $id, 'freshTokenDenied' => true,
        'sourceUnchanged' => true, 'remoteWorkItemWrites' => 0, 'freshTokenAttempts' => $attempt]);
    echo 'PASS: real temporary-secret native authentication and fresh-token revocation; connection=' . (int) $id . "; no Work Item writes.\n";
    $exit = 0;
} catch (Throwable) {
    try { $status($beforePassed ? 'after' : 'before', ['result' => 'FAIL', 'stage' => $stage, 'details' => 'redacted']); } catch (Throwable) {}
    echo "FAIL: temporary-secret QA stage=$stage; details redacted; reconcile/remove the recorded temporary key only.\n";
} finally {
    fclose($pipe);
    if ($qaCreated) {
        $input = $qa->fields;
        unset($input['credential']);
        if (!$qa->update(array_replace($input, ['is_active' => 0, 'allow_ticket_transfer' => 0, 'sync_enabled' => 0]))) $exit = 1;
        unset($input);
    }
}
exit($exit);
