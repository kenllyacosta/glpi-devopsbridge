<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use RuntimeException;
use InvalidArgumentException;

/** Contains diagnostic numbers and fixed endpoint categories, never provider bodies or headers. */
final class RemoteRequestException extends RuntimeException
{
    public function __construct(
        public readonly int $httpStatus,
        public readonly int $curlCode = 0,
        public readonly int $retryAfter = 0,
        public readonly string $endpoint = 'azure',
    ) {
        if (!in_array($endpoint, ['azure', 'entra_token'], true)) {
            throw new InvalidArgumentException('Unknown remote endpoint category.');
        }
        parent::__construct('Azure request failed (HTTP ' . $httpStatus . ').');
    }

    public function definitelyRejected(): bool
    {
        return in_array($this->httpStatus, [400, 401, 403, 404, 409, 412, 413, 415, 422, 429], true);
    }
}
