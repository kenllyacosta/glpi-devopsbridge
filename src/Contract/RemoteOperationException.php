<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

use InvalidArgumentException;
use RuntimeException;

/** Provider-neutral outcome classification, containing no provider response text. */
final class RemoteOperationException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        public readonly bool $definitelyRejected = false,
        public readonly int $retryAfter = 0,
    ) {
        if (!preg_match('/\A[a-z0-9_]{1,64}\z/', $reason) || $retryAfter < 0 || $retryAfter > 3600) {
            throw new InvalidArgumentException('Invalid remote diagnostic classification.');
        }
        parent::__construct('Remote operation failed (' . $reason . ').');
    }
}
