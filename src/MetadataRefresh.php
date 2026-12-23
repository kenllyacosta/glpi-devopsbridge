<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use CommonGLPI;
use CronTask;
use RuntimeException;
use Throwable;

/** Catalog reads only. No ticket transfer, Work Item mutation or session impersonation. */
final class MetadataRefresh extends CommonGLPI
{
    public static function cronInfo($name): array
    {
        return $name === 'RefreshMetadata'
            ? ['description' => __('Refresh project metadata for active connections', 'devopsbridge')]
            : [];
    }

    public static function assertRunning(CronTask $task): void
    {
        NativeExecutionState::check();
        $current = new CronTask();
        if (
            (int) ($task->fields['id'] ?? 0) < 1
            || !$current->getFromDB((int) $task->fields['id'])
            || ($task->fields['itemtype'] ?? '') !== self::class
            || ($task->fields['name'] ?? '') !== 'RefreshMetadata'
            || $current->fields['itemtype'] !== self::class
            || $current->fields['name'] !== 'RefreshMetadata'
            || (int) $current->fields['state'] !== CronTask::STATE_RUNNING
            || ($_SESSION['glpicronuserrunning'] ?? '') !== 'cron_RefreshMetadata'
        ) {
            throw new RuntimeException('A running native metadata action is required.');
        }
    }

    public static function cronRefreshMetadata(CronTask $task): int
    {
        self::assertRunning($task);
        Persistence\NativeDraftStore::purgeExpired($task);
        global $DB;
        $deadline = microtime(true) + 60;
        $attempts = 0;
        $completed = 0;
        foreach (
            $DB->request(['SELECT' => ['id'], 'FROM' => ConnectionRecord::getTable(),
            'WHERE' => ['is_active' => 1], 'ORDER' => ['metadata_attempted_at ASC', 'id ASC'], 'LIMIT' => 100]) as $row
        ) {
            if ($attempts >= 3 || microtime(true) >= $deadline - 5) {
                break;
            }
            $record = new ConnectionRecord();
            if (
                !$record->getFromDB((int) $row['id'])
                || !Configuration\MetadataFreshness::needsRefresh($record->fields, $record->fingerprint(), time())
            ) {
                continue;
            }
            ++$attempts;
            try {
                if (ConnectionRecord::refreshScheduled($task, (int) $row['id'], $deadline)) {
                    ++$completed;
                    $task->log('Metadata refreshed: connection ' . (int) $row['id']);
                }
            } catch (Throwable) {
                // No provider exceptions, URLs, payloads or credentials in GLPI logs.
                $task->log('Metadata refresh failed: connection ' . (int) $row['id']);
            }
        }
        $task->setVolume($completed);
        return $attempts > 0 ? 1 : 0;
    }
}
