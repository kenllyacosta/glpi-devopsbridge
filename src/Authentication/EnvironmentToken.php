<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Authentication;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use InvalidArgumentException;

/** Opaque header adapter; acquisition and encrypted persistence are separate. */
final class EnvironmentToken implements AuthenticationProviderInterface
{
    public function __construct(
        private readonly string $mode,
        #[\SensitiveParameter] private readonly string $token,
    ) {
        if (!in_array($mode, ['entra', 'pat'], true) || $token === '' || preg_match('/[\r\n]/', $token)) {
            throw new InvalidArgumentException('Invalid authentication configuration.');
        }
    }

    public function authorizationHeader(): string
    {
        return $this->mode === 'entra' ? 'Bearer ' . $this->token : 'Basic ' . base64_encode(':' . $this->token);
    }

    /** @return array{mode: string, token: string} */
    public function __debugInfo(): array
    {
        return ['mode' => $this->mode, 'token' => '[REDACTED]'];
    }
}
