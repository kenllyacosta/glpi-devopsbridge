<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\ProjectCatalog;

final class ProjectCatalogFixture implements JsonTransportInterface
{
    public array $requests = [];
    public array $responses;

    public function __construct()
    {
        $this->responses = [
            ['count' => 1, 'value' => [['id' => catalogGuid(1), 'name' => 'Synthetic Team',
                'identityUrl' => 'https://attacker.invalid/private', 'description' => 'Never retained']]],
            catalogNode(2, 'area', 'Synthetic Project', [catalogNode(3, 'area', 'Module')]),
            catalogNode(4, 'iteration', 'Synthetic Project', [catalogNode(5, 'iteration', 'Sprint 1')]),
        ];
    }

    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        if ($form !== null || $authorization !== 'Bearer synthetic' || $limits !== ['response_limit_kib' => 512]) {
            throw new LogicException('Unexpected write, authentication or limits.');
        }
        $this->requests[] = $url;
        if (!$this->responses) throw new LogicException('Unexpected request.');
        return array_shift($this->responses);
    }
}

function catalogGuid(int $id): string
{
    return '11111111-1111-4111-8111-' . str_pad((string) $id, 12, '0', STR_PAD_LEFT);
}
function catalogNode(int $id, string $type, string $name, array $children = []): array
{
    return ['id' => $id, 'identifier' => catalogGuid($id), 'name' => $name, 'structureType' => $type,
        'hasChildren' => count($children) > 0, 'children' => $children, 'url' => 'http://127.0.0.1/private'];
}
function catalogRead(ProjectCatalogFixture $fake, string $project = ''): array
{
    return (new ProjectCatalog(new Connection('sandbox', 'Untrusted alias'), new EnvironmentToken('entra', 'synthetic'),
        $fake, ['response_limit_kib' => 512]))->discover($project === '' ? catalogGuid(9) : $project, 'Synthetic Project');
}
$checks = 0;
function catalogCheck(bool $ok): void
{
    global $checks;
    if (!$ok) throw new RuntimeException('Project catalog invariant failed.');
    ++$checks;
}
function catalogReject(callable $call): void
{
    try {
        $call();
    } catch (RuntimeException) {
        catalogCheck(true);
        return;
    }
    catalogCheck(false);
}

$fake = new ProjectCatalogFixture();
$catalog = catalogRead($fake);
catalogCheck(count($fake->requests) === 3);
catalogCheck($catalog['teams'] === [['id' => catalogGuid(1), 'name' => 'Synthetic Team']]);
catalogCheck($catalog['areas'][0]['path'] === 'Synthetic Project');
catalogCheck($catalog['areas'][1]['path'] === 'Synthetic Project\\Module');
catalogCheck($catalog['iterations'][1]['path'] === 'Synthetic Project\\Sprint 1');
catalogCheck(!str_contains(json_encode($catalog, JSON_THROW_ON_ERROR), 'Never retained'));
catalogCheck(!str_contains(json_encode($catalog, JSON_THROW_ON_ERROR), 'http'));
foreach ($fake->requests as $url) {
    catalogCheck(str_starts_with($url, 'https://dev.azure.com/sandbox/'));
    catalogCheck(str_contains($url, catalogGuid(9)) && !str_contains($url, 'alias'));
}
catalogCheck(str_contains($fake->requests[0], '$top=100&$skip=0&api-version=7.1'));
catalogCheck(str_contains($fake->requests[1], 'classificationnodes/areas?$depth=10'));
foreach (['../project', 'https://attacker.invalid', str_repeat('a', 36), "bad\nproject"] as $project) {
    $fake = new ProjectCatalogFixture();
    catalogReject(fn() => catalogRead($fake, $project));
    catalogCheck($fake->requests === []);
}
foreach ([['count' => 2], ['value' => 'bad'], ['value' => [[]]], ['value' => [['id' => catalogGuid(1), 'name' => "bad\nname"]]],
    ['value' => [['id' => 'not-a-guid', 'name' => 'Team']]], ['value' => [['id' => catalogGuid(1), 'name' => "\xff"]]]] as $change) {
    $fake = new ProjectCatalogFixture();
    $fake->responses[0] = array_replace($fake->responses[0], $change);
    catalogReject(fn() => catalogRead($fake));
}
foreach ([['name' => 'Foreign Project'], ['structureType' => 'iteration'], ['hasChildren' => false],
    ['hasChildren' => 'yes'], ['children' => []], ['children' => 'bad'], ['id' => '2'], ['id' => 0],
    ['identifier' => 'invalid'], ['name' => '../outside']] as $change) {
    $fake = new ProjectCatalogFixture();
    $fake->responses[1] = array_replace($fake->responses[1], $change);
    catalogReject(fn() => catalogRead($fake));
}
foreach ([['name' => '..'], ['name' => 'with/slash'], ['name' => 'with\\slash'], ['name' => "bad\nname"],
    ['hasChildren' => true], ['id' => 2], ['identifier' => catalogGuid(2)], ['structureType' => 'iteration']] as $change) {
    $fake = new ProjectCatalogFixture();
    $fake->responses[1]['children'][0] = array_replace($fake->responses[1]['children'][0], $change);
    catalogReject(fn() => catalogRead($fake));
}
$fake = new ProjectCatalogFixture();
$fake->responses[1]['children'][] = catalogNode(6, 'area', 'Module');
catalogReject(fn() => catalogRead($fake));
$fake = new ProjectCatalogFixture();
$fake->responses[0]['value'][] = $fake->responses[0]['value'][0];
$fake->responses[0]['count'] = 2;
catalogReject(fn() => catalogRead($fake));

