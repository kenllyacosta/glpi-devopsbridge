<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

use InvalidArgumentException;

final readonly class WorkNode
{
    /** @param array<string, scalar> $fields */
    public function __construct(
        public int $id,
        public int $operationId,
        public int $sequence,
        public string $type,
        #[\SensitiveParameter] public array $fields,
        public string $correlation,
        public ?int $parentId,
        public int $remoteId,
        public int $attempts,
        public int $fence,
        public string $leaseOwner,
        public NodeState $state,
        public string $expectedParentType = '',
    ) {
        if (
            $id < 1 || $operationId < 1 || $sequence < 0 || $type === '' || $correlation === ''
            || $attempts < 1 || $fence < 1 || $leaseOwner === '' || $remoteId < 0
            || ($sequence > 0 && ($parentId === null || $parentId < 1))
            || ($expectedParentType !== '' && ($parentId === null || mb_strlen($expectedParentType) > 255
                || preg_match('/[\x00-\x1f\x7f]/', $expectedParentType)))
        ) {
            throw new InvalidArgumentException('Invalid durable work node.');
        }
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['id' => $this->id, 'operation' => $this->operationId, 'state' => $this->state->value,
            'remote_id' => $this->remoteId, 'fields' => '[REDACTED]'];
    }
}
