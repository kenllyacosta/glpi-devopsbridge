<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Templates;

use GlpiPlugin\Devopsbridge\Work\WorkItemFields;
use InvalidArgumentException;

/** Literal, reviewable Task data; this class never evaluates variables or copies a ticket. */
final readonly class TaskTemplate
{
    /** @var list<array<string, string>> */
    public array $tasks;

    /** @param array<array-key, mixed> $tasks Untrusted decoded template data. */
    public function __construct(
        public int $entityId,
        public int $connectionId,
        public string $projectGuid,
        public string $childType,
        public int $categoryId,
        public int $requestType,
        public bool $active,
        #[\SensitiveParameter] array $tasks,
    ) {
        if (
            $entityId < 0 || $connectionId < 1 || $categoryId < 0 || !in_array($requestType, [0, 1, 2], true)
            || !preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/D', $projectGuid)
            || $childType === '' || strlen($childType) > 128 || !array_is_list($tasks) || count($tasks) < 1 || count($tasks) > 50
        ) {
            throw new InvalidArgumentException('Invalid template scope or size.');
        }
        $normalized = [];
        $size = 0;
        foreach ($tasks as $task) {
            if (!is_array($task) || array_is_list($task) || count($task) > 256) {
                throw new InvalidArgumentException('Invalid template fields.');
            }
            $fields = [];
            foreach ($task as $name => $value) {
                if (
                    !is_string($name) || !preg_match('/\A[A-Za-z][A-Za-z0-9_.-]{0,254}\z/D', $name)
                    || in_array($name, WorkItemFields::SERVER_CONTROLLED, true) || !is_string($value) || strlen($value) > 32768
                ) {
                    throw new InvalidArgumentException('Invalid template field value.');
                }
                $size += strlen($name) + strlen($value);
                if ($size > 524288) {
                    throw new InvalidArgumentException('Template exceeds its budget.');
                }
                $fields[$name] = $value;
            }
            if (!isset($fields['System.Title']) || trim($fields['System.Title']) === '' || mb_strlen($fields['System.Title']) > 255) {
                throw new InvalidArgumentException('Every template task requires an explicit title.');
            }
            $normalized[] = $fields;
        }
        if (strlen(json_encode($normalized, JSON_THROW_ON_ERROR)) > 524288) {
            throw new InvalidArgumentException('Encoded template exceeds its budget.');
        }
        $this->tasks = $normalized;
    }

    public function matches(
        int $entityId,
        int $connectionId,
        string $projectGuid,
        string $childType,
        int $categoryId,
        int $requestType,
    ): bool {
        return $this->active && $this->entityId === $entityId && $this->connectionId === $connectionId
            && $this->projectGuid === $projectGuid && $this->childType === $childType
            && ($this->categoryId === 0 || $this->categoryId === $categoryId)
            && ($this->requestType === 0 || $this->requestType === $requestType);
    }

    /** Existing authored fields are retained; applying a template never approves a transfer.
     * @param list<array<string, string>> $draft
     * @return list<array<string, string>>
     */
    public function appendTo(#[\SensitiveParameter] array $draft): array
    {
        if ($draft === [] || count($draft) + count($this->tasks) > 51) {
            throw new InvalidArgumentException('A parent and at most fifty children are permitted.');
        }
        return array_merge($draft, $this->tasks);
    }

    /** @param list<array<string, string>> $draft
     * @return list<array<string, string>>
     */
    public function appendTasksTo(#[\SensitiveParameter] array $draft): array
    {
        if (count($draft) + count($this->tasks) > 50) {
            throw new InvalidArgumentException('At most fifty children are permitted in one Task batch.');
        }
        return array_merge($draft, $this->tasks);
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['entity' => $this->entityId, 'connection' => $this->connectionId, 'task_count' => count($this->tasks),
            'tasks' => '[REDACTED]'];
    }
}
