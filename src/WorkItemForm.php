<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use GlpiPlugin\Devopsbridge\Work\WorkItemFields;
use InvalidArgumentException;

/** Shared native-form projection; provider metadata remains the field authority. */
final class WorkItemForm
{
    /** @param array<string, mixed> $catalog
     * @param array<string, string> $values
     * @return list<array<string, mixed>>
     */
    public static function controls(array $catalog, string $type, array $values = []): array
    {
        $order = ['System.Title', 'System.Description', 'Microsoft.VSTS.Common.AcceptanceCriteria',
            'Microsoft.VSTS.Common.Priority', 'Microsoft.VSTS.Scheduling.StoryPoints', 'System.AssignedTo',
            'System.AreaPath', 'System.IterationPath', 'System.Tags', 'Microsoft.VSTS.Common.Activity',
            'Microsoft.VSTS.Scheduling.OriginalEstimate', 'Microsoft.VSTS.Scheduling.RemainingWork',
            'Microsoft.VSTS.Scheduling.CompletedWork'];
        $controls = [];
        foreach ($catalog['selected_types'][$type]['fields'] ?? [] as $field) {
            if (
                !($field['writable'] ?? false) || in_array($field['reference'], WorkItemFields::SERVER_CONTROLLED, true)
                || (!in_array($field['reference'], $order, true) && !($field['required'] ?? false)
                    && !str_starts_with($field['reference'], 'Custom.') && !array_key_exists($field['reference'], $values))
            ) {
                continue;
            }
            $choices = ['' => ''];
            foreach ($field['allowed_values'] as $choice) {
                $choices[(string) $choice] = (string) $choice;
            }
            if ($field['type'] === 'boolean') {
                $choices = ['' => '', 'true' => __('Yes'), 'false' => __('No')];
            }
            $controls[] = $field + ['value' => $values[$field['reference']] ?? '', 'choices' => $choices];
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
