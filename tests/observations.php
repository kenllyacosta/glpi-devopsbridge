<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Sync\ObservedHierarchy;
use GlpiPlugin\Devopsbridge\Sync\ObservedItem;
use GlpiPlugin\Devopsbridge\Sync\ProcessStates;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException('Observation invariant failed');
    }
};
$denied = static function (callable $action) use ($check): void {
    try {
        $action();
    } catch (InvalidArgumentException | RuntimeException) {
        $check(true);
        return;
    }
    throw new RuntimeException('Unsafe observation accepted');
};
$item = static fn(int $id, int $revision, string $state = 'En cours', ?int $parent = null,
    ?float $remaining = null, ?float $completed = null): ObservedItem => new ObservedItem(
        $id, $parent === null ? 'User Story' : 'Task', new WorkItemSnapshot($revision, 'Synthetic ' . $id, $state),
        $parent, $remaining, $completed
    );
$parent = $item(1, 10);
$first = $item(2, 5, 'En cours', 1, 3, 1);
$second = $item(3, 4, 'Livré', 1, 0, 4);
$before = new ObservedHierarchy($parent, [$second, $first], [3, 2]);
$check(array_column($before->data()['children'], 'id') === [2, 3]);
$progress = $before->progress(['Task' => ['Livré']]);
$check($progress['completed'] === 1 && $progress['total'] === 2 && $progress['percent'] === 50.0);
$check($progress['work_percent'] === 62.5);
$check($before->progress(['Task' => ['Done']])['completed'] === 0);
$check((new ObservedHierarchy($parent, [], []))->progress([]) === ['total' => 0, 'completed' => 0, 'percent' => null, 'work_percent' => null]);
$missing = new ObservedHierarchy($parent, [$item(2, 5, 'Livré', 1)], [2]);
$check($missing->progress(['Task' => ['Livré']])['work_percent'] === null);
$check($missing->progress(['Task' => ['Livré']])['percent'] === 100.0);
$zero = new ObservedHierarchy($parent, [$item(2, 5, 'En cours', 1, 0, 0)], [2]);
$check($zero->progress(['Task' => ['Livré']])['work_percent'] === null);
$check(!$before->succeeds(new ObservedHierarchy($parent, [$first, $second], [2, 3])));
$after = new ObservedHierarchy($parent, [$item(2, 6, 'Livré', 1, 0, 4), $second], [2, 3]);
$check($after->succeeds($before));
$check($after->parent->snapshot->revision === $before->parent->snapshot->revision);
$check($after->progress(['Task' => ['Livré']])['percent'] === 100.0);
$check($after->progress(['Task' => ['Livré']])['work_percent'] === 100.0);
$denied(static fn() => $before->succeeds($after));
$sameRevisionChange = new ObservedHierarchy($parent, [$item(2, 5, 'Livré', 1, 0, 4), $second], [2, 3]);
$denied(static fn() => $sameRevisionChange->succeeds($before));
$denied(static fn() => (new ObservedHierarchy($parent, [$first], [2]))->succeeds($before));
$newMembership = new ObservedHierarchy($item(1, 11), [$first], [2]);
$check($newMembership->succeeds($before));
$denied(static fn() => (new ObservedHierarchy($item(1, 9), [$item(2, 20, 'Livré', 1)], [2]))->succeeds($before));
$denied(static fn() => (new ObservedHierarchy($item(1, 10, 'Livré'), [$first, $second], [2, 3]))->succeeds($before));
$denied(static fn() => (new ObservedHierarchy($item(4, 10), [$item(2, 5, 'En cours', 4)], [2]))->succeeds($before));
$denied(static fn() => new ObservedHierarchy($parent, [$first], [2, 3]));
$denied(static fn() => new ObservedHierarchy($parent, [$first, $first], [2]));
$denied(static fn() => new ObservedHierarchy($parent, [$first], [2, 2]));
$denied(static fn() => new ObservedHierarchy($parent, [$item(2, 1, 'En cours', 4)], [2]));
$denied(static fn() => new ObservedHierarchy($parent, [], [1]));
$denied(static fn() => new ObservedHierarchy($parent, [], [0]));
$denied(static fn() => $before->progress([]));
$denied(static fn() => $before->progress(['Task' => ['']]));
foreach ([-1.0, INF, NAN, 1000000001.0] as $bad) {
    $denied(static fn() => $item(2, 1, 'En cours', 1, $bad));
    $denied(static fn() => $item(2, 1, 'En cours', 1, null, $bad));
}
$denied(static fn() => $item(2, 1, 'En cours', 2));
$denied(static fn() => $item(2, 1, '', 1));
$tooMany = [];
for ($id = 2; $id <= 202; ++$id) {
    $tooMany[] = $item($id, 1, 'En cours', 1);
}
$denied(static fn() => new ObservedHierarchy($parent, $tooMany, range(2, 202)));
$remote = new RemoteWorkItem(2, 6, 'Task', ['System.Title' => 'Synthetic title',
    'System.Description' => 'PRIVATE-DESCRIPTION', 'System.AssignedTo' => ['displayName' => 'PRIVATE-PERSON'],
    'Custom.Secret' => 'PRIVATE-SECRET', 'Microsoft.VSTS.Scheduling.RemainingWork' => 2,
    'Microsoft.VSTS.Scheduling.CompletedWork' => 3], [1], [], 'Livré');
