<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Mapping;

/** Local simulation only: never authorizes a transfer, renders HTML or calls a provider. */
final class FieldRuleEngine
{
    /**
     * @param array<array-key, mixed> $rules
     * @param array<string, mixed> $approvedContext Only policy-approved source values.
     * @param list<string> $allowedVariables Explicit entity-policy grant; empty denies all variables.
     * @param array<array-key, mixed> $definitions Normalized FieldDefinition objects.
     */
    public function simulate(
        array $rules,
        array $approvedContext,
        array $allowedVariables,
        array $definitions,
        string $metadataSnapshot,
        string $configurationSnapshot
    ): PreviewResult {
        $fields = [];
        $provenance = [];
        $errors = [];
        if ($metadataSnapshot === '' || $metadataSnapshot !== $configurationSnapshot) {
            return new PreviewResult([], [['field' => '', 'code' => 'metadata_review_required']], []);
        }
        if ($definitions === [] || count($definitions) > 2048 || count($rules) > 128) {
            return new PreviewResult([], [['field' => '', 'code' => 'invalid_configuration_size']], []);
        }
        $metadata = [];
        foreach ($definitions as $definition) {
            if (!$definition instanceof FieldDefinition || isset($metadata[$definition->reference])) {
                return new PreviewResult([], [['field' => '', 'code' => 'invalid_or_duplicate_metadata']], []);
            }
            $metadata[$definition->reference] = $definition;
        }
        $seen = [];
        foreach ($rules as $rule) {
            $field = is_array($rule) && is_string($rule['field'] ?? null) ? $rule['field'] : '';
            if (!is_array($rule) || !isset($metadata[$field]) || isset($seen[$field])) {
                $errors[] = ['field' => $field, 'code' => 'unknown_or_duplicate_field'];
                continue;
            }
            $seen[$field] = true;
            $definition = $metadata[$field];
            if (!$definition->writable) {
                $errors[] = ['field' => $field, 'code' => 'read_only_field'];
                continue;
            }
            $source = $rule['source'] ?? '';
            $emptyPolicy = $rule['on_empty'] ?? '';
            if (
                !in_array($source, ['fixed', 'template'], true)
                || !in_array($emptyPolicy, ['block', 'omit', 'empty', 'default'], true)
            ) {
                $errors[] = ['field' => $field, 'code' => 'invalid_rule'];
                continue;
            }
            $value = $rule['value'] ?? null;
            if ($source === 'template') {
                if (!is_string($value) || strlen($value) > 8192) {
                    $errors[] = ['field' => $field, 'code' => 'invalid_template'];
                    continue;
                }
                $missing = false;
                $templateError = null;
                $tokens = 0;
                $pattern = '/\{\{\s*([a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)*)\s*\}\}/i';
                $sensitivePattern = '/(?:^|\.)(?:password|passwd|token|access_token|refresh_token|secret|'
                    . 'client_secret|api_key|private_key|pfx|credentials?)(?:\.|$)/i';
                $singleVariable = [];
                $isSingleVariable = preg_match(
                    '/\A\s*\{\{\s*([a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)*)\s*\}\}\s*\z/i',
                    $value,
                    $singleVariable
                ) === 1;
                $literal = preg_replace($pattern, '', $value);
                if (
                    $literal === null || str_contains($literal, '{{') || str_contains($literal, '}}')
                    || str_contains($literal, '{%') || str_contains($literal, '%}')
                ) {
                    $errors[] = ['field' => $field, 'code' => 'invalid_template'];
                    continue;
                }
                $value = preg_replace_callback(
                    $pattern,
                    static function (array $match) use (
                        $approvedContext,
                        $allowedVariables,
                        $sensitivePattern,
                        &$missing,
                        &$templateError,
                        &$tokens
                    ): string {
                        ++$tokens;
                        $name = $match[1];
                        if (
                            $tokens > 64 || !in_array($name, $allowedVariables, true)
                            || preg_match($sensitivePattern, $name)
                        ) {
                            $templateError = 'variable_not_authorized';
                            return '';
                        }
                        $replacement = $approvedContext[$name] ?? null;
                        if ($replacement === null || (is_string($replacement) && trim($replacement) === '')) {
                            $missing = true;
                            return '';
                        }
                        if (
                            !is_scalar($replacement) || (is_float($replacement) && !is_finite($replacement))
                            || (is_string($replacement) && strlen($replacement) > 65536)
                        ) {
                            $templateError = 'invalid_variable_value';
                            return '';
                        }
                        return is_bool($replacement) ? ($replacement ? 'true' : 'false') : (string) $replacement;
                    },
                    $value
                );
                if ($value === null) {
                    $templateError = 'invalid_template';
                }
                if ($templateError !== null) {
                    $errors[] = ['field' => $field, 'code' => $templateError];
                    continue;
                }
                if ($missing) {
                    $value = null;
                } elseif ($isSingleVariable && $definition->kind !== 'string') {
                    $value = $approvedContext[$singleVariable[1]];
                }
            }
            if ($value === null || (is_string($value) && trim($value) === '')) {
                if ($emptyPolicy === 'omit') {
                    continue;
                }
                if ($emptyPolicy === 'block') {
                    $errors[] = ['field' => $field, 'code' => 'missing_value'];
                    continue;
                }
                $value = $emptyPolicy === 'empty' ? '' : ($rule['default'] ?? null);
                $source = $emptyPolicy;
            }
            $kindMatches = match ($definition->kind) {
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || (is_float($value) && is_finite($value)),
                'boolean' => is_bool($value),
                default => false,
            };
            if (
                !$kindMatches || !is_scalar($value)
                || (is_string($value) && (strlen($value) > 65536 || !mb_check_encoding($value, 'UTF-8')))
            ) {
                $errors[] = ['field' => $field, 'code' => 'invalid_field_value'];
                continue;
            }
            if ($definition->required && is_string($value) && trim($value) === '') {
                $errors[] = ['field' => $field, 'code' => 'required_field_empty'];
                continue;
            }
            if ($definition->allowedValues !== [] && !in_array($value, $definition->allowedValues, true)) {
                $errors[] = ['field' => $field, 'code' => 'value_not_allowed'];
                continue;
            }
            $fields[$field] = $value;
            $provenance[$field] = $source;
        }
        foreach ($metadata as $reference => $definition) {
            if ($definition->required && $definition->writable && !array_key_exists($reference, $fields)) {
                $errors[] = ['field' => $reference, 'code' => 'required_field_missing'];
            }
        }
        if (strlen(json_encode($fields, JSON_THROW_ON_ERROR)) > 262144) {
            return new PreviewResult([], [['field' => '', 'code' => 'preview_size_limit']], []);
        }
        return new PreviewResult($fields, $errors, $provenance);
    }
}
