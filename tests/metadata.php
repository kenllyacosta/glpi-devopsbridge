<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\MetadataClient;

final class MetadataFixtureTransport implements JsonTransportInterface
{
    public array $requests = [];
    public array $responses;

    public function __construct()
    {
        $typeFields = ['count' => 2, 'value' => [
            ['referenceName' => 'System.Title', 'alwaysRequired' => true],
            ['referenceName' => 'Custom.Category', 'alwaysRequired' => false, 'allowedValues' => ['A', 'B']],
        ]];
        $states = ['count' => 2, 'value' => [['name' => 'New', 'category' => 'Proposed'], ['name' => 'Done', 'category' => 'Completed']]];
        $this->responses = [
            ['id' => '11111111-1111-4111-8111-111111111111', 'name' => 'Synthetic Project'],
            ['count' => 3, 'value' => [['name' => 'User Story', 'isDisabled' => false], ['name' => 'Task'], ['name' => 'Old', 'isDisabled' => true]]],
            ['count' => 2, 'value' => [
                ['referenceName' => 'System.Title', 'name' => 'Title', 'type' => 'string', 'readOnly' => false],
                ['referenceName' => 'Custom.Category', 'name' => 'Category', 'type' => 'string', 'readOnly' => false],
            ]], $typeFields, $states, $typeFields, $states,
            ['count' => 0, 'value' => []],
            ['id' => 1, 'identifier' => '22222222-2222-4222-8222-222222222222', 'name' => 'Synthetic Project',
                'structureType' => 'area', 'hasChildren' => false],
            ['id' => 2, 'identifier' => '33333333-3333-4333-8333-333333333333', 'name' => 'Synthetic Project',
                'structureType' => 'iteration', 'hasChildren' => false],
        ];
    }

    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        if ($form !== null || $authorization !== 'Bearer synthetic') {
            throw new RuntimeException('Unexpected authentication or remote write');
        }
        $this->requests[] = $url;
        $next = array_shift($this->responses);
        if ($next === null) {
            throw new RuntimeException('Unexpected metadata request');
        }
        return $next;
    }
}

$checks = 0;
function metadataCheck(bool $condition): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('Metadata check failed');
    }
    ++$checks;
}
function metadataReject(callable $call): void
{
    try {
        $call();
    } catch (RuntimeException) {
        metadataCheck(true);
        return;
    }
    metadataCheck(false);
}
function metadataClient(MetadataFixtureTransport $transport): MetadataClient
{
    return new MetadataClient(new Connection('sandbox', 'Synthetic Project'), new EnvironmentToken('entra', 'synthetic'), $transport);
}
$fake = new MetadataFixtureTransport();
$catalog = metadataClient($fake)->discover();
metadataCheck($catalog['parent_supported'] && $catalog['child_supported']);
metadataCheck(count($fake->requests) === 10);
metadataCheck(str_contains($fake->requests[3], '/User%20Story/fields?$expand=All&api-version=7.1'));
metadataCheck($catalog['selected_types']['User Story']['fields'][0]['required']);
metadataCheck($catalog['selected_types']['Task']['fields'][1]['allowed_values'] === ['A', 'B']);
metadataCheck($catalog['selected_types']['User Story']['states'][1]['category'] === 'Completed');
metadataCheck(strlen($catalog['snapshot']) === 64);
metadataCheck($catalog['snapshot'] === metadataClient(new MetadataFixtureTransport())->discover()['snapshot']);
$hyphenated = new MetadataFixtureTransport();
foreach ([2, 3, 5] as $response) {
    $hyphenated->responses[$response]['value'][1]['referenceName'] = 'Custom.Service-Level';
}
$catalogWithHyphen = metadataClient($hyphenated)->discover();
$hyphenatedField = $catalogWithHyphen['selected_types']['Task']['fields'][1];
metadataCheck($hyphenatedField['reference'] === 'Custom.Service-Level' && $hyphenatedField['writable']);
$invalidReference = new MetadataFixtureTransport();
$invalidReference->responses[2]['value'][1]['referenceName'] = 'Custom.Service/Level';
metadataReject(fn () => metadataClient($invalidReference)->discover());
$changed = new MetadataFixtureTransport();
$changed->responses[8]['name'] = 'Foreign Project';
metadataReject(fn () => metadataClient($changed)->discover());
$changed = new MetadataFixtureTransport();
$changed->responses[7] = ['count' => 1, 'value' => [['id' => '44444444-4444-4444-8444-444444444444', 'name' => 'Team']]];
metadataCheck($catalog['snapshot'] !== metadataClient($changed)->discover()['snapshot']);

$fake = new MetadataFixtureTransport();
$fake->responses[1]['value'][0]['name'] = 'Product Backlog Item';
array_splice($fake->responses, 3, 2);
$catalog = metadataClient($fake)->discover();
metadataCheck(!$catalog['parent_supported'] && $catalog['child_supported']);
metadataCheck($catalog['parent_type'] === 'User Story' && !isset($catalog['selected_types']['Product Backlog Item']));
metadataCheck(count($fake->requests) === 8);

$fake = new MetadataFixtureTransport();
$fake->responses[1]['value'][0]['isDisabled'] = true;
array_splice($fake->responses, 3, 2);
metadataCheck(!metadataClient($fake)->discover()['parent_supported']);

foreach ([['count' => 999], ['value' => 'invalid'], ['value' => [['name' => 'User Story'], ['name' => 'User Story']], 'count' => 2],
    ['value' => [['name' => "Bad\nType"]], 'count' => 1]] as $invalid) {
    $fake = new MetadataFixtureTransport();
    $fake->responses[1] = array_replace($fake->responses[1], $invalid);
    metadataReject(fn () => metadataClient($fake)->discover());
}
foreach ([['alwaysRequired' => 'yes'], ['allowedValues' => 'invalid'],
    ['allowedValues' => [str_repeat('x', 4097)]]] as $invalid) {
    $fake = new MetadataFixtureTransport();
    $fake->responses[3]['value'][0] = array_replace($fake->responses[3]['value'][0], $invalid);
    metadataReject(fn () => metadataClient($fake)->discover());
}
$fake = new MetadataFixtureTransport();
$fake->responses[3]['value'][1]['referenceName'] = 'System.AreaLevel1';
$catalog = metadataClient($fake)->discover();
$unknown = $catalog['selected_types']['User Story']['fields'][1];
metadataCheck(!$unknown['definition_known'] && !$unknown['writable']);
metadataCheck($unknown['read_only'] === null && $unknown['type'] === 'unknown');
$fake = new MetadataFixtureTransport();
$fake->responses[3]['value'][1]['allowedValues'] = [['displayName' => 'Synthetic identity']];
$catalog = metadataClient($fake)->discover();
metadataCheck($catalog['selected_types']['User Story']['fields'][1]['structured_values']);
metadataCheck($catalog['selected_types']['User Story']['fields'][1]['allowed_values'] === []);
metadataReject(fn () => metadataClient(new MetadataFixtureTransport())->discover('../type'));
echo "PASS: $checks metadata discovery checks (synthetic provider responses).\n";
