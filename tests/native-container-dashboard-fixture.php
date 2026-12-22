<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Storage-only fixtures: never interpreted as approvals; destroyed with the disposable volume.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES' || getenv('GLPI_ROOT') !== '/var/www/glpi'
    || getenv('GLPI_CONFIG_DIR') !== '/var/glpi/devopsbridge-qa/config'
    || getenv('GLPI_VAR_DIR') !== '/var/glpi/devopsbridge-qa/files') exit(2);
require '/var/www/glpi/vendor/autoload.php';
global $kernel,$DB;
$kernel=new Glpi\Kernel\Kernel();$kernel->boot();
if(GLPI_VERSION!=='12.0.3'||$DB->dbdefault!=='devopsbridge_container'||getenv('DEVOPSBRIDGE_TEST_DATABASE')!==$DB->dbdefault||$DB->isReplica())exit(2);
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
$key=new GLPIKey();if($key->get()===null)exit(2);
foreach([901000,901001]as$id){
 $ticket=$DB->request(['FROM'=>Ticket::getTable(),'WHERE'=>['id'=>$id,'entities_id'=>0]])->current();
 if(!$ticket||!str_starts_with($ticket['name'],'Synthetic observation'))throw new RuntimeException('Expected owned observation fixture');
 $DB->update(Ticket::getTable(),['date'=>'2026-12-21 09:00:00'],['id'=>$id]);
}
foreach([900201,900202]as$id){
 if(count($DB->request(['FROM'=>Ticket::getTable(),'WHERE'=>['id'=>$id]])))throw new RuntimeException('Reserved dashboard fixture exists');
 if(!$DB->insert(Ticket::getTable(),['id'=>$id,'entities_id'=>0,'name'=>'Synthetic dashboard '.$id,'content'=>'Synthetic dashboard only.',
  'type'=>2,'status'=>$id===900201?Ticket::SOLVED:Ticket::INCOMING,'is_deleted'=>0,'date'=>'2026-12-21 09:00:00',
  'solvedate'=>$id===900201?'2026-12-21 10:00:00':null]))throw new RuntimeException('Unable to seed dashboard ticket');
}
$project='44444444-4444-4444-8444-444444444444';$stamp=strtotime('2026-12-21 09:10:00 UTC');
if(!$DB->insert(LinkSchema::ROOTS,['entities_id'=>0,'provider'=>'azure','organization'=>'observation-sandbox','project_guid'=>$project,
 'remote_id'=>600200,'remote_type'=>'User Story','owner_tickets_id'=>900202,'users_id'=>1,'remote_revision'=>1,
 'payload'=>$key->encrypt('{"revision":1,"title":"Synthetic unknown parent","state":"New"}'),'created_at'=>$stamp,'updated_at'=>$stamp]))throw new RuntimeException('Root fixture failed');
$root=(int)$DB->insertId();
if(!$DB->insert(LinkSchema::GUARDS,['entities_id'=>0,'connections_id'=>900099,'tickets_id'=>900202,'users_id'=>1,'roots_id'=>$root,
 'organization'=>'observation-sandbox','project_guid'=>$project,'state'=>'linked','version'=>1,'created_at'=>$stamp,'updated_at'=>$stamp]))throw new RuntimeException('Guard fixture failed');
if(!$DB->insert(WorkSchema::OPERATIONS,['entities_id'=>0,'connections_id'=>900099,'tickets_id'=>900201,'users_id'=>1,'project_guid'=>$project,
 'connection_fingerprint'=>str_repeat('b',64),'intent_hash'=>str_repeat('c',64),'created_at'=>$stamp]))throw new RuntimeException('Operation fixture failed');
$operation=(int)$DB->insertId();
if(!$DB->insert(WorkSchema::NODES,['operations_id'=>$operation,'sequence'=>0,'type'=>'User Story',
 'payload'=>$key->encrypt('{"System.Title":"Synthetic never-dispatched fixture"}'),'correlation'=>str_repeat('d',40),'state'=>'ready','updated_at'=>$stamp]))throw new RuntimeException('Node fixture failed');
$DB->update('glpi_plugin_devopsbridge_connectionrecords',['project'=>'Synthetic <script>dashboard-xss</script>'],['id'=>900099]);
// A real local login with READMY only must not inherit counts/project identities from hidden tickets.
if(count($DB->request(['FROM'=>User::getTable(),'WHERE'=>['name'=>'devopsbridge-dashboard-reader']])))throw new RuntimeException('Reserved dashboard user exists');
$profile=new Profile();$profileId=$profile->add(['name'=>'DevOps Bridge dashboard read-only QA','interface'=>'central']);
if(!$profileId)throw new RuntimeException('Unable to create isolated reader profile');
$DB->delete(ProfileRight::getTable(),['profiles_id'=>(int)$profileId]);
foreach(['ticket'=>Ticket::READMY,GlpiPlugin\Devopsbridge\Rights::VIEW=>READ]as$name=>$rights){
 $where=['profiles_id'=>(int)$profileId,'name'=>$name];
 if(count($DB->request(['FROM'=>ProfileRight::getTable(),'WHERE'=>$where])))$DB->update(ProfileRight::getTable(),['rights'=>$rights],$where);
 else $DB->insert(ProfileRight::getTable(),$where+['rights'=>$rights]);
}
$password='Qa!'.bin2hex(random_bytes(16));$user=new User();
$userId=$user->add(['name'=>'devopsbridge-dashboard-reader','password'=>$password,'password2'=>$password,'authtype'=>Auth::DB_GLPI,
 'is_active'=>1,'_disablenotif'=>true]);
if(!$userId)throw new RuntimeException('Unable to create isolated reader login');
$DB->delete(Profile_User::getTable(),['users_id'=>(int)$userId]);
if(!$DB->insert(Profile_User::getTable(),['users_id'=>(int)$userId,'profiles_id'=>(int)$profileId,'entities_id'=>0,'is_recursive'=>0,'is_dynamic'=>0]))throw new RuntimeException('Reader grant failed');
for($id=9901000;$id<=9901201;++$id){
 if(count($DB->request(['FROM'=>Ticket::getTable(),'WHERE'=>['id'=>$id]])))throw new RuntimeException('Reserved cohort fixture exists');
 if(!$DB->insert(Ticket::getTable(),['id'=>$id,'entities_id'=>0,'name'=>'Synthetic private dashboard budget '.$id,'content'=>'Synthetic only.',
  'type'=>2,'status'=>Ticket::INCOMING,'is_deleted'=>0,'date'=>'2026-01-01 09:00:00',
  'users_id_recipient'=>$id===9901201?(int)$userId:0]))throw new RuntimeException('Budget ticket seed failed');
}
if(!$DB->insert(Ticket_User::getTable(),['tickets_id'=>9901201,'users_id'=>(int)$userId,'type'=>CommonITILActor::REQUESTER]))throw new RuntimeException('Reader actor failed');
umask(0077);
if(file_exists('/tmp/devopsbridge-dashboard-reader.json'))throw new RuntimeException('Do not replace reader credential transport');
file_put_contents('/tmp/devopsbridge-dashboard-reader.json',json_encode(['name'=>'devopsbridge-dashboard-reader','password'=>$password],JSON_THROW_ON_ERROR),LOCK_EX);
chmod('/tmp/devopsbridge-dashboard-reader.json',0600);
unset($password);
echo "PASS: isolated dashboard cohort, shared parent, historical project, missing observation and undispatched operation fixtures.\n";
