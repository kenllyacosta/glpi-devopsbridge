<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

use GlpiPlugin\Devopsbridge\Provider\Azure\Correlation;
use InvalidArgumentException;

/** Explicitly authored values only. No ticket body, requester data or attachments are copied. */
final class WorkItemDraft
{
    /** @param array<string, mixed> $catalog
     * @param array<array-key, mixed> $rows Untrusted form rows, validated below.
     * @return list<array{type:string, fields:array<string, scalar>, correlation:string}>
     */
    public static function approve(array $catalog, #[\SensitiveParameter] array $rows): array
    {
        return self::approveRows($catalog, $rows, false);
    }

    /** Child-only approval never fabricates a new parent or its requirements.
     * @param array<string, mixed> $catalog
     * @param array<array-key, mixed> $rows
     * @return list<array{type:string, fields:array<string, scalar>, correlation:string}>
     */
    public static function approveTasks(array $catalog, #[\SensitiveParameter] array $rows): array
    {
        return self::approveRows($catalog, $rows, true);
    }

    /** @param array<string, mixed> $catalog
     * @param array<array-key, mixed> $rows
     * @return list<array{type:string, fields:array<string, scalar>, correlation:string}>
     */
    private static function approveRows(array $catalog, #[\SensitiveParameter] array $rows, bool $tasksOnly): array
    {
        if (!array_is_list($rows) || count($rows) < 1 || count($rows) > ($tasksOnly ? 50 : 51)) {
            throw new InvalidArgumentException('Invalid draft size.');
        }
        $approved = [];
        foreach ($rows as $index => $row) {
            if (!is_array($row) || array_is_list($row)) {
                throw new InvalidArgumentException('Invalid draft field structure.');
            }
            $type = !$tasksOnly && $index === 0 ? ($catalog['parent_type'] ?? '') : ($catalog['child_type'] ?? '');
            if (!is_string($type) || $type === '' || !isset($catalog['selected_types'][$type]['fields'])) {
                throw new InvalidArgumentException('The configured work item type is unavailable.');
            }
            $definitions = array_column($catalog['selected_types'][$type]['fields'], null, 'reference');
            if (!($definitions['System.Tags']['writable'] ?? false)) {
                throw new InvalidArgumentException('The project must support writable correlation tags.');
            }
            $fields = [];
            foreach ($row as $reference => $raw) {
                $definition = $definitions[$reference] ?? null;
                if (
                    !is_string($reference) || !is_array($definition) || !($definition['writable'] ?? false)
                    || in_array($reference, WorkItemFields::SERVER_CONTROLLED, true) || !is_string($raw) || strlen($raw) > 32768
                ) {
                    throw new InvalidArgumentException('An unsupported field or value was submitted.');
                }
                if ($raw === '') {
                    continue;
                }
                $value = match ($definition['type']) {
                    'integer', 'picklistInteger' => filter_var($raw, FILTER_VALIDATE_INT),
                    'double', 'picklistDouble' => filter_var($raw, FILTER_VALIDATE_FLOAT),
                    'boolean' => match ($raw) {
                        'true', '1' => true, 'false', '0' => false, default => null
                    },
                    'string', 'picklistString', 'html', 'plainText', 'treePath', 'identity', 'dateTime', 'guid' => $raw,
                    default => null,
                };
                if (
                    $value === null || ($value === false && $definition['type'] !== 'boolean')
                    || (is_float($value) && !is_finite($value))
                ) {
                    throw new FieldValidationException($index, $reference, 'Enter a value matching the field type.');
                }
                $allowed = $definition['allowed_values'] ?? [];
                if ($allowed !== [] && !self::matchesAllowed($definition['type'], $value, $allowed)) {
                    throw new FieldValidationException($index, $reference, 'Choose one of the allowed values.');
                }
                $fields[$reference] = $value;
            }
            if (
                !is_string($fields['System.Title'] ?? null) || trim($fields['System.Title']) === ''
                || mb_strlen($fields['System.Title']) > 255
            ) {
                throw new FieldValidationException($index, 'System.Title', 'Enter a title of at most 255 characters.');
            }
            try {
                WorkItemFields::requireDescription($fields);
            } catch (InvalidArgumentException) {
                throw new FieldValidationException(
                    $index,
                    'System.Description',
                    'This field is required.',
                    WorkItemFields::DESCRIPTION_REQUIRED
                );
            }
            $states = array_column($catalog['selected_types'][$type]['states'] ?? [], 'name');
            if (($definitions['System.State']['writable'] ?? false) && $states !== []) {
                if (!isset($fields['System.State']) && in_array('New', $states, true)) {
                    $fields['System.State'] = 'New';
                }
                if (!isset($fields['System.State']) || !in_array($fields['System.State'], $states, true)) {
                    throw new FieldValidationException($index, 'System.State', 'Choose one of the allowed values.');
                }
            }
            // Server-required fields with defaults are left to native Azure process rules.
            // validateOnly is still authoritative; metadata alone cannot evaluate conditional rules.
            foreach ($definitions as $reference => $definition) {
                if (
                    ($definition['writable'] ?? false) && ($definition['required'] ?? false)
                    && !in_array($reference, WorkItemFields::SERVER_CONTROLLED, true)
                    && $reference !== 'System.Tags' && ($definition['default_value'] ?? null) === null
                    && !isset($fields[$reference])
                ) {
                    // Area/iteration/state have provider defaults that metadata may omit.
                    if (!in_array($reference, ['System.AreaPath', 'System.IterationPath', 'System.State', 'System.Reason'], true)) {
                        throw new FieldValidationException($index, $reference, 'This field is required.');
                    }
                }
            }
            $correlation = Correlation::generate();
            $approved[] = ['type' => $type, 'fields' => Correlation::apply($fields, $correlation), 'correlation' => $correlation];
        }
        if (strlen(json_encode($approved, JSON_THROW_ON_ERROR)) > 524288) {
            throw new InvalidArgumentException('The approved draft exceeds its budget.');
        }
        return $approved;
    }

    /** Azure can represent numeric allowed values as JSON numbers or strings.
     * @param scalar $value
     * @param array<array-key, mixed> $allowed
     */
    private static function matchesAllowed(string $type, string|int|float|bool $value, array $allowed): bool
    {
        foreach ($allowed as $candidate) {
            if (!is_scalar($candidate)) {
                continue;
            }
            if (in_array($type, ['integer', 'picklistInteger', 'double', 'picklistDouble'], true)) {
                if (is_bool($candidate)) {
                    continue;
                }
                $candidate = filter_var($candidate, in_array($type, ['integer', 'picklistInteger'], true)
                    ? FILTER_VALIDATE_INT : FILTER_VALIDATE_FLOAT);
                if ($candidate === false) {
                    continue;
                }
            } elseif ($type === 'boolean' && !is_bool($candidate)) {
                $candidate = match ((string) $candidate) {
                    'true', '1' => true, 'false', '0' => false, default => null,
                };
            }
            if ($candidate === $value) {
                return true;
            }
        }
        return false;
    }
}
