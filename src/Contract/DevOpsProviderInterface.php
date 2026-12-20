<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

interface DevOpsProviderInterface
{
    /** @return array{id: string, name: string} */
    public function testConnection(): array;
}
