<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use DBConnection;

/** Static schema DDL only; runtime operations use native DBmysql query builders. */
final class WorkSchema
{
    public const OPERATIONS = 'glpi_plugin_devopsbridge_workoperations';
    public const NODES = 'glpi_plugin_devopsbridge_worknodes';

    public static function install(): void
    {
        global $DB;
        $charset = DBConnection::getDefaultCharset();
        $collation = DBConnection::getDefaultCollation();
        $sign = DBConnection::getDefaultPrimaryKeySignOption();
        $suffix = "ENGINE=InnoDB DEFAULT CHARSET=$charset COLLATE=$collation ROW_FORMAT=DYNAMIC";
        if (!$DB->tableExists(self::OPERATIONS, false)) {
            $table = self::OPERATIONS;
            $DB->doQuery("CREATE TABLE `$table` (
                `id` int $sign NOT NULL AUTO_INCREMENT,
                `entities_id` int $sign NOT NULL,
                `connections_id` int $sign NOT NULL,
                `tickets_id` int $sign NOT NULL,
                `users_id` int $sign NOT NULL,
                `project_guid` char(36) NOT NULL,
                `connection_fingerprint` char(64) NOT NULL,
                `intent_hash` char(64) NOT NULL,
                `created_at` bigint NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `one_parent_per_connection_ticket` (`connections_id`, `tickets_id`),
                KEY `entity_actor` (`entities_id`, `users_id`)
            ) $suffix");
        }
        if (!$DB->tableExists(self::NODES, false)) {
            $table = self::NODES;
            $DB->doQuery("CREATE TABLE `$table` (
                `id` int $sign NOT NULL AUTO_INCREMENT,
                `operations_id` int $sign NOT NULL,
                `sequence` int NOT NULL,
                `type` varchar(255) NOT NULL,
                `payload` longtext NOT NULL,
                `correlation` char(40) NOT NULL,
                `state` varchar(16) NOT NULL DEFAULT 'ready',
                `remote_id` int $sign NOT NULL DEFAULT '0',
                `remote_revision` int NOT NULL DEFAULT '0',
                `attempts` int NOT NULL DEFAULT '0',
                `fence` bigint NOT NULL DEFAULT '0',
                `lease_owner` char(32) NOT NULL DEFAULT '',
                `lease_until` bigint NOT NULL DEFAULT '0',
                `retry_at` bigint NOT NULL DEFAULT '0',
                `last_code` varchar(80) NOT NULL DEFAULT '',
                `updated_at` bigint NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `operation_sequence` (`operations_id`, `sequence`),
                UNIQUE KEY `correlation` (`correlation`),
                KEY `pending` (`operations_id`, `state`, `lease_until`)
            ) $suffix");
        }
    }
}
