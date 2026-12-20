<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

interface JsonTransportInterface
{
    /** @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array;
}
