<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use InvalidArgumentException;

/** Reviewed provider process states, retained with an observation rather than guessing state names. */
final readonly class ProcessStates
{
    /** @param array<string, array{states:list<string>, completed:list<string>}> $definitions */
    private function __construct(private array $definitions)
    {
    }

    /** @param array<string, mixed> $catalog */
    public static function fromCatalog(array $catalog, string $parentType, string $childType): self
    {
        $definitions = [];
        foreach (array_unique([$parentType, $childType]) as $type) {
            $rows = $catalog['selected_types'][$type]['states'] ?? null;
            if (!is_array($rows) || !array_is_list($rows) || $rows === [] || count($rows) > 256) {
                throw new InvalidArgumentException('Process states require a fresh metadata import.');
            }
            $states = [];
            $complete = [];
            foreach ($rows as $row) {
                if (
                    !is_array($row) || !is_string($row['name'] ?? null) || !is_string($row['category'] ?? null)
                    || trim($row['category']) === ''
                ) {
                    throw new InvalidArgumentException('Invalid process state definition.');
                }
                $states[] = $row['name'];
                if ($row['category'] === 'Completed') {
                    $complete[] = $row['name'];
                }
            }
            $definitions[$type] = ['states' => $states, 'completed' => $complete];
        }
        return self::fromData($definitions);
    }

    public static function fromData(mixed $definitions): self
    {
        if (!is_array($definitions) || array_is_list($definitions) || count($definitions) > 2) {
            throw new InvalidArgumentException('Invalid saved process states.');
        }
        $valid = [];
        foreach ($definitions as $type => $definition) {
            if (
                !is_string($type) || trim($type) === '' || strlen($type) > 128 || preg_match('/[\x00-\x1f\x7f]/', $type)
                || !is_array($definition) || count($definition) !== 2
                || !array_key_exists('states', $definition) || !array_key_exists('completed', $definition)
            ) {
                throw new InvalidArgumentException('Invalid saved process definition.');
            }
            $states = self::names($definition['states'], false);
            $completed = self::names($definition['completed'], true);
            if (array_diff($completed, $states) !== []) {
                throw new InvalidArgumentException('A completion state is not part of the reviewed process.');
            }
            $valid[$type] = ['states' => $states, 'completed' => $completed];
        }
        return new self($valid);
    }

    public function validate(ObservedHierarchy $observation): void
    {
        foreach ([$observation->parent, ...$observation->children] as $item) {
            if (
                !isset($this->definitions[$item->type])
                || !in_array($item->snapshot->state, $this->definitions[$item->type]['states'], true)
            ) {
                throw new InvalidArgumentException('An observed state/type is absent from the reviewed process.');
            }
        }
    }

    /** @return array<string, list<string>> */
    public function completedStates(): array
    {
        return array_map(static fn(array $definition): array => $definition['completed'], $this->definitions);
    }

    /** @return array<string, array{states:list<string>, completed:list<string>}> */
    public function data(): array
    {
        return $this->definitions;
    }

    /** @return list<string> */
    private static function names(mixed $names, bool $allowEmpty): array
    {
        if (!is_array($names) || !array_is_list($names) || (!$allowEmpty && $names === []) || count($names) > 256) {
            throw new InvalidArgumentException('Invalid process state list.');
        }
        $valid = [];
        foreach ($names as $name) {
            if (
                !is_string($name) || trim($name) === '' || mb_strlen($name) > 255
                || preg_match('/[\x00-\x1f\x7f]/', $name) || in_array($name, $valid, true)
            ) {
                throw new InvalidArgumentException('Invalid or ambiguous process state name.');
            }
            $valid[] = $name;
        }
        return $valid;
    }
}
