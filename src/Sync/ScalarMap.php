<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use InvalidArgumentException;

/** Explicit directional mapping; native adapters supply current eligible values. */
final readonly class ScalarMap
{
    /** @var array<string, int|string|null> */
    private array $targets;
    /** @var list<array{from:int|string|null, to:int|string|null}> */
    private array $pairs;

    /** @param array<array-key, mixed> $pairs
     * @param array<array-key, mixed> $allowedFrom
     * @param array<array-key, mixed> $allowedTo
     */
    public function __construct(
        #[\SensitiveParameter] array $pairs,
        #[\SensitiveParameter] array $allowedFrom,
        #[\SensitiveParameter] array $allowedTo,
    ) {
        $from = self::allowed($allowedFrom);
        $to = self::allowed($allowedTo);
        if (!array_is_list($pairs) || count($pairs) > 500) {
            throw new InvalidArgumentException('Mapping rows exceed their approved shape or budget.');
        }
        $targets = [];
        $ordered = [];
        foreach ($pairs as $pair) {
            if (!is_array($pair) || count($pair) !== 2 || !array_key_exists('from', $pair) || !array_key_exists('to', $pair)) {
                throw new InvalidArgumentException('Every mapping requires exactly two explicit values.');
            }
            $source = FieldPoint::scalar($pair['from']);
            $target = FieldPoint::scalar($pair['to']);
            $key = self::key($source);
            if (isset($ordered[$key]) || !isset($from[$key]) || !isset($to[self::key($target)])) {
                throw new InvalidArgumentException('Ambiguous or ineligible synchronization mapping.');
            }
            $targets[$key] = $target;
            $ordered[$key] = ['from' => $source, 'to' => $target];
        }
        ksort($ordered, SORT_STRING);
        $this->targets = $targets;
        $this->pairs = array_values($ordered);
    }

    public function has(#[\SensitiveParameter] mixed $source): bool
    {
        return array_key_exists(self::key(FieldPoint::scalar($source)), $this->targets);
    }

    public function targetFor(#[\SensitiveParameter] mixed $source): int|string|null
    {
        $key = self::key(FieldPoint::scalar($source));
        if (!array_key_exists($key, $this->targets)) {
            throw new InvalidArgumentException('The value has no approved mapping.');
        }
        return $this->targets[$key];
    }

    /** @return list<array{from:int|string|null, to:int|string|null}> */
    public function data(): array
    {
        return $this->pairs;
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['mapping' => '[REDACTED]'];
    }

    /** @param array<array-key, mixed> $values
     * @return array<string, true>
     */
    private static function allowed(array $values): array
    {
        if (!array_is_list($values) || count($values) > 500) {
            throw new InvalidArgumentException('Eligible mapping values exceed their shape or budget.');
        }
        $result = [];
        foreach ($values as $value) {
            $key = self::key(FieldPoint::scalar($value));
            if (isset($result[$key])) {
                throw new InvalidArgumentException('Eligible mapping values must be unique.');
            }
            $result[$key] = true;
        }
        return $result;
    }

    private static function key(int|string|null $value): string
    {
        return $value === null ? 'null:' : (is_int($value) ? 'int:' : 'string:') . $value;
    }
}
