<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use GlpiPlugin\Devopsbridge\Work\WorkNode;

interface WorkStoreInterface
{
    /** Atomic fenced claim. Children are eligible only after the parent is verified.
     * Expired sending claims become uncertain, never ready. Known IDs are read-only retries.
     */
    public function claim(int $operationId, string $owner, int $now, bool $reconcile = false): ?WorkNode;

    /** Persist sending before the provider POST; throw LeaseLostException on a stale fence. */
    public function sending(WorkNode $node): void;

    /** Persist a received remote ID before any verification/read or child operation. */
    public function created(WorkNode $node, CreatedWorkItem $item): void;

    public function complete(WorkNode $node, RemoteWorkItem $item): void;

    /** Never erase a known remote ID. False uncertainty is permitted only for definite rejection or pre-send failures. */
    public function failed(WorkNode $node, string $code, bool $uncertain, int $retryAfter = 0): void;
}
