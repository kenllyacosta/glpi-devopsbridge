<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Work\OperationProgress;
use RuntimeException;

/** Scoped read projection and session-bound consent to process an immutable approved batch. */
final class NativeTicketFlow
{
    public static function enroll(TicketWorkPolicy $policy, int $operationId, bool $autostart = false): void
    {
        $status = self::status($policy, $operationId);
        if ($status['progress']['uncertain'] || $status['progress']['blocked']) {
            throw new RuntimeException('Resolve pending errors before continuing.');
        }
        $_SESSION['devopsbridge_runs'] = array_slice($_SESSION['devopsbridge_runs'] ?? [], -4, null, true);
        $_SESSION['devopsbridge_runs'][$operationId] = ['scope' => $policy->scope()->criteria(),
            'expires' => time() + 1800, 'autostart' => $autostart];
    }

    public static function takeAutostart(TicketWorkPolicy $policy, int $operationId): bool
    {
        if (!self::isRunning($policy, $operationId) || !($_SESSION['devopsbridge_runs'][$operationId]['autostart'] ?? false)) {
            return false;
        }
        unset($_SESSION['devopsbridge_runs'][$operationId]['autostart']);
        return true;
    }

    public static function isRunning(TicketWorkPolicy $policy, int $operationId): bool
    {
        $entry = $_SESSION['devopsbridge_runs'][$operationId] ?? null;
        return is_array($entry) && ($entry['scope'] ?? null) === $policy->scope()->criteria()
            && (int) ($entry['expires'] ?? 0) >= time();
    }

    public static function stop(int $operationId): void
    {
        unset($_SESSION['devopsbridge_runs'][$operationId]);
    }

    /** @return array<string, mixed> */
    public static function status(TicketWorkPolicy $policy, int $operationId): array
    {
        $scope = $policy->scope();
        global $DB;
        $rows = $DB->request(['FROM' => WorkSchema::OPERATIONS,
            'WHERE' => $scope->identity() + ['id' => $operationId], 'LIMIT' => 1]);
        if (count($rows) !== 1) {
            throw new RuntimeException('Operation is inaccessible.');
        }
        $operation = $rows->current();
        $connection = $policy->connection();
        $url = new Connection($connection->fields['organization'], $scope->projectGuid);
        $nodes = [];
        foreach (
            $DB->request(['SELECT' => ['id', 'sequence', 'type', 'state', 'remote_id', 'last_code'],
            'FROM' => WorkSchema::NODES, 'WHERE' => ['operations_id' => $operationId], 'ORDER' => ['sequence ASC']]) as $node
        ) {
            $nodes[] = $node + ['state_label' => TicketTab::statusLabel($node['state']),
                'url' => (int) $node['remote_id'] > 0 ? $url->workItemWebUrl((int) $node['remote_id']) : null];
        }
        return ['operation' => $operationId, 'nodes' => $nodes,
            'progress' => OperationProgress::summarize($nodes, $operation['kind'] === 'append')];
    }
}
