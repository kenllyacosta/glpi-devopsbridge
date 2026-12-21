<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

final class WorkItemFields
{
    /** Require authored text, including when Azure treats Description as optional.
     * This checks presence; it is not an HTML sanitizer.
     * @param array<string, mixed> $fields
     */
    public static function requireDescription(array $fields): void
    {
        $value = $fields['System.Description'] ?? null;
        if (!is_string($value) || strlen($value) > 32768) {
            throw new \InvalidArgumentException('Every Work Item requires a non-empty Description.');
        }
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/[^\p{Z}\p{C}\s]/u', $text) !== 1) {
            throw new \InvalidArgumentException('Every Work Item requires a non-empty Description.');
        }
    }

    public const SERVER_CONTROLLED = ['System.TeamProject', 'System.WorkItemType', 'System.Id', 'System.Rev', 'System.History',
        'System.CreatedBy', 'System.CreatedDate', 'System.ChangedBy', 'System.ChangedDate',
        'System.AreaId', 'System.IterationId'];
}
