<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use Config;
use Plugin;
use RuntimeException;

/** Fresh current-state fence for read capabilities; not a historical mutation epoch. */
final class NativeExecutionState
{
    public static function check(): void
    {
        global $DB;
        if ($DB->isReplica()) {
            throw new RuntimeException('Current plugin execution state is unavailable.');
        }
        $plugins = $DB->request(['SELECT' => ['state'], 'FROM' => Plugin::getTable(),
            'WHERE' => ['directory' => 'devopsbridge'], 'LIMIT' => 2]);
        $modes = $DB->request(['SELECT' => ['value'], 'FROM' => Config::getTable(),
            'WHERE' => ['context' => 'core', 'name' => 'plugins_execution_mode'], 'LIMIT' => 2]);
        if (
            count($plugins) !== 1 || (int) $plugins->current()['state'] !== Plugin::ACTIVATED
            || count($modes) > 1 || (count($modes) === 1 && $modes->current()['value'] !== Plugin::EXECUTION_MODE_ON)
        ) {
            throw new RuntimeException('Plugin execution is disabled or suspended.');
        }
    }
}
