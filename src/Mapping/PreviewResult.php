<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Mapping;

final readonly class PreviewResult
{
    /**
     * @param array<string, scalar> $fields
     * @param list<array{field: string, code: string}> $errors
     * @param array<string, string> $provenance
     */
    public function __construct(public array $fields, public array $errors, public array $provenance)
    {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'status' => $this->errors === [] ? 'preview_ready' : 'blocked',
            'requires_remote_validation' => true,
            'fields' => $this->fields,
            'errors' => $this->errors,
            'provenance' => $this->provenance,
        ];
    }
}
