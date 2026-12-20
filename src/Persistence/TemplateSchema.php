<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use DBConnection;

final class TemplateSchema
{
    public const TABLE = 'glpi_plugin_devopsbridge_tasktemplaterecords';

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
            `name` varchar(255) NOT NULL,
            `project_guid` char(36) NOT NULL,
            `child_type` varchar(128) NOT NULL,
            `itilcategories_id` int $sign NOT NULL DEFAULT '0',
            `request_type` tinyint NOT NULL DEFAULT '0',
            `is_active` tinyint NOT NULL DEFAULT '0',
            `example_key` varchar(32) DEFAULT NULL,
            `payload` longtext NOT NULL,
            `version` int NOT NULL DEFAULT '1',
            `users_id` int $sign NOT NULL,
            `updated_at` bigint NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `connection_example` (`connections_id`, `example_key`),
            KEY `ticket_selection` (`entities_id`, `connections_id`, `is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset COLLATE=$collation ROW_FORMAT=DYNAMIC");
    }
}
