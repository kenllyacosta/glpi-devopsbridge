<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Contract\ObservationReaderInterface;
use GlpiPlugin\Devopsbridge\Sync\HierarchyObserver;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

final class ObserverFixture implements ObservationReaderInterface
{
    public int $calls = 0;
    public array $roots;
    public array $items;
    public function __construct()
    {
        $root = new RemoteWorkItem(1, 10, 'User Story', ['System.Title' => 'Synthetic parent'], [], [], 'New', [2]);
        $this->roots = [$root, $root];
        $this->items = [new RemoteWorkItem(2, 5, 'Task', ['System.Title' => 'Synthetic child'], [1], [], 'New')];
    }
    public function get(int $id): RemoteWorkItem
    {
        ++$this->calls;
        return array_shift($this->roots);
    }
    public function getMany(array $ids): array
    {
        ++$this->calls;
        return $this->items;
    }
}
$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) throw new RuntimeException('Observer orchestration invariant failed');
};
$denied = static function (callable $call) use ($check): void {
    try { $call(); } catch (InvalidArgumentException | RuntimeException) { $check(true); return; }
    throw new RuntimeException('Unsafe hierarchy observation accepted');
};
$fixture = new ObserverFixture();
$authorizations = 0;
$authorize = static function () use (&$authorizations): void { ++$authorizations; };
$observed = (new HierarchyObserver($fixture, $authorize))->observe(1, 'User Story', 'Task');
$check($fixture->calls === 3 && $authorizations === 4);
$check($observed->parent->id === 1 && count($observed->children) === 1);
$check($observed->progress(['Task' => ['Done']])['percent'] === 0.0);
foreach ([1, 2, 3, 4] as $revokedAt) {
    $fixture = new ObserverFixture();
    $count = 0;
    $authorize = static function () use (&$count, $revokedAt): void {
        if (++$count === $revokedAt) throw new RuntimeException('Synthetic revocation');
    };
    $denied(static fn() => (new HierarchyObserver($fixture, $authorize))->observe(1, 'User Story', 'Task'));
    $check($fixture->calls === $revokedAt - 1);
}
$allow = static function (): void {};
foreach (['membership', 'revision', 'content', 'type', 'id'] as $fault) {
    $fixture = new ObserverFixture();
    $fixture->roots[1] = new RemoteWorkItem($fault === 'id' ? 4 : 1, $fault === 'revision' ? 11 : 10,
        $fault === 'type' ? 'Bug' : 'User Story', ['System.Title' => $fault === 'content' ? 'Changed' : 'Synthetic parent'],
        [], [], 'New', $fault === 'membership' ? [2, 3] : [2]);
    $denied(static fn() => (new HierarchyObserver($fixture, $allow))->observe(1, 'User Story', 'Task'));
}
foreach (['type', 'parent', 'missing', 'duplicate', 'extra'] as $fault) {
    $fixture = new ObserverFixture();
    if ($fault === 'missing') $fixture->items = [];
    if ($fault === 'duplicate') $fixture->items[] = $fixture->items[0];
    if ($fault === 'extra') $fixture->items[] = new RemoteWorkItem(3, 1, 'Task', ['System.Title' => 'Extra'], [1], [], 'New');
    if ($fault === 'type' || $fault === 'parent') $fixture->items = [new RemoteWorkItem(2, 5,
        $fault === 'type' ? 'Bug' : 'Task', ['System.Title' => 'Synthetic child'], [$fault === 'parent' ? 4 : 1], [], 'New')];
    $denied(static fn() => (new HierarchyObserver($fixture, $allow))->observe(1, 'User Story', 'Task'));
}
$fixture = new ObserverFixture();
$denied(static fn() => (new HierarchyObserver($fixture, $allow))->observe(1, 'Bug', 'Task'));
$check($fixture->calls === 1);
$fixture = new ObserverFixture();
$fixture->roots[0] = new RemoteWorkItem(1, 10, 'User Story', ['System.Title' => 'Synthetic'], [], [], 'New', range(2, 202));
$denied(static fn() => (new HierarchyObserver($fixture, $allow))->observe(1, 'User Story', 'Task'));
$check($fixture->calls === 1);
echo "PASS: $checks bounded hierarchy observer/revocation/race checks (offline).\n";
