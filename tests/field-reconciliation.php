<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Sync\FieldAuthority;
use GlpiPlugin\Devopsbridge\Sync\FieldBaseline;
use GlpiPlugin\Devopsbridge\Sync\FieldDecision;
use GlpiPlugin\Devopsbridge\Sync\FieldPoint;
use GlpiPlugin\Devopsbridge\Sync\FieldPolicy;
use GlpiPlugin\Devopsbridge\Sync\FieldReconciler;
use GlpiPlugin\Devopsbridge\Sync\ScalarMap;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException('Field reconciliation invariant failed');
    }
};
$denied = static function (callable $action) use ($check): void {
    try {
        $action();
    } catch (InvalidArgumentException) {
        $check(true);
        return;
    }
    throw new RuntimeException('Unsafe synchronization input accepted');
};
$forward = new ScalarMap([
    ['from' => 1, 'to' => 'New'], ['from' => 2, 'to' => 'Active'], ['from' => 3, 'to' => 'Waiting'],
], [1, 2, 3], ['New', 'Active', 'Waiting']);
$reverse = new ScalarMap([
    ['from' => 'New', 'to' => 1], ['from' => 'Active', 'to' => 2], ['from' => 'Waiting', 'to' => 3],
], ['New', 'Active', 'Waiting'], [1, 2, 3]);
$policy = static fn(FieldAuthority $authority, int $version = 1, string $metadata = ''): FieldPolicy =>
    new FieldPolicy('state', $authority, $forward, $reverse, $metadata ?: str_repeat('a', 64), $version);
