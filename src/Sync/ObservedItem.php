<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use InvalidArgumentException;

/** Minimized provider facts; no descriptions, people, comments, attachments or URLs. */
final readonly class ObservedItem
{
    public function __construct(
        public int $id,
        public string $type,
        public WorkItemSnapshot $snapshot,
        public ?int $parentId = null,
        public ?float $remainingWork = null,
        public ?float $completedWork = null,
    ) {
        if (
            $id < 1 || trim($type) === '' || mb_strlen($type) > 255 || preg_match('/[\x00-\x1f\x7f]/', $type)
            || ($parentId !== null && ($parentId < 1 || $parentId === $id))
            || trim($snapshot->title) === '' || trim($snapshot->state) === ''
        ) {
            throw new InvalidArgumentException('Invalid observed Work Item.');
        }
        foreach ([$remainingWork, $completedWork] as $value) {
            if ($value !== null && (!is_finite($value) || $value < 0 || $value > 1000000000)) {
                throw new InvalidArgumentException('Invalid observed work estimate.');
            }
        }
    }

    public static function fromRemote(RemoteWorkItem $item, ?int $expectedParent = null): self
    {
        if ($expectedParent !== null && $item->parents !== [$expectedParent]) {
            throw new InvalidArgumentException('Observed child has another or missing parent.');
        }
        return new self(
            $item->id,
            $item->type,
            WorkItemSnapshot::fromRemote($item),
            $expectedParent,
            self::estimate($item, 'Microsoft.VSTS.Scheduling.RemainingWork'),
            self::estimate($item, 'Microsoft.VSTS.Scheduling.CompletedWork')
        );
    }

    /** @return array<string, int|string|float|null> */
    public function data(): array
    {
        return ['id' => $this->id, 'type' => $this->type, 'parent_id' => $this->parentId] + $this->snapshot->data()
            + ['remaining_work' => $this->remainingWork, 'completed_work' => $this->completedWork];
    }

    /** Decode only the plugin's minimized encrypted-cache schema, never arbitrary provider fields. */
    public static function fromData(mixed $data): self
    {
        $keys = ['id', 'type', 'parent_id', 'revision', 'title', 'state', 'remaining_work', 'completed_work'];
        if (
            !is_array($data) || count($data) !== count($keys) || array_diff(array_keys($data), $keys) !== []
            || !is_int($data['id']) || !is_int($data['revision']) || !is_string($data['type'])
            || !is_string($data['title']) || !is_string($data['state'])
            || ($data['parent_id'] !== null && !is_int($data['parent_id']))
        ) {
            throw new InvalidArgumentException('Invalid minimized observation record.');
        }
        $values = [];
        foreach (['remaining_work', 'completed_work'] as $field) {
            $value = $data[$field];
            if ($value !== null && !is_int($value) && !is_float($value)) {
                throw new InvalidArgumentException('Invalid saved observation estimate.');
            }
            $values[$field] = $value === null ? null : (float) $value;
        }
        return new self(
            $data['id'],
            $data['type'],
            new WorkItemSnapshot($data['revision'], $data['title'], $data['state']),
            $data['parent_id'],
            $values['remaining_work'],
            $values['completed_work']
        );
    }

    private static function estimate(RemoteWorkItem $item, string $field): ?float
    {
        $value = $item->fields[$field] ?? null;
        if ($value !== null && !is_int($value) && !is_float($value)) {
            throw new InvalidArgumentException('Provider estimate is not numeric.');
        }
        return $value === null ? null : (float) $value;
    }

    /** @return array<string, int|string> */
    public function __debugInfo(): array
    {
        return ['id' => $this->id, 'revision' => $this->snapshot->revision, 'content' => '[REDACTED]'];
    }
}
