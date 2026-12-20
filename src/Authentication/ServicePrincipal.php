<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Authentication;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use InvalidArgumentException;
use RuntimeException;

final class ServicePrincipal implements AuthenticationProviderInterface
{
    private string $accessToken = '';
    private int $expiresAt = 0;

    /** @param array<string, mixed> $limits */
    public function __construct(
        private readonly string $tenantId,
        private readonly string $clientId,
        #[\SensitiveParameter] private readonly string $clientSecret,
        private readonly JsonTransportInterface $transport,
        private readonly array $limits = [],
    ) {
        foreach ([$tenantId, $clientId] as $id) {
            if (!preg_match('/\A[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}\z/', $id)) {
                throw new InvalidArgumentException('Invalid Entra application identifiers.');
            }
        }
        if ($clientSecret === '' || strlen($clientSecret) > 4096 || preg_match('/[\x00-\x1f\x7f]/', $clientSecret)) {
            throw new InvalidArgumentException('Invalid Entra application credential.');
        }
    }

    public function authorizationHeader(): string
    {
        if ($this->expiresAt <= time()) {
            $data = $this->transport->json(
                'https://login.microsoftonline.com/' . $this->tenantId . '/oauth2/v2.0/token',
                form: http_build_query([
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'scope' => 'https://app.vssps.visualstudio.com/.default',
                    'grant_type' => 'client_credentials',
                ], '', '&', PHP_QUERY_RFC3986),
                limits: $this->limits,
            );
            $token = $data['access_token'] ?? null;
            $expires = $data['expires_in'] ?? null;
            if (
                !is_string($token) || !is_int($expires) || $expires < 60 || $expires > 86400
                || ($data['token_type'] ?? '') !== 'Bearer'
            ) {
                throw new RuntimeException('Invalid Entra token response.');
            }
            // The existing adapter validates header characters without interpreting token claims.
            $this->accessToken = (new EnvironmentToken('entra', $token))->authorizationHeader();
            $this->expiresAt = time() + $expires - 30;
        }
        return $this->accessToken;
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['authentication' => 'entra_service_principal', 'credentials' => '[REDACTED]'];
    }
}
