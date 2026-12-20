<?php

declare(strict_types=1);

// SPDX-License-Identifier: GPL-3.0-or-later
// Development-only synthetic example; no network, live GLPI records or credential input.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/bootstrap.php';

use GlpiPlugin\Devopsbridge\Mapping\FieldDefinition;
use GlpiPlugin\Devopsbridge\Mapping\FieldRuleEngine;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemPreview;
use GlpiPlugin\Devopsbridge\Routing\ClassificationRoute;
use GlpiPlugin\Devopsbridge\Routing\RoutingResolver;
use GlpiPlugin\Devopsbridge\Routing\RoutingTarget;

try {
    $fixture = dirname(__DIR__) . '/examples/preflight.json';
    if (filesize($fixture) > 1048576) {
        throw new RuntimeException('Example size limit.');
    }
    $data = json_decode(file_get_contents($fixture), true, 32, JSON_THROW_ON_ERROR);
    if (($data['synthetic'] ?? false) !== true || !in_array($data['work_item_type'], $data['supported_types'], true)) {
        throw new RuntimeException('Unsupported example/type.');
    }
    $route = $data['route'];
    $target = new RoutingTarget(
        $route['entity_id'], $route['connection_id'], $route['project_id'], $route['team_id'],
        $route['area_path'], $route['iteration_path'], $route['customer_id'], $route['active']
    );
    $decision = (new RoutingResolver())->resolve(
        $data['entity_id'], $data['classification_path'],
        [new ClassificationRoute($route['classification_id'], $target)], $data['entity_grants'],
        customerRequired: $data['customer_required']
    );
    if ($decision->target === null) {
        echo json_encode(['mode' => 'offline_synthetic', 'status' => 'blocked', 'errors' => $decision->errors], JSON_PRETTY_PRINT) . PHP_EOL;
        exit(1);
    }
    $definitions = [];
    foreach ($data['fields'] as $field) {
        $definitions[] = new FieldDefinition(
            $field['reference'], $field['kind'], $field['required'], $field['writable'], $field['allowed_values'] ?? []
        );
    }
    $context = [
        'route.area_path' => $target->areaPath,
        'route.iteration_path' => $target->iterationPath,
    ] + $data['context'];
    $preview = (new FieldRuleEngine())->simulate(
        $data['rules'], $context, $data['allowed_variables'], $definitions,
        $data['metadata_snapshot'], $data['configuration_snapshot']
    );
    $output = $preview->toArray() + ['mode' => 'offline_synthetic', 'warnings' => $decision->warnings];
    if ($preview->errors === []) {
        $output['work_item_type'] = $data['work_item_type'];
        $output['json_patch_preview'] = (new WorkItemPreview(new Connection('example-org', $target->projectId)))->preview(
            $preview->fields,
            array_map(static fn (FieldDefinition $field): string => $field->reference, $definitions)
        );
    }
    echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    exit($preview->errors === [] ? 0 : 1);
} catch (Throwable) {
    fwrite(STDERR, "Synthetic preview could not be generated. Check the reviewed example configuration.\n");
    exit(1);
}
