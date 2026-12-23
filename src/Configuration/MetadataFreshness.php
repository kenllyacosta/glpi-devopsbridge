<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Configuration;

final class MetadataFreshness
{
    public const TTL = 3600;
    public const REFRESH_AFTER = 2700;

    /** @param array<string, mixed> $fields */
    public static function needsRefresh(array $fields, string $fingerprint, int $now): bool
    {
        return (int) ($fields['is_active'] ?? 0) === 1 && (
            !hash_equals($fingerprint, (string) ($fields['metadata_fingerprint'] ?? ''))
            || (int) ($fields['metadata_imported_at'] ?? 0) <= $now - self::REFRESH_AFTER
            || !is_string($fields['metadata_json'] ?? null) || $fields['metadata_json'] === ''
        );
    }
}
