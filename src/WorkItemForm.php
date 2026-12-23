<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use GlpiPlugin\Devopsbridge\Work\WorkItemFields;
use InvalidArgumentException;

/** Shared native-form projection; provider metadata remains the field authority. */
final class WorkItemForm
{
    /** Initial local suggestions only; submitted edits (including empty values) always win.
     * @param list<array<string, string>> $draft
     * @param array<string, mixed> $catalog
     * @param array<string, mixed> $ticket
     * @return list<array<string, string>>
     */
    public static function initialDraft(array $draft, bool $append, array $catalog, string $parentType, array $ticket): array
    {
        if ($draft !== []) {
            return $draft;
        }
        if ($append) {
            return [[]];
        }
        $values = [];
        foreach ($catalog['selected_types'][$parentType]['fields'] ?? [] as $field) {
            if (!($field['writable'] ?? false)) {
                continue;
            }
            if ($field['reference'] === 'System.Title' && is_string($ticket['name'] ?? null)) {
                $values['System.Title'] = $ticket['name'];
            }
            if ($field['reference'] === 'System.Description' && is_string($ticket['content'] ?? null)) {
                try {
                    $safe = WorkItemHtml::sanitize($ticket['content']);
                    $values['System.Description'] = $field['type'] === 'html'
                        ? $safe : \Glpi\RichText\RichText::getTextFromHtml($safe);
                } catch (InvalidArgumentException) {
                    // An oversized/invalid source requires a technician-authored summary, never silent truncation.
                    $values['System.Description'] = '';
                }
            }
        }
        return [$values];
    }

    /** @param array<string, mixed> $catalog
     * @param array<string, string> $values
     * @return list<array<string, mixed>>
     */
    public static function controls(array $catalog, string $type, array $values = []): array
    {
        $order = ['System.Title', 'System.Description', 'System.State', 'Microsoft.VSTS.Common.AcceptanceCriteria',
            'Microsoft.VSTS.Common.Priority', 'Microsoft.VSTS.Scheduling.StoryPoints', 'System.AssignedTo',
            'System.AreaPath', 'System.IterationPath', 'System.Tags', 'Microsoft.VSTS.Common.Activity',
            'Microsoft.VSTS.Scheduling.OriginalEstimate', 'Microsoft.VSTS.Scheduling.RemainingWork',
            'Microsoft.VSTS.Scheduling.CompletedWork'];
        $controls = [];
        $paths = [
            'System.AreaPath' => array_column($catalog['routing']['areas'] ?? [], 'path'),
            'System.IterationPath' => array_column($catalog['routing']['iterations'] ?? [], 'path'),
        ];
        foreach ($catalog['selected_types'][$type]['fields'] ?? [] as $field) {
            if (
                !($field['writable'] ?? false) || in_array($field['reference'], WorkItemFields::SERVER_CONTROLLED, true)
                || (!in_array($field['reference'], $order, true) && !($field['required'] ?? false)
                    && !str_starts_with($field['reference'], 'Custom.') && !array_key_exists($field['reference'], $values))
            ) {
                continue;
            }
            $choices = ['' => ''];
            if ($field['reference'] === 'System.State') {
                $field['allowed_values'] = array_column($catalog['selected_types'][$type]['states'] ?? [], 'name');
            }
            foreach ($field['allowed_values'] as $choice) {
                $choices[(string) $choice] = (string) $choice;
            }
            if ($field['type'] === 'boolean') {
                $choices = ['' => '', 'true' => __('Yes'), 'false' => __('No')];
            }
            $default = $field['reference'] === 'System.State' && in_array('New', $field['allowed_values'], true) ? 'New' : '';
            $controls[] = $field + ['value' => $values[$field['reference']] ?? $default, 'choices' => $choices,
                'path_choices' => $paths[$field['reference']] ?? []];
        }
        usort($controls, static function (array $left, array $right) use ($order): int {
            $a = array_search($left['reference'], $order, true);
            $b = array_search($right['reference'], $order, true);
            return ($a === false ? count($order) : $a) <=> ($b === false ? count($order) : $b);
        });
        return $controls;
    }

    /** @return list<array<string, string>> */
    public static function rows(#[\SensitiveParameter] mixed $rows, int $maximum = 51): array
    {
        if (!is_array($rows) || !array_is_list($rows) || count($rows) < 1 || count($rows) > $maximum) {
            throw new InvalidArgumentException('Invalid draft structure.');
        }
        $validated = [];
        $size = 0;
        foreach ($rows as $row) {
            if (!is_array($row) || count($row) > 256) {
                throw new InvalidArgumentException('Invalid draft fields.');
            }
            $fields = [];
            foreach ($row as $key => $value) {
                if (!is_string($key) || !is_string($value) || strlen($value) > 32768) {
                    throw new InvalidArgumentException('Invalid draft value.');
                }
                $size += strlen($key) + strlen($value);
                if ($size > 524288) {
                    throw new InvalidArgumentException('Draft input exceeds its budget.');
                }
                $fields[$key] = $value;
            }
            $validated[] = $fields;
        }
        return $validated;
    }
}