$observed = ObservedItem::fromRemote($remote, 1);
$encoded = json_encode($observed->data(), JSON_THROW_ON_ERROR);
$check(!str_contains($encoded, 'PRIVATE-') && !str_contains($encoded, 'Description') && !str_contains($encoded, 'AssignedTo'));
$check($observed->remainingWork === 2.0 && $observed->completedWork === 3.0 && $observed->parentId === 1);
$denied(static fn() => ObservedItem::fromRemote($remote, 4));
$denied(static fn() => ObservedItem::fromRemote(new RemoteWorkItem(2, 6, 'Task', [
    'System.Title' => 'Synthetic', 'Microsoft.VSTS.Scheduling.RemainingWork' => '2'], [1], [], 'En cours'), 1));
$check(!str_contains(print_r($observed, true), 'Synthetic title'));
$roundTrip = json_decode(json_encode($before->data(), JSON_THROW_ON_ERROR), true, 32, JSON_THROW_ON_ERROR);
$check(ObservedHierarchy::fromData($roundTrip)->data() === $before->data());
$check(!ObservedHierarchy::fromData($roundTrip)->succeeds($before));
foreach (['id', 'revision', 'parent_id', 'remaining_work', 'completed_work', 'type', 'title', 'state'] as $field) {
    $invalid = $observed->data();
    $invalid[$field] = is_string($invalid[$field]) ? [] : 'untrusted';
    $denied(static fn() => ObservedItem::fromData($invalid));
}
$invalid = $observed->data();
$invalid['System.Description'] = 'PRIVATE-UNEXPECTED';
$denied(static fn() => ObservedItem::fromData($invalid));
foreach ([null, [], ['parent' => $parent->data(), 'children' => 'invalid'],
    ['parent' => $parent->data(), 'children' => [], 'extra' => 'PRIVATE'],
    ['parent' => $parent->data(), 'children' => [null]]] as $invalid) {
    $denied(static fn() => ObservedHierarchy::fromData($invalid));
}
$denied(static fn() => new ObservedHierarchy($item(2, 1, 'En cours', 1), [], []));
$catalog = ['selected_types' => ['User Story' => ['states' => [['name' => 'En cours', 'category' => 'InProgress']]],
    'Task' => ['states' => [['name' => 'En cours', 'category' => 'InProgress'], ['name' => 'Livré', 'category' => 'Completed']]]]];
$process = ProcessStates::fromCatalog($catalog, 'User Story', 'Task');
$process->validate($before);
$check($before->progress($process->completedStates())['percent'] === 50.0);
$check(ProcessStates::fromData($process->data())->data() === $process->data());
$denied(static fn() => $process->validate(new ObservedHierarchy($item(1, 11, 'Unknown'), [$first], [2])));
$denied(static fn() => ProcessStates::fromCatalog($catalog, 'Missing', 'Task'));
foreach ([null, [], ['Task' => ['states' => ['New'], 'completed' => ['Done']]],
    ['Task' => ['states' => ['New', 'New'], 'completed' => []]],
    ['Task' => ['states' => [], 'completed' => []]],
    ['Task' => ['states' => ['New'], 'completed' => [], 'extra' => true]],
    ['Task' => ['states' => [false], 'completed' => []]]] as $invalid) {
    $denied(static fn() => ProcessStates::fromData($invalid));
}
$ambiguous = $catalog;
$ambiguous['selected_types']['Task']['states'][] = ['name' => 'Livré', 'category' => 'InProgress'];
$denied(static fn() => ProcessStates::fromCatalog($ambiguous, 'User Story', 'Task'));
echo "PASS: $checks minimized/revision-ordered observation checks (offline; no sync adapter or provider calls).\n";
