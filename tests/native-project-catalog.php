<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Authorized sandbox reads only. Never prints provider bodies, identity data or credentials.
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Provider\Azure\ProjectCatalog;

if (getenv('DEVOPSBRIDGE_PROJECT_CATALOG_QA') !== 'YES') exit(2);
require __DIR__ . '/native-qa-bootstrap.php';
Session::checkRight('config', UPDATE);
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CONFIGURE, READ);
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CATALOG, READ);
$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    if (!$ok) throw new RuntimeException('Project catalog QA invariant failed.');
    ++$checks;
};
set_exception_handler(static function (Throwable $error) use (&$checks): void {
    $messages = [
        'Incomplete project team catalog.' => 'team_collection',
        'Invalid project team record.' => 'team_record',
        'Project team catalog exceeds its complete import budget.' => 'team_budget',
        'Classification tree does not match the verified project.' => 'tree_project',
        'Classification tree is incomplete or exceeds its import budget.' => 'tree_budget',
        'Invalid or truncated classification node.' => 'tree_node',
        'Invalid classification child.' => 'tree_child',
        'A verified project catalog identifier is required.' => 'identifier',
        'Invalid project catalog text.' => 'text',
        'Invalid classification path segment.' => 'path_segment',
    ];
    $remote = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException;
    echo json_encode(['result' => 'FAIL', 'checks' => $checks,
        'diagnostic' => $remote ? 'http_failure' : ($messages[$error->getMessage()] ?? 'other_redacted'),
        'http' => $remote ? $error->httpStatus : 0], JSON_THROW_ON_ERROR) . "\n";
    exit(1);
});
$check(realpath((new ReflectionClass(ProjectCatalog::class))->getFileName())
    === realpath(Plugin::getPhpDir('devopsbridge') . '/src/Provider/Azure/ProjectCatalog.php'));
$source = new ConnectionRecord();
$qa = new ConnectionRecord();
$check($source->getFromDB(15) && $source->fields['name'] === 'Prueba 02-02');
$before = $source->fields;
$check($qa->getFromDB(16) && $qa->fields['name'] === 'QA Entra writes qa-20261220-entra01');
$check((int) $qa->fields['entities_id'] === 0 && (int) $qa->fields['is_active'] === 1);
$check($qa->fields['auth_type'] === 'entra' && $qa->fields['organization'] === 'kacosta'
    && $qa->fields['project'] === 'Aslan-Backlog-Central');
$catalog = $qa->discoverMetadata();
$check(strtolower($catalog['project']['id']) === 'f38077f7-8b38-456c-b3f2-1c2fded79c65');
$check($catalog['project']['name'] === 'Aslan-Backlog-Central');
$check(count($catalog['routing']['teams']) >= 1 && count($catalog['routing']['teams']) <= 1000);
foreach (['areas', 'iterations'] as $kind) {
    $rows = $catalog['routing'][$kind];
    $check(count($rows) >= 1 && count($rows) <= 1024);
    foreach ($rows as $row) {
        $check(array_keys($row) === ['id', 'identifier', 'path']);
        $check($row['path'] === 'Aslan-Backlog-Central' || str_starts_with($row['path'], 'Aslan-Backlog-Central\\'));
    }
}
foreach ($catalog['routing']['teams'] as $team) $check(array_keys($team) === ['id', 'name']);
$check($qa->getFromDB(16) && $qa->cachedMetadata()['snapshot'] === $catalog['snapshot']);
$check($source->getFromDB(15) && $source->fields === $before);
echo json_encode(['result' => 'PASS', 'checks' => $checks, 'connection' => 16,
    'teams' => count($catalog['routing']['teams']), 'areas' => count($catalog['routing']['areas']),
    'iterations' => count($catalog['routing']['iterations']), 'remote_writes' => 0,
    'original_connection_preserved' => true], JSON_THROW_ON_ERROR) . "\n";
