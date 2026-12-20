<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

use InvalidArgumentException;

final readonly class RemoteWorkItem
{
    /** @var list<int> */
    public array $children;

    /** @param array<string, mixed> $fields
     * @param list<int> $parents
     * @param list<string> $correlations
     * @param list<int> $children
     */
    public function __construct(
        public int $id,
        public int $revision,
        public string $type,
        public array $fields,
        public array $parents,
        public array $correlations = [],
        public string $state = '',
        array $children = [],
    ) {
        new CreatedWorkItem($id, $revision);
        if ($revision < 1 || $type === '' || count($parents) > 1) {
            throw new InvalidArgumentException('Invalid remote work item state.');
        }
        if (count($children) > 1024 || count(array_unique($children, SORT_REGULAR)) !== count($children)) {
            throw new InvalidArgumentException('Invalid child relations.');
        }
        foreach ($children as $child) {
            if ($child < 1 || $child === $id) {
                throw new InvalidArgumentException('Invalid child relation ID.');
            }
        }
        sort($children, SORT_NUMERIC);
        $this->children = $children;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['id' => $this->id, 'revision' => $this->revision, 'type' => $this->type,
            'parents' => $this->parents, 'children' => count($this->children), 'fields' => '[REDACTED]'];
    }
}