$planner = new FieldReconciler();
foreach ([FieldAuthority::GLPI, FieldAuthority::AZURE] as $authority) {
    $p = $policy($authority);
    $base = new FieldBaseline(new FieldPoint(1, 1), new FieldPoint('New', 10), $p->fingerprint);
    $local = new FieldPoint($authority === FieldAuthority::GLPI ? 2 : 1, $authority === FieldAuthority::GLPI ? 2 : 1);
    $remote = new FieldPoint($authority === FieldAuthority::AZURE ? 'Active' : 'New', $authority === FieldAuthority::AZURE ? 11 : 10);
    $result = $planner->plan($p, $local, $remote, $base);
    $check($result->writes());
    $check($result->action === ($authority === FieldAuthority::GLPI ? 'to_azure' : 'to_glpi'));
    $check($result->target === ($authority === FieldAuthority::GLPI ? 'Active' : 2));
    $check($planner->plan($p, new FieldPoint($local->value, 2), new FieldPoint($remote->value, 11), $base)->reason === 'concurrent_changes');
    $check($planner->plan($p, $local, $remote, null)->reason === 'initial_review');
    $check($planner->plan($p, new FieldPoint(2, 2), new FieldPoint('Waiting', 11), $base)->reason === 'concurrent_changes');
    $targetOnly = $planner->plan($p,
        new FieldPoint($authority === FieldAuthority::GLPI ? 1 : 2, 2),
        new FieldPoint($authority === FieldAuthority::GLPI ? 'Active' : 'New', 11), $base);
    $check($targetOnly->reason === 'target_changed' && !$targetOnly->writes());
    $check($planner->plan($p, new FieldPoint(2, 2), new FieldPoint('Active', 11), $base)->action === 'unchanged');
    $check($planner->plan($p, new FieldPoint(1, 1), new FieldPoint('New', 10), null)->action === 'unchanged');
    $check($planner->plan($p, new FieldPoint(1, 1), new FieldPoint('New', 9), $base)->reason === 'out_of_order');
    $check($planner->plan($p, new FieldPoint(2, 1), new FieldPoint('New', 10), $base)->reason === 'revision_conflict');
    $check($planner->plan($p, new FieldPoint(1, 1), new FieldPoint('Active', 10), $base)->reason === 'revision_conflict');
    $check($planner->plan($policy($authority, 2), $local, $remote, $base)->reason === 'policy_changed');
    $check($planner->plan($policy($authority, 1, str_repeat('b', 64)), $local, $remote, $base)->reason === 'policy_changed');
    $diverged = new FieldBaseline(new FieldPoint(2, 1), new FieldPoint('New', 10), $p->fingerprint);
    $check($planner->plan($p, new FieldPoint(2, 1), new FieldPoint('New', 10), $diverged)->reason === 'baseline_diverged');
}
$p = $policy(FieldAuthority::GLPI);
$base = new FieldBaseline(new FieldPoint(1, 2), new FieldPoint('New', 10), $p->fingerprint);
$check($planner->plan($p, new FieldPoint(1, 1), new FieldPoint('New', 10), $base)->reason === 'out_of_order');
$check($planner->plan($p, new FieldPoint(99, 3), new FieldPoint('New', 11), $base)->reason === 'unmapped');
$manual = $policy(FieldAuthority::MANUAL);
$check($planner->plan($manual, new FieldPoint(1, 1), new FieldPoint('New', 10), null)->reason === 'manual_review');
$typed = new ScalarMap([['from' => 1, 'to' => null], ['from' => '1', 'to' => 'Assigned']], [1, '1'], [null, 'Assigned']);
$check($typed->has(1) && $typed->targetFor(1) === null && $typed->targetFor('1') === 'Assigned');
$check(!$typed->has(2));
$denied(static fn() => $typed->targetFor(2));
$nullPolicy = new FieldPolicy('assignee', FieldAuthority::GLPI, $typed, new ScalarMap([], [], []), str_repeat('a', 64), 1);
$nullBase = new FieldBaseline(new FieldPoint('1', 1), new FieldPoint('Assigned', 1), $nullPolicy->fingerprint);
$nullResult = $planner->plan($nullPolicy, new FieldPoint(1, 2), new FieldPoint('Assigned', 1), $nullBase);
$check($nullResult->writes() && $nullResult->target === null);
$many = new ScalarMap([['from' => 1, 'to' => 'New'], ['from' => 2, 'to' => 'New']], [1, 2], ['New']);
$manyPolicy = new FieldPolicy('state', FieldAuthority::GLPI, $many, $reverse, str_repeat('a', 64), 1);
$check($planner->plan($manyPolicy, new FieldPoint(2, 2), new FieldPoint('New', 1), null)->action === 'unchanged');
$reordered = new ScalarMap(array_reverse($forward->data()), [3, 2, 1], ['Waiting', 'New', 'Active']);
$check($forward->data() === $reordered->data());
$check((new FieldPolicy('state', FieldAuthority::GLPI, $reordered, $reverse, str_repeat('a', 64), 1))->fingerprint === $p->fingerprint);
$check($manyPolicy->fingerprint !== $p->fingerprint);
foreach ([true, false, -1, 1.0, [], new stdClass(), '', ' ', "a\n", "a\0", "\xff", str_repeat('a', 256)] as $bad) {
    $denied(static fn() => new FieldPoint($bad, 1));
}
foreach ([0, -1, '1', 1.0, null, true] as $bad) {
    $denied(static fn() => new FieldPoint(1, $bad));
    $denied(static fn() => new FieldPolicy('state', FieldAuthority::GLPI, $forward, $reverse, str_repeat('a', 64), $bad));
}
foreach (['comments', 'description', 'closedate', '', 'State'] as $bad) {
    $denied(static fn() => new FieldPolicy($bad, FieldAuthority::GLPI, $forward, $reverse, str_repeat('a', 64), 1));
}
$denied(static fn() => new FieldPolicy('state', FieldAuthority::GLPI, $forward, $reverse, str_repeat('A', 64), 1));
$denied(static fn() => new FieldBaseline(new FieldPoint(1, 1), new FieldPoint('New', 1), 'bad'));
$denied(static fn() => new ScalarMap([['from' => 1, 'to' => 'New'], ['from' => 1, 'to' => 'Active']], [1], ['New', 'Active']));
$denied(static fn() => new ScalarMap([['from' => 2, 'to' => 'New']], [1], ['New']));
$denied(static fn() => new ScalarMap([['from' => 1, 'to' => 'Other']], [1], ['New']));
$denied(static fn() => new ScalarMap([['from' => 1, 'to' => 'New', 'extra' => 1]], [1], ['New']));
$denied(static fn() => new ScalarMap([['from' => 1]], [1], ['New']));
$denied(static fn() => new ScalarMap(['bad'], [1], ['New']));
$denied(static fn() => new ScalarMap([1 => ['from' => 1, 'to' => 'New']], [1], ['New']));
$denied(static fn() => new ScalarMap([], [1, 1], []));
$denied(static fn() => new ScalarMap([], [], [null, null]));
$denied(static fn() => new ScalarMap([], [1 => 1], []));
$denied(static fn() => new ScalarMap([], range(0, 500), []));
$denied(static fn() => new ScalarMap(array_fill(0, 501, ['from' => 1, 'to' => 'New']), [1], ['New']));
$denied(static fn() => FieldDecision::hold('raw-secret'));
$denied(static fn() => FieldDecision::write('POST', 1));
$check(!FieldDecision::hold('manual_review')->writes() && !FieldDecision::unchanged()->writes());
ob_start();
var_dump(new FieldPoint('PRIVATE-IDENTITY', 1), $typed, $nullPolicy, FieldDecision::write('to_glpi', 'PRIVATE-IDENTITY'));
$debug = ob_get_clean();
$check(!str_contains($debug, 'PRIVATE-IDENTITY') && !str_contains($debug, 'Assigned'));
echo "Field reconciliation checks: $checks PASS\n";
