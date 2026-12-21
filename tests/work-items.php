<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Contract\WorkItemTransportInterface;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\Correlation;
use GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException;
use GlpiPlugin\Devopsbridge\Provider\Azure\SecureTransport;
use GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemGateway;

const TEST_PROJECT_GUID = '11111111-1111-4111-8111-111111111111';
const TEST_CORRELATION = 'DBRIDGE-00000000000000000000000000000001';

final class WorkItemFixtureTransport implements WorkItemTransportInterface
{
    public array $requests = [];
    public array $project = ['id' => TEST_PROJECT_GUID, 'name' => 'Synthetic Project'];
    public array $created = ['id' => 43, 'rev' => 1];
    public array $item = ['id' => 43, 'rev' => 2, 'fields' => [
        'System.TeamProject' => 'Synthetic Project', 'System.WorkItemType' => 'Task', 'System.Title' => 'Synthetic task',
        'System.Tags' => TEST_CORRELATION,
    ], 'relations' => [['rel' => 'System.LinkTypes.Hierarchy-Reverse', 'url' => 'https://dev.azure.com/sandbox/_apis/wit/workItems/42']]];
    public array $query = ['workItems' => [['id' => 43]]];
    public bool $failCreate = false;

    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        $this->requests[] = ['method' => 'GET', 'url' => $url];
        if ($authorization !== 'Bearer synthetic' || $form !== null) {
            throw new RuntimeException('Unexpected fixture authentication');
        }
        return str_contains($url, '/_apis/projects/') ? $this->project : $this->item;
    }

    public function postJsonPatch(string $url, array $document, string $authorization, array $limits = []): array
    {
        $this->requests[] = ['method' => 'POST', 'url' => $url, 'document' => $document];
        if (str_contains($url, 'validateOnly=true')) {
            $fields = ['System.TeamProject' => 'Synthetic Project', 'System.WorkItemType' => rawurldecode(
                explode('?', explode('/workitems/$', $url)[1])[0]
            )];
            foreach ($document as $entry) {
                if (str_starts_with($entry['path'], '/fields/')) {
                    $fields[substr($entry['path'], strlen('/fields/'))] = $entry['value'];
                }
            }
            return ['fields' => $fields];
        }
        if ($this->failCreate) {
            throw new RemoteRequestException(503);
        }
        return $this->created;
    }

    public function postQuery(string $url, array $document, string $authorization, array $limits = []): array
    {
        $this->requests[] = ['method' => 'QUERY', 'url' => $url, 'document' => $document];
        return $this->query;
    }
}

