<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Representative interrupted additive-DDL checkpoint in an empty disposable installation.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES'
    || getenv('GLPI_ROOT') !== '/var/www/glpi'
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== 'devopsbridge_container') exit(2);
require '/var/www/glpi/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel(); $kernel->boot();
if ($DB->dbdefault !== 'devopsbridge_container' || GLPI_VERSION !== '12.0.3') throw new RuntimeException('Disposable native database required');
$plugin = new Plugin();
if (!$plugin->getFromDBByCrit(['directory' => 'devopsbridge']) || (int)$plugin->fields['state'] !== Plugin::ACTIVATED) {
    throw new RuntimeException('Active installed candidate required');
}
require_once Plugin::getPhpDir('devopsbridge') . '/setup.php';
require_once Plugin::getPhpDir('devopsbridge') . '/hook.php';
$tables = ['connectionrecords','workoperations','worknodes','tasktemplaterecords','remoteroots','ticketguards','observations','observationhistories', 'ticketdrafts'];
$digest = static function () use ($DB, $tables): string {
    $rows=[]; foreach($tables as$table) $rows[$table]=iterator_to_array($DB->request(['FROM'=>'glpi_plugin_devopsbridge_'.$table,'ORDER'=>['id ASC']]));
    return hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR));
};
foreach(['observations','observationhistories']as$table){
    if(count($DB->request(['FROM'=>'glpi_plugin_devopsbridge_'.$table,'LIMIT'=>1]))!==0) throw new RuntimeException('Never drop populated observation tables');
}
$before=$digest();
// A process stopping between the two additive CREATE TABLE statements leaves this shape.
$migration=new Migration('disposable-interrupted-upgrade');
$migration->dropTable('glpi_plugin_devopsbridge_observationhistories');
Config::setConfigurationValues('plugin:devopsbridge',['schema_version'=>'0.1.7']);
if(!$DB->tableExists('glpi_plugin_devopsbridge_observations',false)
    ||$DB->tableExists('glpi_plugin_devopsbridge_observationhistories',false)) throw new RuntimeException('Interrupted checkpoint not established');
if(!plugin_devopsbridge_install()||$digest()!==$before) throw new RuntimeException('Resumed upgrade changed retained rows');
if(!plugin_devopsbridge_install()||$digest()!==$before) throw new RuntimeException('Repeated resumed upgrade not idempotent');
if((Config::getConfigurationValues('plugin:devopsbridge')['schema_version']??'')!=='0.1.10') throw new RuntimeException('Completed schema marker missing');
echo "PASS: split-DDL interrupted checkpoint resumes twice, recreates missing table and preserves every plugin row; no remote calls.\n";
