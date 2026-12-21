<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\ArtifactRelations;
use GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue;
use GlpiPlugin\Devopsbridge\Provider\Azure\PipelineReader;
use GlpiPlugin\Devopsbridge\Provider\Azure\RepositoryReader;

const DELIVERY_PROJECT = '11111111-1111-4111-8111-111111111111';
const DELIVERY_REPOSITORY = '22222222-2222-4222-8222-222222222222';
final class DeliveryFixture implements JsonTransportInterface
{
    public array $requests = [];
    public function __construct(public array $response) {}
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        if ($authorization !== 'Bearer synthetic' || $form !== null || $limits !== ['response_limit_kib' => 128]) {
            throw new LogicException('Unexpected authentication, write or response budget.');
        }
        $this->requests[] = $url;
        return $this->response;
    }
}
$checks = 0;
function deliveryCheck(bool $ok): void
{
    global $checks;
    if (!$ok) throw new RuntimeException('Delivery reader invariant failed.');
    ++$checks;
}
function deliveryReject(callable $call): void
{
    try { $call(); } catch (RuntimeException $error) {
        deliveryCheck(!str_contains($error->getMessage(), 'synthetic-secret'));
        return;
    }
    deliveryCheck(false);
}
function deliveryRun(array $changes = []): array
{
    return array_replace(['id' => 23, 'pipeline' => ['id' => 7], 'name' => 'Synthetic run', 'state' => 'completed',
        'result' => 'succeeded', 'createdDate' => '2026-12-21T10:00:00.1234567Z', 'finishedDate' => '2026-12-21T10:01:00Z',
        'variables' => ['SECRET' => ['value' => 'synthetic-secret']], 'finalYaml' => 'synthetic-secret',
        'resources' => ['containers' => ['private']], '_links' => ['web' => ['href' => 'http://127.0.0.1/private']],
        'url' => 'https://attacker.invalid/synthetic-secret'], $changes);
}
function deliveryPr(array $changes = []): array
{
    return array_replace(['pullRequestId' => 9, 'repository' => ['id' => DELIVERY_REPOSITORY,
        'project' => ['id' => DELIVERY_PROJECT]], 'title' => 'Synthetic PR', 'status' => 'active', 'isDraft' => false,
        'createdBy' => ['uniqueName' => 'synthetic-secret'], 'description' => 'synthetic-secret',
        'commits' => [['comment' => 'synthetic-secret']], 'url' => 'http://127.0.0.1/synthetic-secret'], $changes);
}
function deliveryPipeline(DeliveryFixture $fake, string $project = DELIVERY_PROJECT): PipelineReader
{
    return new PipelineReader(new Connection('sandbox', 'Alias must not select scope'), $project,
        new EnvironmentToken('entra', 'synthetic'), $fake, ['response_limit_kib' => 128]);
}
function deliveryRepository(DeliveryFixture $fake, string $project = DELIVERY_PROJECT): RepositoryReader
{
    return new RepositoryReader(new Connection('sandbox', 'Alias must not select scope'), $project,
        new EnvironmentToken('entra', 'synthetic'), $fake, ['response_limit_kib' => 128]);
}

$fake = new DeliveryFixture(deliveryRun());
$summary = deliveryPipeline($fake)->getRun(7, 23);
deliveryCheck(count($fake->requests) === 1);
deliveryCheck($fake->requests[0] === 'https://dev.azure.com/sandbox/' . DELIVERY_PROJECT
    . '/_apis/pipelines/7/runs/23?api-version=7.1');
deliveryCheck(array_keys($summary) === ['id', 'pipeline_id', 'name', 'state', 'result', 'created_at', 'finished_at', 'api_url']);
deliveryCheck($summary['created_at'] === '2026-12-21T10:00:00.123456Z');
deliveryCheck(!str_contains(json_encode($summary), 'synthetic-secret'));
deliveryCheck(!str_contains(json_encode($summary), 'attacker'));
foreach (['succeeded', 'failed', 'canceled'] as $result) {
    deliveryCheck(deliveryPipeline(new DeliveryFixture(deliveryRun(['result' => $result])))->getRun(7, 23)['result'] === $result);
}
foreach (['unknown', 'inProgress', 'canceling'] as $state) {
    $value = deliveryPipeline(new DeliveryFixture(deliveryRun(['state' => $state, 'result' => null, 'finishedDate' => null])))
        ->getRun(7, 23);
    deliveryCheck($value['state'] === $state && $value['result'] === null && $value['finished_at'] === null);
}
foreach ([['id' => 24], ['id' => '23'], ['pipeline' => ['id' => 8]], ['pipeline' => null], ['pipeline' => 'bad'],
    ['state' => 'newState'], ['result' => 'partial'], ['state' => 'inProgress'], ['result' => null], ['result' => 'unknown'],
    ['finishedDate' => null], ['finishedDate' => '2026-12-21T09:00:00Z'], ['createdDate' => 'tomorrow'],
    ['createdDate' => '2026-02-30T10:00:00Z'], ['createdDate' => '2026-12-21T25:00:00Z'],
    ['createdDate' => '2026-12-21T10:00:00+01:00'], ['name' => ''], ['name' => "bad\nvalue"],
    ['name' => str_repeat('x', 513)], ['name' => "\xff"], ['name' => []]] as $changes) {
    deliveryReject(fn() => deliveryPipeline(new DeliveryFixture(deliveryRun($changes)))->getRun(7, 23));
}
foreach ([0, -1, 2147483648] as $id) {
    $fake = new DeliveryFixture(deliveryRun());
    deliveryReject(fn() => deliveryPipeline($fake)->getRun($id, 23));
    deliveryReject(fn() => deliveryPipeline($fake)->getRun(7, $id));
    deliveryCheck($fake->requests === []);
}
$fake = new DeliveryFixture(deliveryPr());
$summary = deliveryRepository($fake)->getPullRequest(DELIVERY_REPOSITORY, 9);
deliveryCheck($fake->requests === ['https://dev.azure.com/sandbox/' . DELIVERY_PROJECT . '/_apis/git/repositories/'
    . DELIVERY_REPOSITORY . '/pullrequests/9?api-version=7.1']);