$checks = 0;
function workItemCheck(bool $condition): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('Work item check failed');
    }
    ++$checks;
}
function workItemReject(callable $call): void
{
    try {
        $call();
    } catch (RuntimeException | InvalidArgumentException) {
        workItemCheck(true);
        return;
    }
    workItemCheck(false);
}
function fixtureGateway(WorkItemFixtureTransport $transport, ?Closure $guard = null): WorkItemGateway
{
    return new WorkItemGateway(new Connection('sandbox', TEST_PROJECT_GUID), 'Synthetic Project', new EnvironmentToken('entra', 'synthetic'), $transport, fieldGuard: $guard);
}
$fields = ['System.Title' => 'Synthetic task', 'System.Description' => 'Explicit synthetic QA Task description'];
$fake = new WorkItemFixtureTransport();
$gateway = fixtureGateway($fake);
$gateway->validate('Task', $fields, TEST_CORRELATION, 42);
$created = $gateway->create('Task', $fields, TEST_CORRELATION, 42);
workItemCheck($created->id === 43 && $created->revision === 1);
workItemCheck(count($fake->requests) === 3);
workItemCheck(str_contains($fake->requests[1]['url'], '/' . TEST_PROJECT_GUID . '/'));
workItemCheck(str_contains($fake->requests[1]['url'], 'validateOnly=true&bypassRules=false'));
workItemCheck(str_contains($fake->requests[2]['url'], 'validateOnly=false&bypassRules=false'));
workItemCheck($fake->requests[1]['document'] === $fake->requests[2]['document']);
workItemCheck($fake->requests[2]['document'][3]['value']['rel'] === 'System.LinkTypes.Hierarchy-Reverse');
workItemCheck($fake->requests[2]['document'][3]['value']['url'] === 'https://dev.azure.com/sandbox/_apis/wit/workItems/42');
$remote = $gateway->get(43);
workItemCheck($remote->parents === [42] && $remote->revision === 2);
workItemCheck(Correlation::present($remote->fields, TEST_CORRELATION));
workItemCheck($gateway->findCorrelation(TEST_CORRELATION) === [43]);
workItemCheck(str_contains($fake->requests[4]['url'], '$top=3'));
workItemCheck(str_contains($fake->requests[4]['document']['query'], '[System.TeamProject] = @project'));
workItemCheck(Correlation::apply(Correlation::apply($fields, TEST_CORRELATION), TEST_CORRELATION) === Correlation::apply($fields, TEST_CORRELATION));
workItemCheck(Correlation::generate() !== Correlation::generate());
workItemReject(fn () => Correlation::validate("x' OR 1=1"));
workItemReject(fn () => Correlation::apply(['System.Tags' => 'DBRIDGE-foreign'], TEST_CORRELATION));
workItemReject(fn () => Correlation::apply(['System.Tags' => 42], TEST_CORRELATION));
workItemReject(fn () => fixtureGateway(new WorkItemFixtureTransport())->create('Task', ['System.TeamProject' => 'foreign'] + $fields, TEST_CORRELATION));
workItemReject(fn () => fixtureGateway(new WorkItemFixtureTransport())->validate('../Task', $fields, TEST_CORRELATION));
workItemReject(fn () => fixtureGateway(new WorkItemFixtureTransport())->validate('Task', $fields, TEST_CORRELATION, 0));
workItemReject(fn () => fixtureGateway(new WorkItemFixtureTransport())->get(0));
workItemReject(fn () => new WorkItemGateway(new Connection('sandbox', 'mutable-name'), 'Synthetic Project', new EnvironmentToken('entra', 'synthetic')));

$fake = new WorkItemFixtureTransport();
$fake->project['id'] = '22222222-2222-4222-8222-222222222222';
workItemReject(fn () => fixtureGateway($fake)->create('Task', $fields, TEST_CORRELATION));
workItemCheck(count($fake->requests) === 1);
$fake = new WorkItemFixtureTransport();
$fake->created = ['id' => 43];
workItemCheck(fixtureGateway($fake)->create('Task', $fields, TEST_CORRELATION)->revision === 0);
$fake = new WorkItemFixtureTransport();
$fake->created = ['id' => '43'];
workItemReject(fn () => fixtureGateway($fake)->create('Task', $fields, TEST_CORRELATION));
$fake = new WorkItemFixtureTransport();
$fake->failCreate = true;
workItemReject(fn () => fixtureGateway($fake)->create('Task', $fields, TEST_CORRELATION));
workItemCheck(count($fake->requests) === 2); // No automatic mutation retry.

