<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use Migration;

/** Keep original approval immutable; backfill only the previously absent effective approval. */
final class WorkAuthorizationSchema
{
    public static function install(): void
    {
        global $DB;
        $migration = new Migration(PLUGIN_DEVOPSBRIDGE_VERSION);
        $table = WorkSchema::OPERATIONS;
        $migration->addField($table, 'authorization_fingerprint', 'string');
        $migration->addField($table, 'authorization_revision', 'int', ['value' => 1]);
        $migration->addField($table, 'authorization_users_id', 'fkey');
        $migration->addField($table, 'authorization_reviewed_at', 'int');
        $migration->executeMigration();
        foreach ($DB->request(['FROM' => $table, 'WHERE' => ['authorization_fingerprint' => null]]) as $row) {
            $DB->update(
                $table,
                ['authorization_fingerprint' => $row['connection_fingerprint'],
                'authorization_users_id' => (int) $row['users_id'], 'authorization_reviewed_at' => (int) $row['created_at']],
                ['id' => (int) $row['id'], 'authorization_fingerprint' => null]
            );
        }
    }
}
