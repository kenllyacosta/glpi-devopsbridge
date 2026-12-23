<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Actual production cURL transport; only the isolated OS namespace supplies fixture DNS/TLS.
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException;
use GlpiPlugin\Devopsbridge\Provider\Azure\SecureTransport;

if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_ISOLATED_TRANSPORT') !== 'YES'
    || gethostbynamel('dev.azure.com') !== ['8.8.8.8']) {
    exit(2);
}
$transport = new SecureTransport();
$checks = 0;
$expect = static function (bool $value) use (&$checks): void {
    if (!$value) {
        throw new RuntimeException('Isolated transport invariant failed');
    }
    ++$checks;
};
$failure = static function (callable $call, callable $verify) use ($expect): void {
    try {
        $call();
    } catch (RemoteRequestException $exception) {
        $expect($verify($exception));
        $expect(!str_contains($exception->getMessage(), 'dummy-secret'));
        $expect(!str_contains($exception->getMessage(), 'provider-private'));
        return;
    }
    throw new RuntimeException('Expected transport rejection');
};
if (($argv[1] ?? '') === 'untrusted') {
    $failure(fn () => $transport->json('https://dev.azure.com/success'),
        fn ($e) => $e->curlCode === CURLE_SSL_CACERT && $e->httpStatus === 0);
    echo "PASS: $checks untrusted-certificate and redacted-error checks; isolated local TLS only.\n";
    exit;
}
$expect($transport->json('https://dev.azure.com/success', 'Bearer dummy-secret') === ['fixture' => true]);
$failure(fn () => $transport->json('https://dev.azure.com/redirect', 'Bearer dummy-secret'),
    fn ($e) => $e->httpStatus === 302 && $e->curlCode === 0);
$failure(fn () => $transport->json('https://dev.azure.com/oversize-body', '', null, ['response_limit_kib' => 64]),
    fn ($e) => $e->curlCode === CURLE_WRITE_ERROR);
$failure(fn () => $transport->json('https://dev.azure.com/oversize-headers'),
    fn ($e) => $e->curlCode === CURLE_WRITE_ERROR);
$failure(fn () => $transport->json('https://dev.azure.com/rate-limit'),
    fn ($e) => $e->httpStatus === 429 && $e->retryAfter === 3600 && $e->definitelyRejected());
$failure(fn () => $transport->json('https://dev.azure.com/timeout', '', null,
    ['connect_timeout' => 1, 'request_timeout' => 5]), fn ($e) => $e->curlCode === CURLE_OPERATION_TIMEDOUT);
$failure(fn () => $transport->json('https://login.microsoftonline.com/11111111-1111-4111-8111-111111111111/oauth2/v2.0/token',
    '', 'client_secret=dummy-secret'), fn ($e) => $e->curlCode === CURLE_SSL_CACERT);
foreach (['invalid-json', 'array'] as $route) {
    try {
        $transport->json('https://dev.azure.com/' . $route);
        throw new LogicException('Expected invalid JSON rejection');
    } catch (RuntimeException $exception) {
        $expect(!$exception instanceof LogicException);
        $expect(!str_contains($exception->getMessage(), 'provider-private'));
    }
}
$patch = [['op' => 'add', 'path' => '/fields/System.Title', 'value' => 'Synthetic QA']];
$expect($transport->postJsonPatch('https://dev.azure.com/org/project/_apis/wit/workitems/$User%20Story?api-version=7.1&validateOnly=true',
    $patch, 'Bearer dummy-secret') === ['fixture' => true]);
$expect($transport->postQuery('https://dev.azure.com/org/project/_apis/wit/wiql',
    ['query' => 'SELECT [System.Id] FROM WorkItems'], 'Bearer dummy-secret') === ['fixture' => true]);
echo "PASS: $checks actual cURL TLS/redirect/body/header/deadline/JSON/retry/POST checks; isolated fixtures only.\n";
