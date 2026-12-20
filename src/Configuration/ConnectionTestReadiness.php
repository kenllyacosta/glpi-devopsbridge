<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Configuration;

use InvalidArgumentException;

/** Testing never saves or silently ignores credentials edited in the form. */
final class ConnectionTestReadiness
{
    public const READY = 'ready';
    public const UNSAVED = 'unsaved';
    public const INACTIVE = 'inactive';

    /** @param array<string, mixed> $submitted
     * @param array<string, mixed> $stored
     */
    public static function evaluate(array $submitted, array $stored): string
    {
        if (($submitted['credential'] ?? '') !== '') {
            return self::UNSAVED;
        }
        try {
            if (ConnectionSettings::validate($submitted) !== ConnectionSettings::validate($stored)) {
                return self::UNSAVED;
            }
        } catch (InvalidArgumentException) {
            return self::UNSAVED;
        }
        return (int) $stored['is_active'] === 1 ? self::READY : self::INACTIVE;
    }
}
