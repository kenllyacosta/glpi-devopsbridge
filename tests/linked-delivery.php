<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\LinkedPullRequests;

const LINKED_PROJECT = 'aaaaaaaa-1111-4111-8111-111111111111';
const LINKED_REPO = 'bbbbbbbb-2222-4222-8222-222222222222';
final class LinkedFixture implements JsonTransportInterface
{
    public array $requests = [];
    public function __construct(public array $responses) {}
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        if ($authorization !== 'Bearer synthetic' || $form !== null || $limits !== ['response_limit_kib' => 128]) {
            throw new LogicException('Unexpected delivery request capability.');
        }
        $this->requests[] = $url;
        if (!$this->responses) throw new LogicException('Unexpected extra request.');
        return array_shift($this->responses);
    }
}
function linkedRoot(array $changes = []): array
{
    return array_replace(['id' => 2338, 'rev' => 12, 'fields' => ['System.TeamProject' => 'Synthetic Project',
        'System.WorkItemType' => 'User Story', 'System.Description' => 'synthetic-secret'],
        'relations' => [['rel' => 'ArtifactLink', 'url' => 'vstfs:///Git/PullRequestId/' . LINKED_PROJECT . '%2f' . LINKED_REPO . '%2f9'],
            ['rel' => 'Hyperlink', 'url' => 'http://127.0.0.1/synthetic-secret']]], $changes);
}
function linkedPr(): array
{
    return ['pullRequestId' => 9, 'repository' => ['id' => LINKED_REPO, 'project' => ['id' => LINKED_PROJECT]],
        'title' => '<script>synthetic plain title</script>', 'status' => 'active', 'isDraft' => false,
        'description' => 'synthetic-secret', '_links' => ['web' => ['href' => 'http://127.0.0.1/private']]];
}
function linkedResponses(): array
{
    return [['id' => LINKED_PROJECT, 'name' => 'Synthetic Project'], linkedRoot(), linkedPr(), linkedRoot()];
}
function linkedObserve(LinkedFixture $fake, callable $authorize, int $root = 2338, string $type = 'User Story'): array
{
    return (new LinkedPullRequests(new Connection('sandbox', 'Untrusted alias'), LINKED_PROJECT, 'Synthetic Project',
        new EnvironmentToken('entra', 'synthetic'), $authorize, $fake, ['response_limit_kib' => 128]))->observe($root, $type);
}
$checks = 0;
function linkedCheck(bool $value): void
{
    global $checks;
    if (!$value) throw new RuntimeException('Linked delivery invariant failed.');
    ++$checks;
}
function linkedReject(callable $call): void
{
    try { $call(); } catch (RuntimeException) { linkedCheck(true); return; }
    linkedCheck(false);
}
$fake = new LinkedFixture(linkedResponses());
$calls = 0;
$report = linkedObserve($fake, static function () use (&$calls): void { ++$calls; });
linkedCheck($calls === 9 && count($fake->requests) === 4);
linkedCheck($report['work_item_id'] === 2338 && $report['revision'] === 12 && count($report['pull_requests']) === 1);
linkedCheck(!str_contains(json_encode($report), 'synthetic-secret'));
linkedCheck($report['pull_requests'][0]['title'] === '<script>synthetic plain title</script>');
linkedCheck($fake->requests[0] === 'https://dev.azure.com/sandbox/_apis/projects/' . LINKED_PROJECT . '?api-version=7.1');
linkedCheck($fake->requests[1] === 'https://dev.azure.com/sandbox/_apis/wit/workItems/2338?$expand=relations&api-version=7.1');
linkedCheck($fake->requests[1] === $fake->requests[3]);
linkedCheck(str_contains($fake->requests[2], '/' . LINKED_PROJECT . '/_apis/git/repositories/' . LINKED_REPO));
foreach ($fake->requests as $url) linkedCheck(!str_contains($url, 'private') && !str_contains($url, 'Untrusted'));
for ($revoke = 1; $revoke <= 9; ++$revoke) {
    $fake = new LinkedFixture(linkedResponses()); $calls = 0;
    linkedReject(static function () use ($fake, &$calls, $revoke): void {
        linkedObserve($fake, static function () use (&$calls, $revoke): void {
            if (++$calls === $revoke) throw new RuntimeException('Native authorization revoked.');
        });
    });
    linkedCheck($calls === $revoke && count($fake->requests) < 5);
}
foreach ([['id' => LINKED_REPO, 'name' => 'Synthetic Project'], ['id' => LINKED_PROJECT, 'name' => 'Renamed project'],
    ['id' => null], []] as $project) {
    $responses = linkedResponses(); $responses[0] = $project;
    $fake = new LinkedFixture($responses);
    linkedReject(fn() => linkedObserve($fake, static function (): void {}));
    linkedCheck(count($fake->requests) === 1);
}
foreach ([['id' => 2339], ['id' => '2338'], ['rev' => '12'], ['rev' => 0], ['fields' => []],
    ['fields' => ['System.TeamProject' => 'Other Project', 'System.WorkItemType' => 'User Story']],
    ['fields' => ['System.TeamProject' => 'Synthetic Project', 'System.WorkItemType' => 'Task']],
    ['relations' => null], ['relations' => ['not-list' => []]], ['relations' => [['rel' => []]]]] as $changes) {
    $responses = linkedResponses(); $responses[1] = linkedRoot($changes);
    $fake = new LinkedFixture($responses);
    linkedReject(fn() => linkedObserve($fake, static function (): void {}));
    linkedCheck(count($fake->requests) === 2);
}
foreach ([['rev' => 13], ['relations' => []]] as $changes) {
    $responses = linkedResponses(); $responses[3] = linkedRoot($changes);
    linkedReject(fn() => linkedObserve(new LinkedFixture($responses), static function (): void {}));
}
$empty = linkedRoot(['relations' => []]);
$fake = new LinkedFixture([linkedResponses()[0], $empty, $empty]);
linkedCheck(linkedObserve($fake, static function (): void {})['pull_requests'] === [] && count($fake->requests) === 3);
$many = [];
for ($i = 1; $i <= 9; ++$i) $many[] = ['rel' => 'ArtifactLink',
    'url' => 'vstfs:///Git/PullRequestId/' . LINKED_PROJECT . '/' . LINKED_REPO . '/' . $i];
$fake = new LinkedFixture([linkedResponses()[0], linkedRoot(['relations' => $many])]);
linkedReject(fn() => linkedObserve($fake, static function (): void {}));
linkedCheck(count($fake->requests) === 2);
foreach ([0, -1, 2147483648] as $root) {
    $fake = new LinkedFixture([]);
    linkedReject(fn() => linkedObserve($fake, static function (): void {}, $root));
    linkedCheck($fake->requests === []);
}
echo "PASS: $checks linked PR observation, fresh authorization, scope, race and budget checks (synthetic GETs only).\n";
