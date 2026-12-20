<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

/** Explicitly re-arm only outcomes that prove no remote creation occurred. */
final class RejectedRetry
{
    public static function eligible(string $state, int $remoteId, int $attempts, int $retryAt, string $code, int $now): bool
    {
        if ($state !== 'blocked' || $remoteId !== 0 || $attempts < 1 || $attempts >= 20 || $retryAt > $now) {
            return false;
        }
        if ($code === 'authorization_failed' || preg_match('/\Avalidating_[a-z0-9_]{1,64}\z/D', $code)) {
            return true;
        }
        // Keep the explicit rejection classification used by the Azure transport.
        return in_array($code, array_map(
            static fn(int $status): string => 'sending_http_' . $status,
            [400, 401, 403, 404, 409, 412, 413, 415, 422, 429]
        ), true);
    }
}
