<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use GlpiPlugin\Devopsbridge\Work\AuthorizationRenewal;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException('Authorization renewal invariant failed');
    }
};
$denied = static function (callable $action) use ($check): void {
    try {
        $action();
    } catch (RuntimeException | InvalidArgumentException) {
        $check(true);
        return;
    }
    throw new RuntimeException('Unsafe authorization renewal accepted');
};
$original = str_repeat('a', 64);
$current = str_repeat('b', 64);
$approval = new AuthorizationRenewal($original, 3, 9);
foreach (['ready', 'blocked', 'uncertain', 'validating', 'sending', 'verifying', 'reconciling'] as $state) {
    $nodes = [['state' => 'completed', 'lease_until' => 0], ['state' => $state, 'lease_until' => 100]];
    $unchanged = $nodes;
    $renewed = $approval->renew($current, 9, 3, $nodes, 100);
    $check($renewed->fingerprint === $current && $renewed->actor === 9 && $renewed->revision === 4);
    $check($nodes === $unchanged && $approval->fingerprint === $original && $approval->revision === 3);
}
foreach (['validating', 'sending', 'verifying', 'reconciling'] as $state) {
    $denied(fn() => $approval->renew($current, 9, 3, [['state' => $state, 'lease_until' => 101]], 100));
}
$pending = [['state' => 'uncertain', 'lease_until' => 0]];
$denied(fn() => $approval->renew($current, 10, 3, $pending, 100));
$denied(fn() => $approval->renew($current, 9, 2, $pending, 100));
$denied(fn() => $approval->renew($original, 9, 3, $pending, 100));
$denied(fn() => $approval->renew($current, 9, 3, [['state' => 'completed', 'lease_until' => 0]], 100));
$denied(fn() => $approval->renew($current, 9, 3, [['state' => 'unknown', 'lease_until' => 0]], 100));
$denied(fn() => $approval->renew($current, 9, 3, [['state' => 'ready', 'lease_until' => -1]], 100));
$denied(fn() => $approval->renew($current, 9, 3, [], 100));
$denied(fn() => $approval->renew($current, 9, 3, array_fill(0, 52, $pending[0]), 100));
foreach (['', str_repeat('b', 63), str_repeat('B', 64), str_repeat('x', 64)] as $bad) {
    $denied(fn() => $approval->renew($bad, 9, 3, $pending, 100));
}
$scope = new WorkScope(0, 1, 2, 9, '11111111-1111-4111-8111-111111111111', $current);
$check(!array_key_exists('connection_fingerprint', $scope->identity()));
$check(!array_key_exists('authorization_fingerprint', $scope->identity()));
$check($scope->criteria()['connection_fingerprint'] === $current);
$check($scope->authorized()['authorization_fingerprint'] === $current);
$check($scope->identity()['users_id'] === 9 && $scope->identity()['entities_id'] === 0);
echo "PASS: $checks authorization renewal checks (offline).\n";
