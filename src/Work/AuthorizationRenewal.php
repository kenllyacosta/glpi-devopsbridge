<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

use InvalidArgumentException;
use RuntimeException;

/** Renewal never changes node state, rearms a POST or transfers actor ownership. */
final readonly class AuthorizationRenewal
{
    public function __construct(public string $fingerprint, public int $revision, public int $actor)
    {
        if (!preg_match('/\A[0-9a-f]{64}\z/D', $fingerprint) || min($revision, $actor) < 1) {
            throw new InvalidArgumentException('Invalid work authorization.');
        }
    }

    /** @param list<array{state:string, lease_until:int}> $nodes */
    public function renew(string $fingerprint, int $actor, int $expectedRevision, array $nodes, int $now): self
    {
        if ($actor !== $this->actor || $expectedRevision !== $this->revision || $this->fingerprint === $fingerprint) {
            throw new RuntimeException('Authorization changed or belongs to another actor.');
        }
        if ($nodes === [] || count($nodes) > 51 || $now < 1) {
            throw new InvalidArgumentException('Invalid authorization review.');
        }
        $incomplete = false;
        foreach ($nodes as $node) {
            $state = NodeState::tryFrom($node['state']);
            if ($state === null || $node['lease_until'] < 0) {
                throw new RuntimeException('Unknown operation state requires review.');
            }
            if (in_array($node['state'], ['validating', 'sending', 'verifying', 'reconciling'], true) && $node['lease_until'] > $now) {
                throw new RuntimeException('An active lease prevents authorization renewal.');
            }
            $incomplete = $incomplete || $state !== NodeState::COMPLETED;
        }
        if (!$incomplete || $this->revision === PHP_INT_MAX) {
            throw new RuntimeException('No pending authorization can be renewed.');
        }
        return new self($fingerprint, $this->revision + 1, $actor);
    }
}
