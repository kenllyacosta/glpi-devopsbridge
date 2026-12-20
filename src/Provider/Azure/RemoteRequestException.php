<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use RuntimeException;

/** Contains only bounded diagnostic numbers, never request/response bodies or headers. */
final class RemoteRequestException extends RuntimeException
{
    public function __construct(
        public readonly int $httpStatus,
        public readonly int $curlCode = 0,
        public readonly int $retryAfter = 0,
    ) {
        parent::__construct('Azure request failed (HTTP ' . $httpStatus . ').');
    }

    public function definitelyRejected(): bool
    {
        return in_array($this->httpStatus, [400, 401, 403, 404, 409, 412, 413, 415, 422, 429], true);
    }
}
