<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

interface WorkItemServiceInterface
{
    /**
     * Build a preview, without performing a remote write.
     * @param array<array-key, mixed> $fields
     * @param list<string> $allowedFields
     * @return list<array<string, mixed>>
     */
    public function preview(array $fields, array $allowedFields, ?int $parentId = null): array;
}
