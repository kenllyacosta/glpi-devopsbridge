<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Independent GET-only read-back after cleanup; known IDs exclusively from protected QA intents.
$stage = 'bootstrap'; $checks = 0;
set_exception_handler(static function (Throwable $error) use (&$stage, &$checks): void {
    $http = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException ? $error->httpStatus : 0;
    echo "FAIL: final delivery QA stage=$stage checks=$checks HTTP=$http; provider data withheld.\n"; exit(1);
});
$context = require __DIR__ . '/native-delivery-context.php';
require __DIR__ . '/qa-delivery-http.php';
$check = static function (bool $ok) use (&$checks): void { if (!$ok) throw new RuntimeException('Independent QA invariant failed.'); ++$checks; };
$assignment = json_decode(file_get_contents('/var/tmp/devopsbridge-approved-assignment-20261221-01.json'), true, 16, JSON_THROW_ON_ERROR);
$identity = json_decode(file_get_contents('/var/tmp/devopsbridge-approved-assignee.json'), true, 8, JSON_THROW_ON_ERROR);
$pipeline = json_decode(file_get_contents('/var/tmp/devopsbridge-approved-pipeline-20261221-01.json'), true, 32, JSON_THROW_ON_ERROR);
$check(($assignment['remote_ids'] ?? null) === [2357, 2358] && $assignment['ticket'] === 15);
$gateway = new GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemGateway(
    new GlpiPlugin\Devopsbridge\Provider\Azure\Connection('kacosta', $context['project']), 'Aslan-Backlog-Central',
    $context['authentication'], $context['transport']
);
$stage = 'all_authored_fields';
foreach ($assignment['remote_ids'] as $index => $id) {
    $item = $gateway->get($id); $fields = $item->fields;
    $check($item->id === $id && $item->type === ($index === 0 ? 'User Story' : 'Task'));
    $check(strtolower($fields['System.AssignedTo']['id'] ?? '') === strtolower($identity['id']));
    $check(str_contains($fields['System.Description'] ?? '', '<strong>') && str_contains($fields['System.Description'], '<ul>'));
    $check(($fields['System.AreaPath'] ?? '') === 'Aslan-Backlog-Central');
    $check(($fields['System.IterationPath'] ?? '') === 'Aslan-Backlog-Central');
    $check(($fields['Microsoft.VSTS.Common.Priority'] ?? null) === 2);
    $check(str_contains($fields['System.Tags'] ?? '', 'DevOpsBridge-QA'));
    $check($gateway->findCorrelation($item->correlations[0]) === [$id]);
    if ($index === 0) {
        $check((float) ($fields['Microsoft.VSTS.Scheduling.StoryPoints'] ?? -1) === 1.0);
        $check(str_contains($fields['Microsoft.VSTS.Common.AcceptanceCriteria'] ?? '', '<ol>')
            && str_contains($fields['Microsoft.VSTS.Common.AcceptanceCriteria'], 'One approved operation'));
    } else {
        $check($item->parents === [2357]);
        $check(($fields['Microsoft.VSTS.Common.Activity'] ?? '') === 'Testing');
        foreach (['OriginalEstimate' => 2.0, 'RemainingWork' => 2.0, 'CompletedWork' => 0.0] as $suffix => $expected) {
            $check((float) ($fields['Microsoft.VSTS.Scheduling.' . $suffix] ?? -1) === $expected);
        }
    }
}
$stage = 'pipeline_and_branch';
$http = new QaDeliveryHttp($context['authentication']);
$pipelineId = $pipeline['operations']['pipeline']['result']['id'];
$runId = $pipeline['operations']['run_minimal']['result']['id'];
$runs = $http->call('GET', 'pipelines/' . $pipelineId . '/runs?api-version=7.1');
$check(is_array($runs['value'] ?? null) && count($runs['value']) === 1 && $runs['value'][0]['id'] === $runId);
$reader = new GlpiPlugin\Devopsbridge\Provider\Azure\PipelineReader(
    new GlpiPlugin\Devopsbridge\Provider\Azure\Connection('kacosta', $context['project']), $context['project'],
    $context['authentication'], $context['transport']
);
$run = $reader->getRun($pipelineId, $runId);
$check($run['state'] === 'completed' && $run['result'] === 'succeeded');
$repo = $http->call('GET', 'git/repositories/' . QaApprovedBranch::REPOSITORY . '?api-version=7.1');
$check(($repo['defaultBranch'] ?? '') === 'refs/heads/main');
foreach (['refs/heads/main' => $pipeline['facts']['main_before'],
    QaApprovedBranch::BRANCH => $pipeline['operations']['yaml']['result']['commit']] as $name => $expected) {
    $refs = $http->call('GET', 'git/repositories/' . QaApprovedBranch::REPOSITORY . '/refs?filter=' . rawurlencode(substr($name, 5)) . '&api-version=7.1');
    $matching = array_values(array_filter($refs['value'] ?? [], static fn(array $ref): bool => ($ref['name'] ?? '') === $name));
    $check(count($matching) === 1 && $matching[0]['objectId'] === $expected);
}
$stage = 'local_cleanup';
$record = $context['record'];
foreach (['is_active', 'allow_ticket_transfer', 'sync_enabled'] as $flag) $check((int) $record->fields[$flag] === 0);
$check(hash_equals($assignment['credential_sha256'], hash('sha256', $record->fields['credential'])));
$source = new GlpiPlugin\Devopsbridge\ConnectionRecord();
$check($source->getFromDB(15) && hash_equals($assignment['source15_sha256'], hash('sha256', json_encode($source->fields))));
$ticket = new Ticket();
$check($ticket->getFromDB(15) && (int) $ticket->fields['status'] === $assignment['ticket_status']);
echo json_encode(['result' => 'PASS', 'checks' => $checks, 'story' => 2357, 'task' => 2358,
    'pipeline' => $pipelineId, 'run' => $runId, 'all_18_authored_fields_verified' => true, 'one_run_only' => true,
    'main_unchanged' => true, 'qa_flags_restored' => true, 'remote_writes' => 0], JSON_THROW_ON_ERROR) . "\n";
