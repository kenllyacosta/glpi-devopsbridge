<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Mapping\FieldDefinition;
use GlpiPlugin\Devopsbridge\Mapping\FieldRuleEngine;
use GlpiPlugin\Devopsbridge\Mapping\PreviewResult;
use GlpiPlugin\Devopsbridge\Routing\ClassificationRoute;
use GlpiPlugin\Devopsbridge\Routing\RoutingResolver;
use GlpiPlugin\Devopsbridge\Routing\RoutingTarget;

$checks = 0;
function verifyPreview(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($label);
    }
    ++$checks;
}
function hasPreviewError(PreviewResult $result, string $code): bool
{
    return in_array($code, array_column($result->errors, 'code'), true);
}
function rule(string $field, string $source, mixed $value, string $policy = 'block', mixed $default = null): array
{
    return ['field' => $field, 'source' => $source, 'value' => $value, 'on_empty' => $policy, 'default' => $default];
}
$metadata = [
    new FieldDefinition('System.Title', 'string', true, true),
    new FieldDefinition('Microsoft.VSTS.Common.Priority', 'integer', true, true, [1, 2, 3, 4]),
    new FieldDefinition('System.Description', 'string', false, true),
    new FieldDefinition('Custom.Flag', 'boolean', false, true),
    new FieldDefinition('System.Id', 'integer', true, false),
];
$context = ['ticket.id' => 17, 'ticket.title' => 'Synthetic requirement', 'ticket.priority' => 2, 'flag' => false];
$variables = array_keys($context);
$base = [rule('System.Title', 'template', '[GLPI #{{ ticket.id }}] {{ ticket.title }}'),
    rule('Microsoft.VSTS.Common.Priority', 'template', '{{ ticket.priority }}')];
$engine = new FieldRuleEngine();
$simulate = fn (array $rules, array $source = [], array $allowed = []) => $engine->simulate(
    $rules, $source + $context, $allowed ?: $variables, $metadata, 'snapshot-1', 'snapshot-1'
);
$preview = $simulate($base);
verifyPreview($preview->errors === [], 'Valid normalized preview');
verifyPreview($preview->fields['System.Title'] === '[GLPI #17] Synthetic requirement', 'Approved variables resolved');
verifyPreview($preview->fields['Microsoft.VSTS.Common.Priority'] === 2, 'Numeric variable preserves its type');
verifyPreview($preview->toArray()['requires_remote_validation'] === true, 'Local validation never authorizes remote create');
verifyPreview(!isset($preview->fields['System.Id']), 'Computed required fields are not fabricated');
$stale = $engine->simulate($base, $context, $variables, $metadata, 'snapshot-2', 'snapshot-1');
verifyPreview(hasPreviewError($stale, 'metadata_review_required') && $stale->fields === [], 'Stale imported metadata blocks preview');
$fixed = $simulate([rule('System.Title', 'fixed', 'Reviewed fixed title'), $base[1]]);
verifyPreview($fixed->fields['System.Title'] === 'Reviewed fixed title', 'Fixed rule');
$missingContext = ['optional' => null];
foreach (['block', 'omit', 'empty', 'default'] as $policy) {
    $result = $simulate([...$base, rule('System.Description', 'template', '{{ optional }}', $policy, 'Reviewed fallback')], $missingContext, [...$variables, 'optional']);
    if ($policy === 'block') {
        verifyPreview(hasPreviewError($result, 'missing_value'), 'Missing value blocks');
    } elseif ($policy === 'omit') {
        verifyPreview(!array_key_exists('System.Description', $result->fields) && $result->errors === [], 'Optional field omitted');
    } elseif ($policy === 'empty') {
        verifyPreview($result->fields['System.Description'] === '', 'Explicit empty field');
    } else {
        verifyPreview($result->fields['System.Description'] === 'Reviewed fallback', 'Explicit configured fallback');
        verifyPreview($result->provenance['System.Description'] === 'default', 'Fallback provenance');
    }
}
$unauthorized = $simulate([...$base, rule('System.Description', 'template', '{{ requester.email }}', 'default', 'fallback')]);
verifyPreview(hasPreviewError($unauthorized, 'variable_not_authorized'), 'Fallback never bypasses variable privacy');
$secret = $simulate([...$base, rule('System.Description', 'template', '{{ ticket.password }}')], ['ticket.password' => 'synthetic-only'], [...$variables, 'ticket.password']);
verifyPreview(hasPreviewError($secret, 'variable_not_authorized') && !isset($secret->fields['System.Description']), 'Credential variable denied even when listed');
$emptyGrant = $engine->simulate($base, $context, [], $metadata, 's', 's');
verifyPreview(hasPreviewError($emptyGrant, 'variable_not_authorized'), 'No variable grants means deny');
$required = $simulate([rule('System.Title', 'fixed', '', 'omit'), $base[1]]);
verifyPreview(hasPreviewError($required, 'required_field_missing'), 'Required field cannot be omitted');
$readonly = $simulate([...$base, rule('System.Id', 'fixed', 12)]);
verifyPreview(hasPreviewError($readonly, 'read_only_field'), 'Server field cannot be assigned');
$invalidEnum = $simulate([$base[0], rule('Microsoft.VSTS.Common.Priority', 'fixed', 9)]);
verifyPreview(hasPreviewError($invalidEnum, 'value_not_allowed'), 'Project allowed values enforced');
$invalidType = $simulate([$base[0], rule('Microsoft.VSTS.Common.Priority', 'fixed', '2')]);
verifyPreview(hasPreviewError($invalidType, 'invalid_field_value'), 'No silent numeric coercion');
$flag = $simulate([...$base, rule('Custom.Flag', 'template', '{{ flag }}')]);
verifyPreview($flag->fields['Custom.Flag'] === false, 'False is a value, not missing');
$zero = $simulate([...$base, rule('System.Description', 'template', '{{ zero }}')], ['zero' => 0], [...$variables, 'zero']);
verifyPreview($zero->fields['System.Description'] === '0', 'Zero is not missing');
$literal = $simulate([...$base, rule('System.Description', 'template', '{{ literal }}')], ['literal' => '{{ do_not_evaluate }}'], [...$variables, 'literal']);
verifyPreview($literal->fields['System.Description'] === '{{ do_not_evaluate }}', 'Inserted values are never recursively evaluated');
foreach (['{{ ticket.title | raw }}', '{% include "file" %}', '{{ ticket.title'] as $template) {
    verifyPreview(hasPreviewError($simulate([...$base, rule('System.Description', 'template', $template)]), 'invalid_template'), 'Unsupported template expression rejected');
}
verifyPreview(hasPreviewError($simulate([...$base, $base[0]]), 'unknown_or_duplicate_field'), 'Duplicate rule blocked');
verifyPreview(hasPreviewError($simulate([...$base, rule('Custom.Unknown', 'fixed', 'x')]), 'unknown_or_duplicate_field'), 'Undiscovered field blocked');
verifyPreview(hasPreviewError($simulate([...$base, rule('System.Description', 'fixed', str_repeat('x', 65537))]), 'invalid_field_value'), 'Field size bound');
$emptySchema = $engine->simulate([], [], [], [], 's', 's');
verifyPreview(hasPreviewError($emptySchema, 'invalid_configuration_size'), 'No metadata does not mean validation success');
$tooMany = $engine->simulate(array_fill(0, 129, $base[0]), $context, $variables, $metadata, 's', 's');
verifyPreview(hasPreviewError($tooMany, 'invalid_configuration_size'), 'Rule count bound');

