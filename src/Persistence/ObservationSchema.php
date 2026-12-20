<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use DBConnection;

/** Static native schema only; scoped observations/history use DBmysql query builders. */
final class ObservationSchema
{
    public const SNAPSHOTS = 'glpi_plugin_devopsbridge_observations';
    public const HISTORY = 'glpi_plugin_devopsbridge_observationhistories';

    public static function install(): void
    {
        global $DB;
        $charset = DBConnection::getDefaultCharset();
        $collation = DBConnection::getDefaultCollation();
        $sign = DBConnection::getDefaultPrimaryKeySignOption();
        $suffix = "ENGINE=InnoDB DEFAULT CHARSET=$charset COLLATE=$collation ROW_FORMAT=DYNAMIC";
        if (!$DB->tableExists(self::SNAPSHOTS, false)) {
            $table = self::SNAPSHOTS;
            $DB->doQuery("CREATE TABLE `$table` (
                `id` int $sign NOT NULL AUTO_INCREMENT,
                `entities_id` int $sign NOT NULL,
                `roots_id` int $sign NOT NULL,
                `connections_id` int $sign NOT NULL,
                `users_id` int $sign NOT NULL,
                `version` bigint NOT NULL DEFAULT '1',
                `remote_revision` int NOT NULL,
                `metadata_snapshot` char(64) NOT NULL,
                `payload` longtext NOT NULL,
                `checked_at` bigint NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `one_observation_per_root` (`roots_id`),
                KEY `entity_root` (`entities_id`, `roots_id`)
            ) $suffix");
        }
        if (!$DB->tableExists(self::HISTORY, false)) {
            $table = self::HISTORY;
            $DB->doQuery("CREATE TABLE `$table` (
                `id` int $sign NOT NULL AUTO_INCREMENT,
                `entities_id` int $sign NOT NULL,
                `roots_id` int $sign NOT NULL,
                `connections_id` int $sign NOT NULL,
                `tickets_id` int $sign NOT NULL,
                `users_id` int $sign NOT NULL,
                `remote_revision` int NOT NULL,
                `observation_version` bigint NOT NULL,
                `result` varchar(32) NOT NULL,
                `checked_at` bigint NOT NULL,
                PRIMARY KEY (`id`),
                KEY `scoped_history` (`entities_id`, `tickets_id`, `connections_id`, `id`)
            ) $suffix");
        }
    }
}