deliveryCheck(array_keys($summary) === ['id', 'repository_id', 'project_id', 'title', 'status', 'is_draft', 'api_url']);
deliveryCheck(!str_contains(json_encode($summary), 'synthetic-secret'));
foreach (['notSet', 'active', 'abandoned', 'completed'] as $status) {
    foreach ([true, false] as $draft) {
        $value = deliveryRepository(new DeliveryFixture(deliveryPr(['status' => $status, 'isDraft' => $draft])))
            ->getPullRequest(DELIVERY_REPOSITORY, 9);
        deliveryCheck($value['status'] === $status && $value['is_draft'] === $draft);
    }
}
foreach ([['pullRequestId' => 8], ['pullRequestId' => '9'], ['repository' => null], ['repository' => 'bad'],
    ['repository' => ['id' => DELIVERY_PROJECT, 'project' => ['id' => DELIVERY_PROJECT]]],
    ['repository' => ['id' => DELIVERY_REPOSITORY, 'project' => ['id' => DELIVERY_REPOSITORY]]],
    ['status' => 'approved'], ['status' => []], ['isDraft' => 1], ['isDraft' => null], ['title' => "bad\rtitle"],
    ['title' => str_repeat('x', 513)], ['title' => []]] as $changes) {
    deliveryReject(fn() => deliveryRepository(new DeliveryFixture(deliveryPr($changes)))->getPullRequest(DELIVERY_REPOSITORY, 9));
}
foreach (['', '../private', 'https://attacker.invalid', DELIVERY_PROJECT . '?extra=1', str_repeat('a', 36)] as $bad) {
    $fake = new DeliveryFixture(deliveryPr());
    deliveryReject(fn() => deliveryPipeline($fake, $bad));
    deliveryReject(fn() => deliveryRepository($fake, $bad));
    deliveryReject(fn() => deliveryRepository($fake)->getPullRequest($bad, 9));
    deliveryCheck($fake->requests === []);
}
foreach ([0, -1, 2147483648] as $id) {
    $fake = new DeliveryFixture(deliveryPr());
    deliveryReject(fn() => deliveryRepository($fake)->getPullRequest(DELIVERY_REPOSITORY, $id));
    deliveryCheck($fake->requests === []);
}
deliveryCheck(DeliveryValue::guid(strtoupper(DELIVERY_PROJECT)) === DELIVERY_PROJECT);
$parser = new ArtifactRelations(DELIVERY_PROJECT);
$prefix = 'vstfs:///Git/PullRequestId/';
$artifact = $prefix . DELIVERY_PROJECT . '%2f' . DELIVERY_REPOSITORY . '%2F9';
$link = ['rel' => 'ArtifactLink', 'url' => $artifact];
deliveryCheck($parser->pullRequests([$link]) === [['repository_id' => DELIVERY_REPOSITORY, 'pull_request_id' => 9]]);
deliveryCheck($parser->pullRequests([$link, ['rel' => 'ArtifactLink', 'url' => str_ireplace('%2f', '/', $artifact)]])
    === [['repository_id' => DELIVERY_REPOSITORY, 'pull_request_id' => 9]]);
deliveryCheck($parser->pullRequests([['rel' => 'Hyperlink', 'url' => 'http://127.0.0.1/private'],
    ['rel' => 'ArtifactLink', 'url' => 'vstfs:///Build/Build/3']]) === []);
foreach ([$prefix . DELIVERY_REPOSITORY . '/' . DELIVERY_REPOSITORY . '/9',
    $artifact . '?secret=synthetic-secret', str_replace('%2f', '%252f', $artifact),
    $prefix . DELIVERY_PROJECT . '/' . DELIVERY_REPOSITORY . '/0',
    $prefix . DELIVERY_PROJECT . '/' . DELIVERY_REPOSITORY . '/09',
    $prefix . DELIVERY_PROJECT . '/' . DELIVERY_REPOSITORY . '/2147483648',
    $prefix . DELIVERY_PROJECT . '/' . DELIVERY_REPOSITORY . '/9/extra',
    $prefix . '../' . DELIVERY_REPOSITORY . '/9'] as $bad) {
    deliveryReject(fn() => $parser->pullRequests([['rel' => 'ArtifactLink', 'url' => $bad]]));
}
foreach ([[null], [['rel' => 1]], [['rel' => 'ArtifactLink']], [['rel' => 'ArtifactLink', 'url' => []]],
    [['rel' => 'ArtifactLink', 'url' => str_repeat('a', 2049)]], ['not-list' => $link], array_fill(0, 1025, $link)] as $bad) {
    deliveryReject(fn() => $parser->pullRequests($bad));
}
$many = [];
for ($id = 1; $id <= 64; ++$id) {
    $many[] = ['rel' => 'ArtifactLink', 'url' => $prefix . DELIVERY_PROJECT . '/' . DELIVERY_REPOSITORY . '/' . $id];
}
deliveryCheck(count($parser->pullRequests($many)) === 64);
$many[] = ['rel' => 'ArtifactLink', 'url' => $prefix . DELIVERY_PROJECT . '/' . DELIVERY_REPOSITORY . '/65'];
deliveryReject(fn() => $parser->pullRequests($many));
echo "PASS: $checks GET-only pipeline/PR scope, minimization, state and input checks (synthetic; no native UI or Azure calls).\n";
