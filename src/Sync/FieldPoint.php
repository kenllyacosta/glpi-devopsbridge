<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use InvalidArgumentException;

/** A value and its native per-side revision; never an authorization grant. */
final readonly class FieldPoint
{
    public int|string|null $value;
    public int $revision;

    public function __construct(#[\SensitiveParameter] mixed $value, mixed $revision)
    {
        if (!is_int($revision) || $revision < 1) {
            throw new InvalidArgumentException('A field revision must be a positive native integer.');
        }
        $this->value = self::scalar($value);
        $this->revision = $revision;
    }

    public static function scalar(#[\SensitiveParameter] mixed $value): int|string|null
    {
        if ($value === null || (is_int($value) && $value >= 0)) {
            return $value;
        }
        if (
            is_string($value) && trim($value) !== '' && strlen($value) <= 255
            && preg_match('//u', $value) === 1 && !preg_match('/[\x00-\x1f\x7f]/', $value)
        ) {
            return $value;
        }
        throw new InvalidArgumentException('Unsupported synchronization value.');
    }

    /** @return array<string, string|int> */
    public function __debugInfo(): array
    {
        return ['revision' => $this->revision, 'value' => '[REDACTED]'];
    }
}
