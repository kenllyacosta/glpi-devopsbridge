<?php

// SPDX-License-Identifier: GPL-3.0-or-later
function plugin_devopsbridge_install(): bool
{
    global $DB;
    $table = 'glpi_plugin_devopsbridge_connectionrecords';
    if (!$DB->tableExists($table, false)) {
        // Schema DDL follows the native example; all business CRUD uses CommonDBTM.
        $charset = DBConnection::getDefaultCharset();
        $collation = DBConnection::getDefaultCollation();
        $sign = DBConnection::getDefaultPrimaryKeySignOption();
        $DB->doQuery("CREATE TABLE `$table` (
            `id` int $sign NOT NULL AUTO_INCREMENT,
            `entities_id` int $sign NOT NULL DEFAULT '0',
            `name` varchar(255) NOT NULL,
            `organization` varchar(255) NOT NULL,
            `project` varchar(255) NOT NULL,
            `team` varchar(255) NOT NULL DEFAULT '',
            `area_path` varchar(255) NOT NULL DEFAULT '',
            `iteration_path` varchar(255) NOT NULL DEFAULT '',
            `auth_type` varchar(16) NOT NULL,
            `tenant_id` varchar(36) NOT NULL DEFAULT '',
            `client_id` varchar(36) NOT NULL DEFAULT '',
            `credential` text NOT NULL,
            `is_active` tinyint NOT NULL DEFAULT '0',
            PRIMARY KEY (`id`), KEY `entity_state` (`entities_id`, `is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset COLLATE=$collation ROW_FORMAT=DYNAMIC");
    }
    $migration = new Migration(PLUGIN_DEVOPSBRIDGE_VERSION);
    $migration->addField($table, 'metadata_json', 'longtext');
    $migration->addField($table, 'metadata_fingerprint', 'string');
    $migration->addField($table, 'metadata_imported_at', 'int');
    $migration->addField($table, 'metadata_attempted_at', 'int');
    $migration->addField($table, 'parent_type', 'string', ['value' => 'User Story']);
    $migration->addField($table, 'child_type', 'string', ['value' => 'Task']);
    $migration->addField($table, 'allow_ticket_transfer', 'bool');
    $migration->addField($table, 'sync_enabled', 'bool');
    foreach (array_keys(GlpiPlugin\Devopsbridge\Rights::labels()) as $right) {
        $migration->addRight($right, READ, ['config' => UPDATE]);
    }
    $migration->executeMigration();
    GlpiPlugin\Devopsbridge\Persistence\WorkSchema::install();
    GlpiPlugin\Devopsbridge\Persistence\WorkBatchSchema::install();
    GlpiPlugin\Devopsbridge\Persistence\WorkAuthorizationSchema::install();
    GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::install();
    GlpiPlugin\Devopsbridge\Persistence\LinkSchema::install();
    GlpiPlugin\Devopsbridge\Persistence\ObservationSchema::install();
    GlpiPlugin\Devopsbridge\Persistence\DraftSchema::install();
    GlpiPlugin\Devopsbridge\Persistence\LinkMigration::run();
    GlpiPlugin\Devopsbridge\Persistence\WorkBatchSchema::backfillRoots();
    global $GLPI_CACHE;
    $GLPI_CACHE->set('all_possible_rights', []);
    // Reproducible packages keep fixed mtimes: invalidate old compiled Twig explicitly.
    if (!(new Glpi\Cache\CacheManager())->resetCompiledTemplates()) {
        return false;
    }
    Config::setConfigurationValues('plugin:devopsbridge', ['schema_version' => '0.1.10']);
    $metadataTask = new CronTask();
    if (
        !$metadataTask->getFromDBbyName(GlpiPlugin\Devopsbridge\MetadataRefresh::class, 'RefreshMetadata')
        && !CronTask::register(GlpiPlugin\Devopsbridge\MetadataRefresh::class, 'RefreshMetadata', 900, [
            'state' => CronTask::STATE_WAITING,
        ])
    ) {
        return false;
    }
    // GLPI refreshes plugin metadata only when its version changes. Development upgrades keep one version.
    $plugin = new Plugin();
    if (
        $plugin->getFromDBByCrit(['directory' => 'devopsbridge'])
        && ($plugin->fields['homepage'] ?? '') !== plugin_version_devopsbridge()['homepage']
        && !$plugin->update(['id' => $plugin->getID(), 'homepage' => plugin_version_devopsbridge()['homepage']])
    ) {
        return false;
    }
    return true;
}

function plugin_devopsbridge_uninstall(): bool
{
    global $DB;
    $migration = new Migration(PLUGIN_DEVOPSBRIDGE_VERSION);
    $workTables = [
        GlpiPlugin\Devopsbridge\Persistence\DraftSchema::TABLE,
        GlpiPlugin\Devopsbridge\Persistence\ObservationSchema::HISTORY,
        GlpiPlugin\Devopsbridge\Persistence\ObservationSchema::SNAPSHOTS,
        GlpiPlugin\Devopsbridge\Persistence\LinkSchema::GUARDS,
        GlpiPlugin\Devopsbridge\Persistence\LinkSchema::ROOTS,
        GlpiPlugin\Devopsbridge\Persistence\TemplateSchema::TABLE,
        GlpiPlugin\Devopsbridge\Persistence\WorkSchema::NODES,
        GlpiPlugin\Devopsbridge\Persistence\WorkSchema::OPERATIONS,
    ];
    foreach ($workTables as $table) {
        if ($DB->tableExists($table, false)) {
            $migration->dropTable($table);
        }
    }
    $DB->delete('glpi_logs', ['itemtype' => GlpiPlugin\Devopsbridge\TaskTemplateRecord::class]);
    if ($DB->tableExists('glpi_plugin_devopsbridge_connectionrecords', false)) {
        $migration->dropTable('glpi_plugin_devopsbridge_connectionrecords');
    }
    ProfileRight::deleteProfileRights(array_keys(GlpiPlugin\Devopsbridge\Rights::labels()));
    Config::deleteConfigurationValues('plugin:devopsbridge', [
        'schema_version', 'connect_timeout', 'request_timeout', 'response_limit_kib',
    ]);
    return true;
}
