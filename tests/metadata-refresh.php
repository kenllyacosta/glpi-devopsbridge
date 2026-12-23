<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Configuration\MetadataFreshness;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use GlpiPlugin\Devopsbridge\Provider\Azure\MetadataTransport;

$checks = 0;
$check = static function (bool $condition) use (&$checks): void {
    ++$checks;
    if (!$condition) throw new RuntimeException('Metadata refresh invariant failed');
};
$denied = static function (callable $call) use ($check): void {
    $blocked = false;
    try { $call(); } catch (RuntimeException) { $blocked = true; }
    $check($blocked);
};
$fingerprint = str_repeat('a', 64);
$fields = ['is_active' => 1, 'metadata_imported_at' => 10000, 'metadata_fingerprint' => $fingerprint, 'metadata_json' => '{}'];
$check(!MetadataFreshness::needsRefresh($fields, $fingerprint, 12699));
$check(MetadataFreshness::needsRefresh($fields, $fingerprint, 12700));
$check(MetadataFreshness::needsRefresh($fields, str_repeat('b', 64), 10001));
$fields['is_active'] = 0;
$check(!MetadataFreshness::needsRefresh($fields, str_repeat('b', 64), 20000));
$fields['is_active'] = 1;
$fields['metadata_json'] = '';
$check(MetadataFreshness::needsRefresh($fields, $fingerprint, 10001));

$transport = new class implements JsonTransportInterface {
    public int $calls = 0;
    public array $limits = [];
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array {
        ++$this->calls;
        $this->limits = $limits;
        return ['safe' => true];
    }
};
$authorizations = 0;
$guard = static function () use (&$authorizations): void { ++$authorizations; };
$client = new MetadataTransport($guard, microtime(true) + 60, $transport);
$check($client->json('https://dev.azure.com/example', limits: ['request_timeout' => 120]) === ['safe' => true]);
$check($authorizations === 2 && $transport->calls === 1);
$check($transport->limits['connect_timeout'] === 3 && $transport->limits['request_timeout'] === 10);
for ($i = 1; $i < 64; ++$i) $client->json('https://dev.azure.com/example');
$denied(static fn() => $client->json('https://dev.azure.com/example'));
$check($transport->calls === 64);
$client = new MetadataTransport($guard, microtime(true) + 1, $transport);
$denied(static fn() => $client->json('https://dev.azure.com/example'));
$check($transport->calls === 64);
$client = new MetadataTransport(static function (): void { throw new RuntimeException('Revoked'); }, microtime(true) + 60, $transport);
$denied(static fn() => $client->json('https://dev.azure.com/example'));
$check($transport->calls === 64);
$authorizations = 0;
$client = new MetadataTransport(static function () use (&$authorizations): void {
    if (++$authorizations === 2) throw new RuntimeException('Revoked during request');
}, microtime(true) + 60, $transport);
$denied(static fn() => $client->json('https://dev.azure.com/example'));
$check($transport->calls === 65);
echo "PASS: $checks metadata refresh checks\n";
