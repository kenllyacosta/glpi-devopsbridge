<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Contract\WorkItemServiceInterface;
use InvalidArgumentException;

final readonly class WorkItemPreview implements WorkItemServiceInterface
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param array<array-key, mixed> $fields
     * @param list<string> $allowedFields
     * @return list<array<string, mixed>>
     */
    public function preview(array $fields, array $allowedFields, ?int $parentId = null): array
    {
        if (
            !isset($fields['System.Title']) || !is_string($fields['System.Title'])
            || trim($fields['System.Title']) === '' || mb_strlen($fields['System.Title']) > 255
        ) {
            throw new InvalidArgumentException('A title of 1 to 255 characters is required.');
        }
        $patch = [];
        foreach ($fields as $reference => $value) {
            if (
                !is_string($reference) || !preg_match('/\A[A-Za-z][A-Za-z0-9_.-]*\z/', $reference)
                || !in_array($reference, $allowedFields, true) || !is_scalar($value)
            ) {
                throw new InvalidArgumentException('Unsupported field or value.');
            }
            $patch[] = ['op' => 'add', 'path' => '/fields/' . $reference, 'value' => $value];
        }
        if ($parentId !== null) {
            $patch[] = ['op' => 'add', 'path' => '/relations/-', 'value' => [
                'rel' => 'System.LinkTypes.Hierarchy-Reverse',
                'url' => $this->connection->workItemUrl($parentId),
            ]];
        }
        return $patch;
    }
}
