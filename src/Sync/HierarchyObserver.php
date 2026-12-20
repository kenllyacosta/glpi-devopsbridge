<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use Closure;
use GlpiPlugin\Devopsbridge\Contract\ObservationReaderInterface;
use InvalidArgumentException;
use RuntimeException;

/** Bounded observation orchestration only. Native persistence must authorize and CAS again. */
final readonly class HierarchyObserver
{
    private Closure $authorize;

    /** @param callable():void $authorize Fresh native actor/entity/root policy before each read and return. */
    public function __construct(private ObservationReaderInterface $reader, callable $authorize)
    {
        $this->authorize = Closure::fromCallable($authorize);
    }

    public function observe(int $rootId, string $parentType, string $childType): ObservedHierarchy
    {
        if ($rootId < 1 || trim($parentType) === '' || trim($childType) === '') {
            throw new InvalidArgumentException('A verified root and configured process types are required.');
        }
        ($this->authorize)();
        $root = $this->reader->get($rootId);
        if ($root->id !== $rootId || $root->type !== $parentType || count($root->children) > 200) {
            throw new RuntimeException('The root type or bounded child membership requires review.');
        }
        $parent = ObservedItem::fromRemote($root);
        ($this->authorize)();
        $children = [];
        foreach ($this->reader->getMany($root->children) as $item) {
            if ($item->type !== $childType) {
                throw new RuntimeException('An observed child has an unconfigured type.');
            }
            $children[] = ObservedItem::fromRemote($item, $rootId);
        }
        ($this->authorize)();
        $again = $this->reader->get($rootId);
        if (
            $again->id !== $rootId || $again->type !== $parentType || $again->children !== $root->children
            || ObservedItem::fromRemote($again)->data() !== $parent->data()
        ) {
            throw new RuntimeException('The parent changed while reading its children; observe again.');
        }
        $observation = new ObservedHierarchy($parent, $children, $root->children);
        ($this->authorize)();
        return $observation;
    }
}
