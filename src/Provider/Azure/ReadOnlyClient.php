<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\DevOpsProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use RuntimeException;

/** Isolated connectivity POC: fixed HTTPS origin, no redirects, no remote writes. */
final readonly class ReadOnlyClient implements DevOpsProviderInterface
{
    /** @param array<string, mixed> $limits */
    public function __construct(
        private Connection $connection,
        private AuthenticationProviderInterface $authentication,
        private array $limits = [],
        private JsonTransportInterface $transport = new SecureTransport(),
    ) {
    }

    /** @return array{id: string, name: string} */
    public function testConnection(): array
    {
        $url = 'https://dev.azure.com/' . rawurlencode($this->connection->organization)
            . '/_apis/projects/' . rawurlencode($this->connection->project) . '?api-version=7.1';
        $data = $this->transport->json($url, $this->authentication->authorizationHeader(), limits: $this->limits);
        if (!is_string($data['id'] ?? null) || !is_string($data['name'] ?? null)) {
            throw new RuntimeException('Unexpected project response.');
        }
        return ['id' => $data['id'], 'name' => $data['name']];
    }
}
