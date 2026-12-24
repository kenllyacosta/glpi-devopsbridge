<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Mapping;

use InvalidArgumentException;

/** Provider-neutral metadata normalized from a verified project import. */
final readonly class FieldDefinition
{
    /** @var list<scalar> */
    public array $allowedValues;

    /** @param array<array-key, mixed> $allowedValues */
    public function __construct(
        public string $reference,
        public string $kind,
        public bool $required,
        public bool $writable,
        array $allowedValues = []
    ) {
        if (
            !preg_match('/\A[A-Za-z][A-Za-z0-9_.-]{0,254}\z/', $reference)
            || !in_array($kind, ['string', 'integer', 'number', 'boolean'], true)
            || count($allowedValues) > 1000
        ) {
            throw new InvalidArgumentException('Invalid normalized field metadata.');
        }
        $normalized = [];
        foreach ($allowedValues as $value) {
            if (!is_scalar($value) || (is_float($value) && !is_finite($value))) {
                throw new InvalidArgumentException('Invalid allowed field value.');
            }
            $normalized[] = $value;
        }
        $this->allowedValues = $normalized;
    }
}
