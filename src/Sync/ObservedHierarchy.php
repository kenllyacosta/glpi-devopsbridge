<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use InvalidArgumentException;
use RuntimeException;

/** Complete bounded observation only. Membership and every child have independent revisions. */
final readonly class ObservedHierarchy
{
    /** @var list<ObservedItem> */
    public array $children;

    /** Typed facts only: native/provider adapters must validate raw documents before construction.
     * @param list<ObservedItem> $children
     * @param list<int> $expectedChildren From independently verified parent relations, never client input.
     */
    public function __construct(public ObservedItem $parent, array $children, array $expectedChildren)
    {
        if (
            $parent->parentId !== null || count($children) > 200
            || count($expectedChildren) > 200 || count(array_unique($expectedChildren, SORT_REGULAR)) !== count($expectedChildren)
        ) {
            throw new InvalidArgumentException('Invalid or incomplete observed hierarchy.');
        }
        foreach ($expectedChildren as $id) {
            if ($id < 1 || $id === $parent->id) {
                throw new InvalidArgumentException('Invalid observed child ID.');
            }
        }
        $actual = [];
        foreach ($children as $child) {
            if ($child->parentId !== $parent->id || in_array($child->id, $actual, true)) {
                throw new InvalidArgumentException('A child is duplicated or outside the verified hierarchy.');
            }
            $actual[] = $child->id;
        }
        sort($actual, SORT_NUMERIC);
        sort($expectedChildren, SORT_NUMERIC);
        if ($actual !== $expectedChildren) {
            throw new InvalidArgumentException('Provider omitted or added an unverified child.');
        }
        usort($children, static fn(ObservedItem $left, ObservedItem $right): int => $left->id <=> $right->id);
        $this->children = $children;
    }

    /** Returns false for an exact duplicate. Caller must additionally enforce native scope/version CAS. */
    public function succeeds(self $previous): bool
    {
        $this->ordered($previous->parent, $this->parent);
        if (
            $this->parent->snapshot->revision === $previous->parent->snapshot->revision
            && array_column($this->data()['children'], 'id') !== array_column($previous->data()['children'], 'id')
        ) {
            throw new RuntimeException('Membership changed without a newer parent revision.');
        }
        $older = [];
        foreach ($previous->children as $child) {
            $older[$child->id] = $child;
        }
        foreach ($this->children as $child) {
            if (isset($older[$child->id])) {
                $this->ordered($older[$child->id], $child);
            }
        }
        return $this->data() !== $previous->data();
    }

    /** @param array<string, list<string>> $completedStates Server-derived discovered/configured process states by type.
     * @return array{total:int, completed:int, percent:?float, work_percent:?float}
     */
    public function progress(array $completedStates): array
    {
        $complete = 0;
        $remaining = 0.0;
        $worked = 0.0;
        $knownWork = true;
        foreach ($this->children as $child) {
            if (!isset($completedStates[$child->type])) {
                throw new InvalidArgumentException('Child process completion states need review.');
            }
            foreach ($completedStates[$child->type] as $state) {
                if (trim($state) === '') {
                    throw new InvalidArgumentException('Invalid process completion state.');
                }
            }
            $complete += in_array($child->snapshot->state, $completedStates[$child->type], true) ? 1 : 0;
            $knownWork = $knownWork && $child->remainingWork !== null && $child->completedWork !== null;
            $remaining += $child->remainingWork ?? 0;
            $worked += $child->completedWork ?? 0;
        }
        $total = count($this->children);
        return ['total' => $total, 'completed' => $complete, 'percent' => $total === 0 ? null : 100.0 * $complete / $total,
            'work_percent' => !$knownWork || $worked + $remaining <= 0 ? null : 100.0 * $worked / ($worked + $remaining)];
    }

    /** @return array{parent:array<string, int|string|float|null>, children:list<array<string, int|string|float|null>>} */
    public function data(): array
    {
        return ['parent' => $this->parent->data(),
            'children' => array_map(static fn(ObservedItem $item): array => $item->data(), $this->children)];
    }

    /** Reconstruct previously verified encrypted cache data; the native adapter must bind its root/entity again. */
    public static function fromData(mixed $data): self
    {
        if (
            !is_array($data) || count($data) !== 2 || !array_key_exists('parent', $data)
            || !is_array($data['children'] ?? null) || !array_is_list($data['children']) || count($data['children']) > 200
        ) {
            throw new InvalidArgumentException('Invalid saved hierarchy observation.');
        }
        $parent = ObservedItem::fromData($data['parent']);
        $children = array_map(ObservedItem::fromData(...), $data['children']);
        return new self($parent, $children, array_map(static fn(ObservedItem $item): int => $item->id, $children));
    }

    private function ordered(ObservedItem $old, ObservedItem $new): void
    {
        if (
            $old->id !== $new->id || $old->type !== $new->type || $old->parentId !== $new->parentId
            || $new->snapshot->revision < $old->snapshot->revision
            || ($new->snapshot->revision === $old->snapshot->revision && $new->data() !== $old->data())
        ) {
            throw new RuntimeException('Stale or conflicting Work Item observation.');
        }
    }

    /** @return array<string, int|string> */
    public function __debugInfo(): array
    {
        return ['parent_id' => $this->parent->id, 'children' => count($this->children), 'content' => '[REDACTED]'];
    }
}
