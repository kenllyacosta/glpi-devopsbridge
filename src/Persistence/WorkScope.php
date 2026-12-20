<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use InvalidArgumentException;

/** Construct exclusively from freshly authorized native ticket/connection records. */
final readonly class WorkScope
{
    public function __construct(
        public int $entityId,
        public int $connectionId,
        public int $ticketId,
        public int $userId,
        public string $projectGuid,
        public string $connectionFingerprint,
    ) {
        if (
            $entityId < 0 || min($connectionId, $ticketId, $userId) < 1
            || !preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/D', $projectGuid)
            || !preg_match('/\A[0-9a-f]{64}\z/D', $connectionFingerprint)
        ) {
            throw new InvalidArgumentException('Invalid work operation scope.');
        }
    }

    /** @return array<string, int|string> */
    public function criteria(): array
    {
        return $this->identity() + ['connection_fingerprint' => $this->connectionFingerprint];
    }

    /** Immutable actor/destination identity; never sufficient to authorize another send.
     * @return array<string, int|string>
     */
    public function identity(): array
    {
        return ['entities_id' => $this->entityId, 'connections_id' => $this->connectionId,
            'tickets_id' => $this->ticketId, 'users_id' => $this->userId,
            'project_guid' => $this->projectGuid];
    }

    /** @return array<string, int|string> */
    public function authorized(): array
    {
        return $this->identity() + ['authorization_fingerprint' => $this->connectionFingerprint];
    }
}
