<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Links;

use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use InvalidArgumentException;

/** Immutable canonical identity, independent of mutable connection credentials or names. */
final readonly class RemoteRoot
{
    public function __construct(
        public string $provider,
        public string $organization,
        public string $projectGuid,
        public int $remoteId,
        public int $entityId,
        public string $type,
    ) {
        if (
            !preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D', $provider) || $organization === '' || strlen($organization) > 255
            || preg_match('/[\x00-\x1f\x7f]/', $organization) || $entityId < 0 || $type === '' || mb_strlen($type) > 255
            || preg_match('/[\x00-\x1f\x7f]/', $type)
            || !preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/D', $projectGuid)
        ) {
            throw new InvalidArgumentException('Invalid canonical work item identity.');
        }
        new CreatedWorkItem($remoteId);
    }

    /** Global identity excludes entity so the same card cannot silently cross an entity boundary.
     * @return array<string, int|string>
     */
    public function identity(): array
    {
        return ['provider' => $this->provider, 'organization' => $this->organization,
            'project_guid' => $this->projectGuid, 'remote_id' => $this->remoteId];
    }
}
