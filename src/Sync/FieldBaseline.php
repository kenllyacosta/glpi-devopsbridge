<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use InvalidArgumentException;

/** Last confirmed correspondence; a read-only observation is not itself a baseline. */
final readonly class FieldBaseline
{
    public function __construct(public FieldPoint $local, public FieldPoint $remote, public string $policyFingerprint)
    {
        if (!preg_match('/\A[0-9a-f]{64}\z/D', $policyFingerprint)) {
            throw new InvalidArgumentException('A confirmed policy fingerprint is required.');
        }
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['baseline' => '[REDACTED]'];
    }
}
