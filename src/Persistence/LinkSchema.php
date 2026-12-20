<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use DBConnection;

/** Native static DDL; root/guard mutations use scoped native query builders. */
final class LinkSchema
{
    public const ROOTS = 'glpi_plugin_devopsbridge_remoteroots';
    public const GUARDS = 'glpi_plugin_devopsbridge_ticketguards';

    public static function install(): void
    {
        global $DB;
        $charset = DBConnection::getDefaultCharset();
        $collation = DBConnection::getDefaultCollation();
        $sign = DBConnection::getDefaultPrimaryKeySignOption();
        $suffix = "ENGINE=InnoDB DEFAULT CHARSET=$charset COLLATE=$collation ROW_FORMAT=DYNAMIC";
        if (!$DB->tableExists(self::ROOTS, false)) {
            $table = self::ROOTS;
            $DB->doQuery("CREATE TABLE `$table` (
                `id` int $sign NOT NULL AUTO_INCREMENT,
                `entities_id` int $sign NOT NULL,
                `provider` varchar(32) NOT NULL,
                `organization` varchar(255) NOT NULL,
                `project_guid` char(36) NOT NULL,
                `remote_id` int $sign NOT NULL,
                `remote_type` varchar(255) NOT NULL,
                `owner_tickets_id` int $sign NOT NULL,
                `users_id` int $sign NOT NULL,
                `remote_revision` int NOT NULL,
                `payload` longtext NOT NULL,
                `created_at` bigint NOT NULL,
                `updated_at` bigint NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `canonical_remote_identity` (`provider`, `organization`, `project_guid`, `remote_id`),
                KEY `entity_owner` (`entities_id`, `owner_tickets_id`)
            ) $suffix");
        }
        if (!$DB->tableExists(self::GUARDS, false)) {
            $table = self::GUARDS;
            $DB->doQuery("CREATE TABLE `$table` (
                `id` int $sign NOT NULL AUTO_INCREMENT,
                `entities_id` int $sign NOT NULL,
                `connections_id` int $sign NOT NULL,
                `tickets_id` int $sign NOT NULL,
                `users_id` int $sign NOT NULL,
                `creation_operations_id` int $sign NOT NULL DEFAULT '0',
                `roots_id` int $sign NOT NULL DEFAULT '0',
                `organization` varchar(255) NOT NULL DEFAULT '',
                `project_guid` char(36) NOT NULL,
                `state` varchar(16) NOT NULL,
                `version` int NOT NULL DEFAULT '1',
                `created_at` bigint NOT NULL,
                `updated_at` bigint NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `one_guard_per_connection_ticket` (`connections_id`, `tickets_id`),
                KEY `ticket_entity_state` (`tickets_id`, `entities_id`, `state`),
                KEY `root_state` (`roots_id`, `state`)
            ) $suffix");
        }
    }
}
