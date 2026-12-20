<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Links\RemoteRoot;
use GlpiPlugin\Devopsbridge\Links\TicketGuard;
use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

$checks = 0;
function linkCheck(bool $condition): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('Association invariant failed.');
    }
    ++$checks;
}
function linkReject(callable $operation): void
{
    try {
        $operation();
    } catch (InvalidArgumentException | RuntimeException) {
        linkCheck(true);
        return;
    }
    throw new RuntimeException('Unsafe association was accepted.');
}
$guid = '11111111-1111-4111-8111-111111111111';
$root = new RemoteRoot('azure', 'sandbox', $guid, 42, 0, 'User Story');
$guard = new TicketGuard(0, 1, 2, 'sandbox', $guid, 'reserved', 1, 3);
linkCheck($guard->permitsCreation(3, null));
linkCheck(!$guard->permitsCreation(4, null));
linkCheck(!$guard->permitsCreation(3, 7));
$linked = $guard->attach($root, 7, 1, 3);
linkCheck($linked->state === 'linked' && $linked->version === 2 && $linked->rootId === 7);
linkCheck($guard->state === 'reserved' && $guard->version === 1);
linkCheck($linked->permitsCreation(3, 7));
linkCheck(!$linked->permitsCreation(3, null));
linkCheck(!$linked->permitsCreation(3, 8));
linkReject(fn () => $guard->attach($root, 7, 2, 3));
linkReject(fn () => $guard->attach($root, 7, 1, 4));
linkReject(fn () => $guard->relink($root, 7, 1));
linkReject(fn () => $guard->detach(1, false));
linkReject(fn () => $linked->detach(1, false));
linkReject(fn () => $linked->detach(2, true));
$detached = $linked->detach(2, false);
linkCheck($detached->version === 3 && $detached->rootId === 7 && $detached->operationId === 3);
linkCheck(!$detached->permitsCreation(3, 7));
linkReject(fn () => $detached->relink($root, 8, 3));
linkCheck($detached->relink($root, 7, 3)->permitsCreation(3, 7));
$external = new TicketGuard(0, 1, 2, 'sandbox', $guid, 'linked', 1, 0, 7);
linkCheck(!$external->permitsCreation(3, 7));
linkCheck($external->detach(1, false)->relink($root, 8, 2)->rootId === 8);
foreach (
    [
    new RemoteRoot('azure', 'sandbox', $guid, 42, 1, 'User Story'),
    new RemoteRoot('azure', 'other-org', $guid, 42, 0, 'User Story'),
    new RemoteRoot('azure', 'sandbox', '22222222-2222-4222-8222-222222222222', 42, 0, 'User Story'),
    new RemoteRoot('other', 'sandbox', $guid, 42, 0, 'User Story'),
    ] as $foreign
) {
    linkReject(fn () => $guard->attach($foreign, 7, 1, 3));
}
linkCheck($root->identity() === (new RemoteRoot('azure', 'sandbox', $guid, 42, 1, 'User Story'))->identity());
foreach ([0, -1, 2147483648] as $invalid) {
    linkReject(fn () => new RemoteRoot('azure', 'sandbox', $guid, $invalid, 0, 'User Story'));
}
linkReject(fn () => new TicketGuard(0, 1, 2, 'sandbox', $guid, 'reserved', 1));
linkReject(fn () => new TicketGuard(0, 1, 2, 'sandbox', $guid, 'linked', 1));
linkReject(fn () => new TicketGuard(0, 1, 2, 'sandbox', $guid, 'unknown', 1));
$review = new TicketGuard(0, 1, 2, '', $guid, 'review', 1, 3);
linkCheck(!$review->permitsCreation(3, null));
linkReject(fn () => $review->attach($root, 7, 1, 3));
linkReject(fn () => $review->detach(1, false));
$snapshot = WorkItemSnapshot::fromRemote(new RemoteWorkItem(42, 2, 'User Story', [
    'System.Title' => 'Synthetic story', 'System.Description' => 'PRIVATE SENTINEL',
    'Custom.Private' => 'PRIVATE SENTINEL',
], [], [], 'New'));
linkCheck($snapshot->data() === ['revision' => 2, 'title' => 'Synthetic story', 'state' => 'New']);
linkCheck(!str_contains(json_encode($snapshot->data(), JSON_THROW_ON_ERROR), 'PRIVATE SENTINEL'));
linkCheck(!str_contains(json_encode($snapshot->__debugInfo(), JSON_THROW_ON_ERROR), 'Synthetic story'));
linkReject(fn () => WorkItemSnapshot::fromRemote(new RemoteWorkItem(42, 2, 'User Story', [], [])));
linkReject(fn () => new WorkItemSnapshot(0, 'Title', 'New'));
linkReject(fn () => new WorkItemSnapshot(1, "Title\nInjected", 'New'));
linkReject(fn () => new WorkItemSnapshot(1, str_repeat('x', 256), 'New'));
$parentRead = new RemoteWorkItem(42, 4, 'User Story', [], []);
$reference = new GlpiPlugin\Devopsbridge\Links\ExistingParent(7, $root, $parentRead);
linkCheck($reference->revision === 4 && $reference->identity === $root && $reference->rootId === 7);
linkReject(fn () => new GlpiPlugin\Devopsbridge\Links\ExistingParent(0, $root, $parentRead));
linkReject(fn () => new GlpiPlugin\Devopsbridge\Links\ExistingParent(7, $root, new RemoteWorkItem(43, 4, 'User Story', [], [])));
linkReject(fn () => new GlpiPlugin\Devopsbridge\Links\ExistingParent(7, $root, new RemoteWorkItem(42, 4, 'Bug', [], [])));

echo "PASS: $checks association checks (offline; native CAS/concurrency requires integration evidence).\n";
