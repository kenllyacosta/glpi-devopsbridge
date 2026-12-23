<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use DBConnection;

final class DraftSchema
{
    public const TABLE = 'glpi_plugin_devopsbridge_ticketdrafts';

    public static function install(): void
    {
        global $DB;
        if ($DB->tableExists(self::TABLE, false)) {
            return;
        }
        $table = self::TABLE;
        $charset = DBConnection::getDefaultCharset();
        $collation = DBConnection::getDefaultCollation();
        $sign = DBConnection::getDefaultPrimaryKeySignOption();
        $DB->doQuery("CREATE TABLE `$table` (
            `id` int $sign NOT NULL AUTO_INCREMENT,
            `entities_id` int $sign NOT NULL,
            `connections_id` int $sign NOT NULL,
            `tickets_id` int $sign NOT NULL,
            `users_id` int $sign NOT NULL,
            `project_guid` char(36) NOT NULL,
            `connection_fingerprint` char(64) NOT NULL,
            `kind` varchar(8) NOT NULL,
            `payload` longtext NOT NULL,
            `generation` char(32) NOT NULL,
            `version` int NOT NULL DEFAULT '1',
            `updated_at` bigint NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `actor_ticket_connection` (`users_id`, `tickets_id`, `connections_id`, `entities_id`, `kind`),
            KEY `retention` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset COLLATE=$collation ROW_FORMAT=DYNAMIC");
    }
}
