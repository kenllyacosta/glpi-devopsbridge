<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Routing;

use InvalidArgumentException;

final readonly class RoutingTarget
{
    public function __construct(
        public int $entityId,
        public int $connectionId,
        public string $projectId,
        public ?string $teamId,
        public string $areaPath,
        public ?string $iterationPath = null,
        public ?string $customerId = null,
        public bool $active = false
    ) {
        if (
            $entityId < 0 || $connectionId < 1 || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9-]{0,127}\z/', $projectId)
            || trim($areaPath) === '' || strlen($areaPath) > 1024 || preg_match('/[\x00-\x1f\x7f]/', $areaPath)
            || ($iterationPath !== null && (strlen($iterationPath) > 1024 || preg_match('/[\x00-\x1f\x7f]/', $iterationPath)))
            || ($teamId !== null && !preg_match('/\A[A-Za-z0-9][A-Za-z0-9-]{0,127}\z/', $teamId))
            || ($customerId !== null && (trim($customerId) === '' || strlen($customerId) > 255
                || preg_match('/[\x00-\x1f\x7f]/', $customerId)))
        ) {
            throw new InvalidArgumentException('Invalid normalized routing target.');
        }
    }

    public function scopeKey(): string
    {
        return $this->connectionId . ':' . $this->projectId;
    }
}
