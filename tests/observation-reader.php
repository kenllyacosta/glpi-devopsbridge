<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Contract\WorkItemTransportInterface;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\ObservationReader;
use GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemGateway;

const OBS_PROJECT = '11111111-1111-4111-8111-111111111111';
final class ObservationTransport implements WorkItemTransportInterface
{
    public array $calls = [];
    public array $project = ['id' => OBS_PROJECT, 'name' => 'Synthetic'];
    public array $root;
    public array $batch;
    public function __construct()
    {
        $this->root = self::item(1, 'User Story');
        $this->root['relations'] = [
            ['rel' => 'System.LinkTypes.Hierarchy-Forward', 'url' => 'https://dev.azure.com/sandbox/_apis/wit/workItems/3'],
            ['rel' => 'System.LinkTypes.Hierarchy-Forward', 'url' => 'https://dev.azure.com/sandbox/_apis/wit/workItems/2'],
            ['rel' => 'AttachedFile', 'url' => 'https://attacker.invalid/private-file'],
        ];
        $this->batch = ['count' => 2, 'value' => [self::item(3), self::item(2)]];
    }
    public static function item(int $id, string $type = 'Task'): array
    {
        return ['id' => $id, 'rev' => 5, 'fields' => ['System.TeamProject' => 'Synthetic', 'System.Title' => 'Synthetic ' . $id,
            'System.WorkItemType' => $type, 'System.State' => 'New', 'System.Description' => 'PRIVATE-DESCRIPTION',
            'System.AssignedTo' => ['displayName' => 'PRIVATE-PERSON'], 'Custom.Secret' => 'PRIVATE-SECRET',
            'System.Tags' => 'PRIVATE-TAG', 'Microsoft.VSTS.Scheduling.RemainingWork' => 2],
            'relations' => [['rel' => 'System.LinkTypes.Hierarchy-Reverse', 'url' => 'https://dev.azure.com/sandbox/_apis/wit/workItems/1']]];
    }
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        if ($authorization !== 'Bearer fixture' || $form !== null) throw new RuntimeException('Wrong fixture authentication');
        $this->calls[] = $url;
        if (str_contains($url, '/_apis/projects/')) return $this->project;
        return str_contains($url, '?ids=') ? $this->batch : $this->root;
    }
    public function postJsonPatch(string $url, array $document, string $authorization, array $limits = []): array
    {
        throw new LogicException('Observation must never submit a patch');
    }
    public function postQuery(string $url, array $document, string $authorization, array $limits = []): array
    {
        throw new LogicException('Observation must never submit a query');
    }
}
$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) throw new RuntimeException('Observation reader invariant failed');
};
$denied = static function (callable $call) use ($check): void {
    try { $call(); } catch (InvalidArgumentException | RuntimeException) { $check(true); return; }
    throw new RuntimeException('Unsafe observation reader result accepted');
};
$reader = static fn(ObservationTransport $transport): ObservationReader => new ObservationReader(
    new Connection('sandbox', OBS_PROJECT), 'Synthetic', new EnvironmentToken('entra', 'fixture'), $transport);
$transport = new ObservationTransport();
$client = $reader($transport);
$root = $client->get(1);
$check($root->children === [2, 3]);
$check(!str_contains(json_encode($root->fields), 'PRIVATE-') && $root->correlations === []);
$items = $client->getMany([2, 3]);
$check(array_map(static fn($item) => $item->id, $items) === [2, 3]);
$check($items[0]->parents === [1] && $items[1]->parents === [1]);
$check(count($transport->calls) === 3 && str_contains($transport->calls[2], 'errorPolicy=Fail'));
$check(!str_contains($transport->calls[2], 'fields=') && !str_contains(implode('', $transport->calls), 'attacker.invalid'));
$check(!str_contains(json_encode($items[0]->fields), 'PRIVATE-'));
foreach (['create', 'validate', 'findCorrelation', 'patch', 'delete'] as $method) $check(!method_exists($client, $method));
$emptyTransport = new ObservationTransport();
$check($reader($emptyTransport)->getMany([]) === [] && $emptyTransport->calls === []);
foreach ([[0], [-1], [2147483648], [2, 2], range(1, 201)] as $ids) {
    $transport = new ObservationTransport();
    $denied(static fn() => $reader($transport)->getMany($ids));
    $check($transport->calls === []);
}
foreach (['omitted', 'extra', 'duplicate', 'foreign-project', 'foreign-id', 'bad-revision', 'missing-count', 'wrong-count'] as $fault) {
    $transport = new ObservationTransport();
    if ($fault === 'omitted') array_pop($transport->batch['value']);
    if ($fault === 'extra') $transport->batch['value'][] = ObservationTransport::item(4);
    if ($fault === 'duplicate') $transport->batch['value'][1] = $transport->batch['value'][0];
    if ($fault === 'foreign-project') $transport->batch['value'][0]['fields']['System.TeamProject'] = 'Other';
    if ($fault === 'foreign-id') $transport->batch['value'][0]['id'] = 4;
    if ($fault === 'bad-revision') $transport->batch['value'][0]['rev'] = '5';
    if ($fault === 'missing-count') unset($transport->batch['count']);
    if ($fault === 'wrong-count') $transport->batch['count'] = 1;
    $denied(static fn() => $reader($transport)->getMany([2, 3]));
}
foreach (['https://attacker.invalid/_apis/wit/workItems/2', 'https://dev.azure.com/other/_apis/wit/workItems/2',
    'https://dev.azure.com/sandbox/22222222-2222-4222-8222-222222222222/_apis/wit/workItems/2',
    'https://dev.azure.com/sandbox/_apis/wit/workItems/2?token=private',
    'https://dev.azure.com/sandbox/_apis/wit/workItems/1'] as $badUrl) {
    $transport = new ObservationTransport();
    $transport->root['relations'][0]['url'] = $badUrl;
    $denied(static fn() => $reader($transport)->get(1));
}
$transport = new ObservationTransport();
$transport->root['relations'][0]['url'] = $transport->root['relations'][1]['url'];
$denied(static fn() => $reader($transport)->get(1));
$transport = new ObservationTransport();
$transport->project['id'] = '22222222-2222-4222-8222-222222222222';
$denied(static fn() => $reader($transport)->getMany([2, 3]));
$check(count($transport->calls) === 1);
$transport = new ObservationTransport();
$transport->root['relations'][0]['url'] = 'https://attacker.invalid/ignored-child';
$legacy = new WorkItemGateway(new Connection('sandbox', OBS_PROJECT), 'Synthetic', new EnvironmentToken('entra', 'fixture'), $transport);
$check($legacy->get(1)->children === []);
echo "PASS: $checks GET-only/minimized/scoped observation reader checks (synthetic responses).\n";
