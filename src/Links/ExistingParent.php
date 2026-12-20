<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Links;

use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use InvalidArgumentException;
use RuntimeException;

/** Read-verified reference only. It never grants a new parent create or a parent tag mutation. */
final readonly class ExistingParent
{
    public int $revision;

    public function __construct(public int $rootId, public RemoteRoot $identity, RemoteWorkItem $read)
    {
        if ($rootId < 1) {
            throw new InvalidArgumentException('Invalid parent reference.');
        }
        if ($read->id !== $identity->remoteId || $read->type !== $identity->type) {
            throw new RuntimeException('The existing parent changed identity or type.');
        }
        $this->revision = $read->revision;
    }
}
