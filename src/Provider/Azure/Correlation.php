<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use InvalidArgumentException;

final class Correlation
{
    public static function generate(): string
    {
        return 'DBRIDGE-' . bin2hex(random_bytes(16));
    }

    public static function validate(string $marker): void
    {
        if (!preg_match('/\ADBRIDGE-[a-f0-9]{32}\z/', $marker)) {
            throw new InvalidArgumentException('Invalid operation correlation.');
        }
    }

    /** @param array<string, scalar> $fields
     * @return array<string, scalar>
     */
    public static function apply(array $fields, string $marker): array
    {
        self::validate($marker);
        $tags = $fields['System.Tags'] ?? '';
        if (!is_string($tags) || strlen($tags) > 2048 || preg_match('/[\x00-\x1f\x7f]/', $tags)) {
            throw new InvalidArgumentException('Invalid work item tags.');
        }
        $values = array_values(array_filter(array_map('trim', explode(';', $tags)), static fn (string $tag): bool => $tag !== ''));
        if (count($values) > 50) {
            throw new InvalidArgumentException('Too many work item tags.');
        }
        foreach ($values as $tag) {
            if (str_starts_with(strtoupper($tag), 'DBRIDGE-') && $tag !== $marker) {
                throw new InvalidArgumentException('The operation correlation tag is reserved.');
            }
        }
        $values[] = $marker;
        $fields['System.Tags'] = implode('; ', array_unique($values));
        return $fields;
    }

    /** @param array<string, mixed> $fields */
    public static function present(array $fields, string $marker): bool
    {
        self::validate($marker);
        return is_string($fields['System.Tags'] ?? null)
            && in_array($marker, array_map('trim', explode(';', $fields['System.Tags'])), true);
    }

    /** @param array<string, mixed> $fields
     * @return list<string>
     */
    public static function extract(array $fields): array
    {
        if (!is_string($fields['System.Tags'] ?? null)) {
            return [];
        }
        return array_values(array_filter(
            array_map('trim', explode(';', $fields['System.Tags'])),
            static fn (string $tag): bool => preg_match('/\ADBRIDGE-[a-f0-9]{32}\z/', $tag) === 1
        ));
    }
}
