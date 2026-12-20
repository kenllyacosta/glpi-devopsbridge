<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Work\RejectedRetry;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException('Rejected retry policy mismatch');
    }
};
foreach (['validating_failed', 'validating_http_503', 'authorization_failed', 'sending_http_400', 'sending_http_401',
    'sending_http_403', 'sending_http_404', 'sending_http_409', 'sending_http_412', 'sending_http_413',
    'sending_http_415', 'sending_http_422', 'sending_http_429'] as $code) {
    $check(RejectedRetry::eligible('blocked', 0, 1, 100, $code, 100));
}
foreach (['sending_failed', 'sending_http_0', 'sending_http_408', 'sending_http_500', 'sending_http_503',
    'verifying_failed', 'reconciliation_failed', '', 'unknown', 'validating_'] as $code) {
    $check(!RejectedRetry::eligible('blocked', 0, 1, 100, $code, 100));
}
foreach (['ready', 'validating', 'sending', 'verifying', 'uncertain', 'reconciling', 'completed', 'unknown'] as $state) {
    $check(!RejectedRetry::eligible($state, 0, 1, 100, 'sending_http_429', 100));
}
foreach ([1, 100, -1] as $remote) {
    $check(!RejectedRetry::eligible('blocked', $remote, 1, 100, 'validating_failed', 100));
}
foreach ([0, -1, 20, 21] as $attempts) {
    $check(!RejectedRetry::eligible('blocked', 0, $attempts, 100, 'validating_failed', 100));
}
$check(!RejectedRetry::eligible('blocked', 0, 19, 101, 'sending_http_429', 100));
$check(RejectedRetry::eligible('blocked', 0, 19, 99, 'sending_http_429', 100));
echo "PASS: $checks explicit rejected-retry policy checks (offline).\n";
