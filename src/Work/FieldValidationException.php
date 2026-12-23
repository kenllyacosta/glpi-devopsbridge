<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

/** Fixed message keys and metadata references only; never include submitted values. */
final class FieldValidationException extends \InvalidArgumentException
{
    public function __construct(public readonly int $row, public readonly string $reference, string $message, int $code = 0)
    {
        parent::__construct($message, $code);
    }
}
