<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

interface WorkItemTransportInterface extends JsonTransportInterface
{
    /** The serializer accepts raw arrays and validates JSON Patch shape before I/O.
     * @param array<array-key, mixed> $document
     * @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    public function postJsonPatch(string $url, array $document, string $authorization, array $limits = []): array;

    /** @param array<string, mixed> $document
     * @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    public function postQuery(string $url, array $document, string $authorization, array $limits = []): array;
}