foreach (['https://evil.test/sandbox/_apis/wit/workItems/42', 'https://dev.azure.com/foreign/_apis/wit/workItems/42',
    'https://user@dev.azure.com/sandbox/_apis/wit/workItems/42', 'https://dev.azure.com/sandbox/_apis/wit/workItems/42?x=1',
    'https://dev.azure.com/sandbox/22222222-2222-4222-8222-222222222222/_apis/wit/workItems/42'] as $url) {
    $fake = new WorkItemFixtureTransport();
    $fake->item['relations'][0]['url'] = $url;
    workItemReject(fn () => fixtureGateway($fake)->get(43));
}
$fake = new WorkItemFixtureTransport();
$fake->item['relations'][0]['rel'] = 'System.LinkTypes.Related';
workItemCheck(fixtureGateway($fake)->get(43)->parents === []);
$fake = new WorkItemFixtureTransport();
$fake->item['fields']['System.TeamProject'] = 'Foreign Project';
workItemReject(fn () => fixtureGateway($fake)->get(43));
$fake = new WorkItemFixtureTransport();
$fake->query = ['workItems' => []];
workItemCheck(fixtureGateway($fake)->findCorrelation(TEST_CORRELATION) === []);
foreach ([0, 400, 401, 403, 404, 409, 412, 413, 415, 422, 429, 500, 503] as $status) {
    workItemCheck((new RemoteRequestException($status))->definitelyRejected() === ($status >= 400 && $status < 500));
}
$transport = new SecureTransport();
foreach (['https://dev.azure.com/sandbox/project/_apis/wit/workitems/$Task?api-version=7.1',
    'https://dev.azure.com/sandbox/project/_apis/wit/workitems/$Task?validateOnly=false&bypassRules=true&api-version=7.1',
    'https://dev.azure.com/sandbox/_apis/projects/project?validateOnly=false&api-version=7.1&x=/_apis/wit/workitems/$Task',
    'https://login.microsoftonline.com/sandbox/project/_apis/wit/workitems/$Task?validateOnly=true&api-version=7.1'] as $url) {
    workItemReject(fn () => $transport->postJsonPatch($url, [], 'Bearer synthetic'));
}
workItemReject(fn () => $transport->postJsonPatch('https://dev.azure.com/sandbox/project/_apis/wit/workitems/$Task?validateOnly=true&api-version=7.1', ['not' => 'a list'], 'Bearer synthetic'));
workItemReject(fn () => $transport->postQuery('https://dev.azure.com/sandbox/_apis/projects/project', ['query' => 'SELECT'], 'Bearer synthetic'));
$navigation = new Connection('sandbox', TEST_PROJECT_GUID);
workItemCheck($navigation->workItemWebUrl(43) === 'https://dev.azure.com/sandbox/' . TEST_PROJECT_GUID . '/_workitems/edit/43');
workItemCheck($navigation->workItemUrl(43) === 'https://dev.azure.com/sandbox/_apis/wit/workItems/43');
workItemCheck((new Connection('sandbox', 'Synthetic Project'))->workItemWebUrl(43)
    === 'https://dev.azure.com/sandbox/Synthetic%20Project/_workitems/edit/43');
foreach ([0, -1, 2147483648] as $invalidId) {
    workItemReject(fn () => $navigation->workItemWebUrl($invalidId));
}

$readerTransport = new WorkItemFixtureTransport();
$reader = new GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemReader(
    new Connection('sandbox', TEST_PROJECT_GUID), 'Synthetic Project',
    new EnvironmentToken('entra', 'synthetic'), $readerTransport
);
workItemCheck($reader->get(43)->id === 43);
workItemCheck(array_column($readerTransport->requests, 'method') === ['GET', 'GET']);
workItemCheck(!method_exists($reader, 'create') && !method_exists($reader, 'validate') && !method_exists($reader, 'findCorrelation'));
$readerTransport->item['fields']['System.TeamProject'] = 'Foreign Project';
workItemReject(fn () => $reader->get(43));

foreach (['User Story', 'Task'] as $requiredType) {
    foreach (['', '   ', '<p>&nbsp;<br></p>', null] as $description) {
        $deniedTransport = new WorkItemFixtureTransport();
        $deniedGateway = fixtureGateway($deniedTransport);
        $invalid = array_replace($fields, ['System.Description' => $description]);
        workItemReject(fn () => $deniedGateway->validate($requiredType, $invalid, TEST_CORRELATION));
        workItemReject(fn () => $deniedGateway->create($requiredType, $invalid, TEST_CORRELATION));
        workItemCheck($deniedTransport->requests === []);
    }
}
foreach (['validate', 'create'] as $method) {
    $guardTransport = new WorkItemFixtureTransport();
    $guardCalls = 0;
    $guarded = fixtureGateway($guardTransport, static function (string $type, array $actual) use (&$guardCalls, $fields): void {
        ++$guardCalls;
        workItemCheck($type === 'Task' && $actual === $fields);
        throw new InvalidArgumentException('Synthetic unreviewed HTML rejection');
    });
    workItemReject(fn () => $guarded->$method('Task', $fields, TEST_CORRELATION));
    workItemCheck($guardCalls === 1 && $guardTransport->requests === []);
}
$guardTransport = new WorkItemFixtureTransport();
$guardCalls = 0;
$guarded = fixtureGateway($guardTransport, static function (string $type, array $actual) use (&$guardCalls, $fields): void {
    ++$guardCalls;
    workItemCheck($type === 'Task' && $actual === $fields);
});
$guarded->validate('Task', $fields, TEST_CORRELATION);
$guarded->create('Task', $fields, TEST_CORRELATION);
workItemCheck($guardCalls === 2 && count($guardTransport->requests) === 3);
echo "PASS: $checks work item gateway/correlation/scope checks (synthetic responses; no live creates).\n";