$teams = [];
for ($id = 100; $id < 200; ++$id) $teams[] = ['id' => catalogGuid($id), 'name' => 'Team ' . $id];
$fake = new ProjectCatalogFixture();
$fake->responses[0] = ['count' => 100, 'value' => $teams];
array_splice($fake->responses, 1, 0, [['count' => 0, 'value' => []]]);
catalogCheck(count(catalogRead($fake)['teams']) === 100);
catalogCheck(str_contains($fake->requests[1], '$skip=100'));
$fake = new ProjectCatalogFixture();
$fake->responses[0] = ['count' => 100, 'value' => $teams];
array_splice($fake->responses, 1, 0, [['count' => 100, 'value' => $teams]]);
catalogReject(fn() => catalogRead($fake));

$deep = catalogNode(30, 'area', 'Leaf');
for ($id = 29; $id >= 18; --$id) $deep = catalogNode($id, 'area', 'Level' . $id, [$deep]);
$fake = new ProjectCatalogFixture();
$fake->responses[1] = catalogNode(2, 'area', 'Synthetic Project', [$deep]);
catalogReject(fn() => catalogRead($fake));
$fake = new ProjectCatalogFixture();
$fake->responses[1]['children'] = array_map(fn($id) => catalogNode($id, 'area', 'Node' . $id), range(100, 1123));
catalogReject(fn() => catalogRead($fake));
$fake = new ProjectCatalogFixture();
$fake->responses[1]['children'] = array_map(fn($id) => catalogNode($id, 'area', 'Node' . $id), range(100, 1122));
catalogCheck(count(catalogRead($fake)['areas']) === 1024);
$fake = new ProjectCatalogFixture();
$fake->responses[1]['children'][0]['name'] = str_repeat('a', 255);
catalogReject(fn() => catalogRead($fake));
$fake = new ProjectCatalogFixture();
$fake->responses[1]['children'][0]['name'] = 'Équipe QA';
catalogCheck(catalogRead($fake)['areas'][1]['path'] === 'Synthetic Project\\Équipe QA');

foreach ([1000, 1001] as $total) {
    $fake = new ProjectCatalogFixture();
    $trees = array_slice($fake->responses, 1);
    $fake->responses = [];
    $rows = [];
    for ($id = 1; $id <= $total; ++$id) $rows[] = ['id' => catalogGuid($id), 'name' => 'Team ' . $id];
    foreach (array_chunk($rows, 100) as $chunk) $fake->responses[] = ['count' => count($chunk), 'value' => $chunk];
    if ($total === 1000) $fake->responses[] = ['count' => 0, 'value' => []];
    $fake->responses = array_merge($fake->responses, $trees);
    if ($total === 1000) {
        catalogCheck(count(catalogRead($fake)['teams']) === 1000);
        catalogCheck(count($fake->requests) === 13);
    } else {
        catalogReject(fn() => catalogRead($fake));
        catalogCheck(count($fake->requests) === 11);
    }
}

echo "PASS: $checks bounded project team/path catalog checks; synthetic GET responses only.\n";
