<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use Closure;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use RuntimeException;

/** Read-only catalog/token transport with fresh authorization and a bounded run budget. */
final class MetadataTransport implements JsonTransportInterface
{
    private int $requests = 0;

    public function __construct(
        private readonly Closure $authorize,
        private readonly float $deadline,
        private readonly JsonTransportInterface $transport = new SecureTransport(),
    ) {
    }

    public function json(
        string $url,
        #[\SensitiveParameter] string $authorization = '',
        #[\SensitiveParameter] ?string $form = null,
        array $limits = [],
    ): array {
        ($this->authorize)();
        $remaining = (int) floor($this->deadline - microtime(true));
        if (++$this->requests > 64 || $remaining < 5) {
            throw new RuntimeException('Metadata refresh budget exhausted.');
        }
        $limits['connect_timeout'] = min(3, (int) ($limits['connect_timeout'] ?? 3));
        $limits['request_timeout'] = min(10, $remaining, (int) ($limits['request_timeout'] ?? 10));
        $result = $this->transport->json($url, $authorization, $form, $limits);
        ($this->authorize)();
        return $result;
    }
}
