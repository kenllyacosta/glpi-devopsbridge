<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Configuration;

/** Detect ordinary browser form truncation. This is not authentication or a CSRF token. */
final class FormCompleteness
{
    /** @param array<string, mixed> $input */
    public static function assertComplete(#[\SensitiveParameter] array $input): void
    {
        if (($input['_devopsbridge_end'] ?? null) !== '1') {
            throw new IncompleteFormException('Incomplete form submission.');
        }
    }
}
