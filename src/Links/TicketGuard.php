<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Links;

use InvalidArgumentException;
use RuntimeException;

/** Pure transition rules. Persistence must additionally enforce versioned CAS and native authorization. */
final readonly class TicketGuard
{
    public function __construct(
        public int $entityId,
        public int $connectionId,
        public int $ticketId,
        public string $organization,
        public string $projectGuid,
        public string $state,
        public int $version,
        public int $operationId = 0,
        public int $rootId = 0,
        public string $provider = 'azure',
    ) {
        if (
            $entityId < 0 || min($connectionId, $ticketId, $version) < 1 || min($operationId, $rootId) < 0
            || !in_array($state, ['reserved', 'linked', 'detached', 'review'], true)
            || ($state === 'reserved' && ($operationId < 1 || $rootId !== 0))
            || ($state === 'linked' && $rootId < 1)
        ) {
            throw new InvalidArgumentException('Invalid ticket association guard.');
        }
        // Review may represent an older operation whose canonical origin cannot be established.
        if ($state !== 'review') {
            new RemoteRoot($provider, $organization, $projectGuid, 1, $entityId, 'identity');
        }
    }

    public function attach(RemoteRoot $root, int $rootId, int $expectedVersion, int $operationId): self
    {
        $this->checkVersion($expectedVersion);
        $this->checkIdentity($root);
        if ($rootId < 1 || $this->state !== 'reserved' || $operationId !== $this->operationId) {
            throw new RuntimeException('A creation reservation cannot be replaced by another association.');
        }
        return $this->next('linked', $rootId);
    }

    /** Re-linking an original creation can only restore its already verified root. */
    public function relink(RemoteRoot $root, int $rootId, int $expectedVersion): self
    {
        $this->checkVersion($expectedVersion);
        $this->checkIdentity($root);
        if (
            $this->state !== 'detached' || $rootId < 1
            || ($this->operationId > 0 && $rootId !== $this->rootId)
        ) {
            throw new RuntimeException('The existing reservation requires review.');
        }
        return $this->next('linked', $rootId);
    }

    /** The caller obtains pending states from the same native transaction as the CAS. */
    public function detach(int $expectedVersion, bool $hasUncertainOrInFlightWork): self
    {
        $this->checkVersion($expectedVersion);
        if ($this->state !== 'linked' || $hasUncertainOrInFlightWork) {
            throw new RuntimeException('Resolve in-flight or uncertain work before unlinking.');
        }
        return $this->next('detached', $this->rootId);
    }

    public function permitsCreation(int $operationId, ?int $parentRootId): bool
    {
        return $operationId > 0 && $this->operationId === $operationId
            && (($this->state === 'reserved' && $parentRootId === null)
                || ($this->state === 'linked' && $parentRootId === $this->rootId));
    }

    public function permitsTasks(int $rootId): bool
    {
        return $this->state === 'linked' && $rootId > 0 && $rootId === $this->rootId;
    }

    private function checkVersion(int $expected): void
    {
        if ($expected !== $this->version || $this->version === PHP_INT_MAX) {
            throw new RuntimeException('The association changed; reload before confirming.');
        }
    }

    private function checkIdentity(RemoteRoot $root): void
    {
        if (
            $root->entityId !== $this->entityId || $root->organization !== $this->organization
            || $root->projectGuid !== $this->projectGuid || $root->provider !== $this->provider
        ) {
            throw new RuntimeException('The remote identity is outside the authorized association.');
        }
    }

    private function next(string $state, int $rootId): self
    {
        return new self(
            $this->entityId,
            $this->connectionId,
            $this->ticketId,
            $this->organization,
            $this->projectGuid,
            $state,
            $this->version + 1,
            $this->operationId,
            $rootId,
            $this->provider
        );
    }
}