$target = new RoutingTarget(7, 1, 'project-a', 'team-one', 'Demo\\Engineering', 'Demo\\Sprint 1', 'customer-one', true);
$parent = new RoutingTarget(7, 1, 'project-a', 'team-two', 'Demo\\Platform', null, 'customer-one', true);
$triage = new RoutingTarget(7, 1, 'project-a', null, 'Demo\\Triage', null, null, true);
$foreign = new RoutingTarget(8, 1, 'project-a', 'foreign-team', 'Other\\Area', null, null, true);
$routes = [new ClassificationRoute(30, $target), new ClassificationRoute(20, $parent)];
$grants = [7 => ['1:project-a']];
$resolver = new RoutingResolver();
verifyPreview($resolver->resolve(7, [30, 20, 10], $routes, $grants)->target === $target, 'Most specific classification route');
verifyPreview($resolver->resolve(7, [31, 20, 10], $routes, $grants)->target === $parent, 'Explicit ancestor route');
verifyPreview($resolver->resolve(7, [99], $routes, $grants)->errors === ['classification_not_mapped'], 'No implicit triage');
$triaged = $resolver->resolve(7, [99], $routes, $grants, $triage);
verifyPreview($triaged->target === $triage && $triaged->warnings === ['explicit_triage_used'], 'Explicit triage is visible');
verifyPreview($resolver->resolve(7, [30], $routes, [])->errors === ['entity_or_project_not_authorized'], 'No grants means deny');
verifyPreview($resolver->resolve(8, [30], $routes, $grants)->target === null, 'Sibling entity cannot use route');
verifyPreview($resolver->resolve(7, [99], [], $grants, $foreign)->errors === ['entity_or_project_not_authorized'], 'Foreign triage denied');
verifyPreview($resolver->resolve(7, [30], [...$routes, new ClassificationRoute(30, $parent)], $grants)->errors === ['ambiguous_route'], 'Duplicate route blocks instead of guessing');
$inactive = new RoutingTarget(7, 1, 'project-a', null, 'Demo\\Area');
verifyPreview($resolver->resolve(7, [30], [new ClassificationRoute(30, $inactive)], $grants, $triage)->errors === ['connection_inactive'], 'Inactive destination never falls through silently');
verifyPreview($resolver->resolve(7, [99], [], $grants, $triage, true)->errors === ['customer_mapping_required'], 'Required customer missing blocks');
verifyPreview($resolver->resolve(7, [99], [], $grants, $triage, false)->target === $triage, 'Internal organization need not invent a customer');
foreach ([[30, 30], ['30'], [-1], [1.5]] as $path) {
    verifyPreview($resolver->resolve(7, $path, $routes, $grants)->errors === ['invalid_classification_path'], 'Invalid classification ancestry');
}
verifyPreview($resolver->resolve(7, [30], ['invalid'], $grants)->errors === ['invalid_route_configuration'], 'Invalid route config blocked');
echo "PASS: $checks local field-rule/privacy/routing checks (no Azure calls).\n";
