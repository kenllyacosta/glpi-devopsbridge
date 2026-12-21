<?php

// SPDX-License-Identifier: GPL-3.0-or-later
$stage = 'bootstrap';
set_exception_handler(static function (Throwable $error) use (&$stage): void {
    $status = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException ? $error->httpStatus : 0;
    echo "FAIL: approved pipeline stage=$stage HTTP=$status; private intent retained; no blind retry.\n"; exit(1);
});
$mode = $argv[1] ?? '';
if (!in_array($mode, ['create', 'poll', 'verify', 'retry-rejected-run'], true)) exit(2);
$context = require __DIR__ . '/native-delivery-context.php';
require __DIR__ . '/qa-delivery-http.php';
require __DIR__ . '/qa-intent-ledger.php';
$http = new QaDeliveryHttp($context['authentication']); $ledger = new QaIntentLedger();
$repo = QaApprovedBranch::REPOSITORY; $prefix = 'git/repositories/' . $repo;
$assert = static function (bool $ok): void { if (!$ok) throw new RuntimeException('Approved fixture invariant failed.'); };
$ref = static function (string $name) use ($http, $prefix, $assert): ?string {
    $response = $http->call('GET', $prefix . '/refs?filter=' . rawurlencode(substr($name, 5)) . '&api-version=7.1');
    $assert(is_array($response['value'] ?? null) && array_is_list($response['value']) && count($response['value']) < 100);
    $matches = array_values(array_filter($response['value'], static fn(array $row): bool => ($row['name'] ?? null) === $name));
    $assert(count($matches) <= 1);
    if (!$matches) return null;
    $id = $matches[0]['objectId'] ?? ''; $assert(is_string($id) && preg_match('/\A[0-9a-f]{40}\z/', $id) === 1);
    return $id;
};
$stage = 'main_baseline';
$main = $ref('refs/heads/main'); $assert($main !== null);
if ($ledger->fact('main_before') === null) $ledger->fact('main_before', $main);
$assert($main === $ledger->fact('main_before'));
$yaml = file_get_contents(__DIR__ . '/azure-pipelines-qa.yml');
$assert(is_string($yaml) && hash_equals(QaApprovedBranch::YAML_SHA256, hash('sha256', $yaml)));
if ($mode === 'create') {
    $stage = 'existing_trigger_preflight';
    $existing = $http->call('GET', 'build/definitions?repositoryId=' . $repo
        . '&repositoryType=TfsGit&includeAllProperties=true&$top=100&api-version=7.1');
    $assert(is_array($existing['value'] ?? null) && array_is_list($existing['value']) && count($existing['value']) < 100);
    foreach ($existing['value'] as $oldDefinition) $assert(($oldDefinition['triggers'] ?? []) === []);
    $stage = 'branch_create';
    if ($ledger->result('branch') === null) $assert($ref(QaApprovedBranch::BRANCH) === null);
    $ledger->post('branch', $prefix . '/refs?api-version=7.1', [['name' => QaApprovedBranch::BRANCH,
        'oldObjectId' => str_repeat('0', 40), 'newObjectId' => $main]], $http,
        static function (array $data) use ($assert, $main): array {
            $rows = $data['value'] ?? $data;
            $assert(is_array($rows) && count($rows) === 1 && ($rows[0]['success'] ?? null) === true
                && ($rows[0]['name'] ?? null) === QaApprovedBranch::BRANCH && ($rows[0]['newObjectId'] ?? null) === $main);
            return ['base' => $main];
        });
    $stage = 'single_yaml_push';
    $commit = $ledger->post('yaml', $prefix . '/pushes?api-version=7.1', [
        'refUpdates' => [['name' => QaApprovedBranch::BRANCH, 'oldObjectId' => $main]],
        'commits' => [['comment' => '[DevOps Bridge QA] Approved agentless YAML fixture 20261221-01', 'changes' => [[
            'changeType' => 'add', 'item' => ['path' => QaApprovedBranch::PATH],
            'newContent' => ['content' => $yaml, 'contentType' => 'rawtext'],
        ]]]],
    ], $http, static function (array $data) use ($assert, $repo): array {
        $assert(strtolower($data['repository']['id'] ?? '') === $repo && count($data['commits'] ?? []) === 1);
        $id = $data['commits'][0]['commitId'] ?? '';
        $assert(is_string($id) && preg_match('/\A[0-9a-f]{40}\z/', $id) === 1); return ['commit' => $id];
    });
    $assert($ref('refs/heads/main') === $main && $ref(QaApprovedBranch::BRANCH) === $commit['commit']);
    $stage = 'single_file_readback';
    $changes = $http->call('GET', $prefix . '/commits/' . $commit['commit'] . '/changes?top=10&api-version=7.1');
    $assert(is_array($changes['changes'] ?? null) && count($changes['changes']) < 10);
    $files = 0;
    foreach ($changes['changes'] as $change) {
        $item = $change['item'] ?? [];
        if (($item['isFolder'] ?? false) || ($item['gitObjectType'] ?? '') === 'tree') {
            $assert(in_array($item['path'] ?? '', ['/', '/devopsbridge-qa'], true));
        } else {
            ++$files; $assert(($item['path'] ?? null) === QaApprovedBranch::PATH && ($change['changeType'] ?? null) === 'add');
        }
    }
    $assert($files === 1);
    $file = $http->call('GET', $prefix . '/items?path=' . rawurlencode(QaApprovedBranch::PATH)
        . '&includeContent=true&versionDescriptor.version=' . $commit['commit'] . '&versionDescriptor.versionType=commit&api-version=7.1');
    $assert(is_string($file['content'] ?? null) && hash_equals(QaApprovedBranch::YAML_SHA256, hash('sha256', $file['content'])));
    $stage = 'pipeline_preflight';
    $definition = json_decode(file_get_contents(__DIR__ . '/azure-pipeline-qa.definition.json'), true, 32, JSON_THROW_ON_ERROR);
    $definition['variables'] = new stdClass();
    $assert($definition['repository']['id'] === $repo && $definition['repository']['defaultBranch'] === QaApprovedBranch::BRANCH
        && $definition['process']['yamlFilename'] === QaApprovedBranch::PATH);
    if ($ledger->result('pipeline') === null) {
        $found = $http->call('GET', 'build/definitions?name=' . rawurlencode($definition['name']) . '&api-version=7.1');
        $assert(($found['value'] ?? null) === []);
    }
    $stage = 'pipeline_create';
    $pipeline = $ledger->post('pipeline', 'build/definitions?api-version=7.1', $definition, $http,
        static function (array $data) use ($assert, $definition, $repo): array {
            $assert(($data['name'] ?? null) === $definition['name'] && strtolower($data['repository']['id'] ?? '') === $repo);
            return ['id' => GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::id($data['id'] ?? null),
                'revision' => GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::id($data['revision'] ?? null)];
        });
    $stage = 'definition_readback';
    $saved = $http->call('GET', 'build/definitions/' . $pipeline['id'] . '?api-version=7.1');
    $assert(($saved['revision'] ?? null) === $pipeline['revision'] && ($saved['repository']['defaultBranch'] ?? null) === QaApprovedBranch::BRANCH
        && ($saved['process']['yamlFilename'] ?? null) === QaApprovedBranch::PATH && ($saved['variableGroups'] ?? []) === []
        && ($saved['triggers'] ?? []) === []);
    $stage = 'run_create';
    if ($ledger->result('run') === null) {
        $priorRuns = $http->call('GET', 'pipelines/' . $pipeline['id'] . '/runs?api-version=7.1');
        $assert(($priorRuns['value'] ?? null) === []);
    }
    $ledger->post('run', 'pipelines/' . $pipeline['id'] . '/runs?pipelineVersion=' . $pipeline['revision'] . '&api-version=7.1', [
        'resources' => ['repositories' => ['self' => ['refName' => QaApprovedBranch::BRANCH, 'version' => $commit['commit']]]],
        'variables' => ['DEVOPSBRIDGE_QA_CORRELATION' => ['value' => 'DevOpsBridge-QA-20261221-01', 'isSecret' => false]],
    ], $http, static function (array $data) use ($assert, $pipeline): array {
        $assert(($data['pipeline']['id'] ?? null) === $pipeline['id']);
        return ['id' => GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::id($data['id'] ?? null)];
    });
}
$pipeline = $ledger->result('pipeline');
if ($mode === 'retry-rejected-run') {
    $stage = 'rejected_run_reconciliation';
    $assert($pipeline !== null && $ledger->status('run') === ['state' => 'rejected', 'http' => 400]);
    $runs = $http->call('GET', 'pipelines/' . $pipeline['id'] . '/runs?api-version=7.1');
    $assert(($runs['value'] ?? null) === []);
    $commit = $ledger->result('yaml'); $assert($commit !== null);
    $minimal = ['resources' => ['repositories' => ['self' => ['refName' => QaApprovedBranch::BRANCH, 'version' => $commit['commit']]]]];
    $path = 'pipelines/' . $pipeline['id'] . '/runs?pipelineVersion=' . $pipeline['revision'] . '&api-version=7.1';
    $stage = 'minimal_preview';
    $preview = $http->call('POST', $path, $minimal + ['previewRun' => true]);
    $assert(is_string($preview['finalYaml'] ?? null) && $preview['finalYaml'] !== '');
    $ledger->fact('minimal_preview_sha256', hash('sha256', $preview['finalYaml']));
    $stage = 'minimal_run_create';
    $ledger->post('run_minimal', $path, $minimal, $http, static function (array $data) use ($assert, $pipeline): array {
        $assert(($data['pipeline']['id'] ?? null) === $pipeline['id']);
        return ['id' => GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::id($data['id'] ?? null)];
    });
}
$stage = 'installed_pipeline_reader';
$run = $ledger->result('run_minimal') ?? $ledger->result('run');
$assert($pipeline !== null && $run !== null);
$class = new ReflectionClass(GlpiPlugin\Devopsbridge\Provider\Azure\PipelineReader::class);
$assert(realpath($class->getFileName()) === '/var/www/devopsbridge-lab/glpi/plugins/devopsbridge/src/Provider/Azure/PipelineReader.php');
$reader = new GlpiPlugin\Devopsbridge\Provider\Azure\PipelineReader(
    new GlpiPlugin\Devopsbridge\Provider\Azure\Connection('kacosta', $context['project']), $context['project'],
    $context['authentication'], $context['transport']
);
$summary = $reader->getRun($pipeline['id'], $run['id']);
$assert($ref('refs/heads/main') === $ledger->fact('main_before'));
echo json_encode(['result' => 'PASS', 'pipeline_id' => $pipeline['id'], 'run_id' => $run['id'], 'state' => $summary['state'],
    'run_result' => $summary['result'], 'main_unchanged' => true, 'logs_or_artifacts_downloaded' => false], JSON_THROW_ON_ERROR) . "\n";
