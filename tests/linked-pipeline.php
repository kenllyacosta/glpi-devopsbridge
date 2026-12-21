<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require __DIR__ . '/delivery-readers.php';

use GlpiPlugin\Devopsbridge\Provider\Azure\LinkedPipelineRun;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;

final class AssociatedRunFixture implements JsonTransportInterface
{
    public array $requests = [];
    public function __construct(public array $responses) {}
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        if ($authorization !== 'Bearer synthetic' || $form !== null || $limits !== ['response_limit_kib' => 128]) {
            throw new LogicException('Unexpected pipeline transport capability.');
        }
        $this->requests[] = $url;
        if (!$this->responses) throw new LogicException('Unexpected additional request.');
        return array_shift($this->responses);
    }
}
function associatedResponses(): array
{
    $root = ['id' => 2338, 'rev' => 12, 'fields' => ['System.TeamProject' => 'Synthetic Project',
        'System.WorkItemType' => 'User Story', 'System.Description' => 'synthetic-secret']];
    $refs = ['count' => 2, 'value' => [['id' => '2338', 'url' => 'http://127.0.0.1/private'], ['id' => '2339']]];
    return [['id' => DELIVERY_PROJECT, 'name' => 'Synthetic Project'], $root, $refs, deliveryRun(), $refs, $root];
}
function associatedObserve(AssociatedRunFixture $fake, callable $authorize, int $root = 2338, int $pipeline = 7, int $run = 23): array
{
    return (new LinkedPipelineRun(new Connection('sandbox', 'Untrusted alias'), DELIVERY_PROJECT, 'Synthetic Project',
        new EnvironmentToken('entra', 'synthetic'), $authorize, $fake, ['response_limit_kib' => 128]))
        ->observe($root, 'User Story', $pipeline, $run);
}
$start = $checks;
$fake = new AssociatedRunFixture(associatedResponses()); $calls = 0;
$report = associatedObserve($fake, static function () use (&$calls): void { ++$calls; });
deliveryCheck($calls === 13 && count($fake->requests) === 6);
deliveryCheck($report['work_item_id'] === 2338 && $report['revision'] === 12 && $report['run']['result'] === 'succeeded');
deliveryCheck(!str_contains(json_encode($report), 'synthetic-secret') && !isset($report['run']['api_url']));
deliveryCheck($report['run']['web_url'] === 'https://dev.azure.com/sandbox/' . DELIVERY_PROJECT . '/_build/results?buildId=23');
deliveryCheck($fake->requests[2] === 'https://dev.azure.com/sandbox/' . DELIVERY_PROJECT
    . '/_apis/build/builds/23/workitems?$top=201&api-version=7.1');
deliveryCheck($fake->requests[2] === $fake->requests[4] && $fake->requests[1] === $fake->requests[5]);
foreach ($fake->requests as $url) deliveryCheck(!str_contains($url, 'private') && !str_contains($url, 'Untrusted'));
for ($revoke = 1; $revoke <= 13; ++$revoke) {
    $fake = new AssociatedRunFixture(associatedResponses()); $calls = 0;
    deliveryReject(static function () use ($fake, &$calls, $revoke): void {
        associatedObserve($fake, static function () use (&$calls, $revoke): void {
            if (++$calls === $revoke) throw new RuntimeException('Native authorization revoked.');
        });
    });
    deliveryCheck($calls === $revoke && count($fake->requests) <= 6);
}
foreach ([['count' => 0, 'value' => []], ['count' => 1, 'value' => [['id' => '2340']]],
    ['count' => 1, 'value' => [['id' => 2338]]], ['count' => 1, 'value' => [['id' => '02338']]],
    ['count' => 1, 'value' => [['id' => '2147483648']]], ['count' => 1, 'value' => [['id' => '2338junk']]],
    ['count' => 2, 'value' => [['id' => '2338'], ['id' => '2338']]], ['count' => '1', 'value' => [['id' => '2338']]],
    ['count' => 1, 'value' => ['named' => ['id' => '2338']]], ['count' => 1, 'value' => [['url' => 'private']]],
    ['count' => 2, 'value' => [['id' => '2338']]], [],
    ['count' => 201, 'value' => array_fill(0, 201, ['id' => '2338'])]] as $refs) {
    $responses = associatedResponses(); $responses[2] = $refs;
    $fake = new AssociatedRunFixture($responses);
    deliveryReject(fn() => associatedObserve($fake, static function (): void {}));
    deliveryCheck(count($fake->requests) === 3); // Run metadata must not be requested.
}
foreach ([['id' => DELIVERY_REPOSITORY, 'name' => 'Synthetic Project'], ['id' => DELIVERY_PROJECT, 'name' => 'Other']] as $project) {
    $responses = associatedResponses(); $responses[0] = $project; $fake = new AssociatedRunFixture($responses);
    deliveryReject(fn() => associatedObserve($fake, static function (): void {}));
    deliveryCheck(count($fake->requests) === 1);
}
foreach ([['id' => 2339], ['rev' => 0], ['fields' => []], ['fields' => ['System.TeamProject' => 'Other',
    'System.WorkItemType' => 'User Story']]] as $changes) {
    $responses = associatedResponses(); $responses[1] = array_replace($responses[1], $changes);
    $fake = new AssociatedRunFixture($responses);
    deliveryReject(fn() => associatedObserve($fake, static function (): void {}));
    deliveryCheck(count($fake->requests) === 2);
}
foreach ([4, 5] as $changed) {
    $responses = associatedResponses();
    if ($changed === 4) $responses[4] = ['count' => 1, 'value' => [['id' => '2338']]];
    else $responses[5]['rev'] = 13;
    deliveryReject(fn() => associatedObserve(new AssociatedRunFixture($responses), static function (): void {}));
}
$responses = associatedResponses(); $responses[4]['value'] = array_reverse($responses[4]['value']);
deliveryCheck(associatedObserve(new AssociatedRunFixture($responses), static function (): void {})['run']['id'] === 23);
foreach ([['id' => 24], ['pipeline' => ['id' => 8]]] as $changes) {
    $responses = associatedResponses(); $responses[3] = deliveryRun($changes);
    $fake = new AssociatedRunFixture($responses);
    deliveryReject(fn() => associatedObserve($fake, static function (): void {}));
    deliveryCheck(count($fake->requests) === 4);
}
foreach ([[0, 7, 23], [2338, -1, 23], [2338, 7, 2147483648]] as [$root, $pipeline, $run]) {
    $fake = new AssociatedRunFixture([]);
    deliveryReject(fn() => associatedObserve($fake, static function (): void {}, $root, $pipeline, $run));
    deliveryCheck($fake->requests === []);
}
$newChecks = $checks - $start;
echo "PASS: $newChecks associated pipeline authorization, privacy, IDOR, schema and race checks (synthetic GETs only).\n";
