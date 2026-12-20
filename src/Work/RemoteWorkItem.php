<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

use InvalidArgumentException;

final readonly class RemoteWorkItem
{
    /** @param array<string, mixed> $fields
     * @param list<int> $parents
     * @param list<string> $correlations
     */
    public function __construct(
        public int $id,
        public int $revision,
        public string $type,
        public array $fields,
        public array $parents,
        public array $correlations = [],
        public string $state = '',
    ) {
        new CreatedWorkItem($id, $revision);
        if ($revision < 1 || $type === '' || count($parents) > 1) {
            throw new InvalidArgumentException('Invalid remote work item state.');
        }
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['id' => $this->id, 'revision' => $this->revision, 'type' => $this->type,
            'parents' => $this->parents, 'fields' => '[REDACTED]'];
    }
}
