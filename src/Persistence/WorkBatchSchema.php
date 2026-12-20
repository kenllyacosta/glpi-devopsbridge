<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use Migration;

/** Add/fill/new uniqueness precede removal of the old creation-only constraint. */
final class WorkBatchSchema
{
    public static function install(): void
    {
        global $DB;
        $table = WorkSchema::OPERATIONS;
        $migration = new Migration(PLUGIN_DEVOPSBRIDGE_VERSION);
        $migration->addField($table, 'kind', 'string', ['value' => 'create']);
        $migration->addField($table, 'roots_id', 'fkey');
        $migration->addField($table, 'create_guard', 'string'); // Native string defaults to NULL.
        $migration->addField($table, 'approval_key', 'string');
        $migration->executeMigration();
        $DB->update($table, ['create_guard' => 'create'], ['kind' => 'create', 'create_guard' => null]);
        $migration = new Migration(PLUGIN_DEVOPSBRIDGE_VERSION);
        $migration->addKey($table, ['connections_id', 'tickets_id', 'create_guard'], 'one_original_creation', 'UNIQUE');
        $migration->addKey($table, ['connections_id', 'tickets_id', 'approval_key'], 'one_scoped_approval', 'UNIQUE');
        $migration->executeMigration();
        $migration = new Migration(PLUGIN_DEVOPSBRIDGE_VERSION);
        $migration->dropKey($table, 'one_parent_per_connection_ticket');
        $migration->executeMigration();
    }

    public static function backfillRoots(): void
    {
        global $DB;
        foreach (
            $DB->request(['FROM' => LinkSchema::GUARDS,
            'WHERE' => ['creation_operations_id' => ['>', 0], 'roots_id' => ['>', 0]]]) as $guard
        ) {
            $DB->update(WorkSchema::OPERATIONS, ['roots_id' => (int) $guard['roots_id']], [
                'id' => (int) $guard['creation_operations_id'], 'entities_id' => (int) $guard['entities_id'],
                'connections_id' => (int) $guard['connections_id'], 'tickets_id' => (int) $guard['tickets_id'],
                'kind' => 'create', 'roots_id' => 0,
            ]);
        }
    }
}
