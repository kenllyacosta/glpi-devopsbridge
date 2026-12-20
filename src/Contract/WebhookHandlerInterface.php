<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

interface WebhookHandlerInterface
{
    /**
     * Authentication and tenant scoping must precede handling.
     * @param array<string, mixed> $event
     */
    public function handle(array $event, int $connectionId): void;
}
