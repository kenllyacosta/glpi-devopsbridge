<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';
use GlpiPlugin\Devopsbridge\Dashboard\Metrics;
use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Sync\ObservedHierarchy;
use GlpiPlugin\Devopsbridge\Sync\ObservedItem;
use GlpiPlugin\Devopsbridge\Sync\ProcessStates;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void { if (!$ok) throw new RuntimeException('Dashboard invariant failed.'); ++$checks; };
$reject = static function (callable $call) use ($check): void {
    try { $call(); } catch (InvalidArgumentException) { $check(true); return; }
    throw new RuntimeException('Invalid dashboard facts accepted.');
};
$metrics = new Metrics();
$data = $metrics->data();
$check($data['mean_escalation_seconds'] === null && $data['mean_resolution_seconds'] === null && $data['oldest_observation'] === null);
$metrics->ticket(1, true, false, 60, null);
$metrics->ticket(2, false, false, null, null);
$metrics->ticket(3, false, true, null, 3600);
$metrics->ticket(4, true, true, 120, 7200);
$data = $metrics->data();
$check($data['tickets'] === 4 && $data['linked'] === 2 && $data['pending_escalation'] === 1);
$check($data['mean_escalation_seconds'] == 90 && $data['mean_resolution_seconds'] == 5400);
$before = $metrics->data();
$reject(fn() => $metrics->ticket(1, false, false, null, null));
$reject(fn() => $metrics->ticket(5, true, false, -1, null));
$reject(fn() => $metrics->ticket(5, true, false, null, -1));
$check($metrics->data() === $before);
$process = ProcessStates::fromData(['Feature' => ['states' => ['In progress', 'Released'], 'completed' => ['Released']],
    'Task' => ['states' => ['Working', 'Accepted'], 'completed' => ['Accepted']]]);
$parent = new ObservedItem(10, 'Feature', new WorkItemSnapshot(2, 'Synthetic private title', 'Released'));
$children = [new ObservedItem(11, 'Task', new WorkItemSnapshot(2, 'Synthetic private child', 'Accepted'), 10),
    new ObservedItem(12, 'Task', new WorkItemSnapshot(3, 'Synthetic private child', 'Working'), 10)];
$observation = new ObservedHierarchy($parent, $children, [11, 12]);
$metrics->root(1, $observation, $process, 1000);
$metrics->root(1, $observation, $process, 1001);
$metrics->root(2, null, null, null);
$data = $metrics->data();
$check($data['stories_completed'] === 1 && $data['stories_open'] === 0);
$check($data['tasks_open'] === 1 && $data['tasks_completed'] === 1 && $data['unobserved_roots'] === 1);
$check($data['oldest_observation'] === 1000 && !str_contains(json_encode($data), 'private'));
$before = $metrics->data();
$reject(fn() => $metrics->root(3, $observation, null, 1));
$reject(fn() => $metrics->root(3, $observation, $process, null));
$reject(fn() => $metrics->root(3, $observation, $process, 0));
$invalid = ProcessStates::fromData(['Feature' => ['states' => ['Other'], 'completed' => []]]);
$reject(fn() => $metrics->root(3, $observation, $invalid, 1));
$check($metrics->data() === $before);
$metrics->operations(['ready', 'validating', 'sending', 'verifying', 'completed', 'blocked', 'uncertain', 'reconciling']);
$data = $metrics->data();
$check($data['pending_operations'] === 7 && $data['held_operations'] === 2);
$before = $metrics->data();
$reject(fn() => $metrics->operations(['ready', 'invented']));
$check($metrics->data() === $before);
echo "PASS: $checks dashboard custom-process, missing-evidence, shared-root, timing and atomic aggregation checks.\n";
