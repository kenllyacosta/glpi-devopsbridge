<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Persistence\NativeTemplateCatalog;
use GlpiPlugin\Devopsbridge\Persistence\TemplateSchema;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TaskTemplateRecord;

Session::checkRight(Rights::CATALOG, READ);
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$reject = static function (callable $action) use ($check): void {
    try {
        $action();
    } catch (RuntimeException) {
        $check(true, 'Rejected');
        return;
    }
    $check(false, 'Expected rejection');
};
$check((Config::getConfigurationValues('plugin:devopsbridge')['schema_version'] ?? '') === '0.1.10', 'Installed schema 0.1.10 required');
$check(TaskTemplateRecord::getTable() === TemplateSchema::TABLE, 'Native model/table mapping');
$check(!TaskTemplateRecord::canCreate() && !TaskTemplateRecord::canUpdate() && !TaskTemplateRecord::canPurge(), 'Generic mutations disabled');
$check(in_array(TemplateSchema::TABLE . '.payload', (new GLPIKey())->getFields(), true), 'Native key rotation registration');
$connection = NativeTemplateCatalog::connection(8);
if ($connection->fields['organization'] !== 'kacosta' || $connection->fields['project'] !== 'Aslan-Backlog-Central') {
    throw new RuntimeException('Authorized sandbox connection required');
}
if ($connection->cachedMetadata() === null) {
    $connection->discoverMetadata();
}
$name = 'QA literal template ' . bin2hex(random_bytes(4));
$draft = [['System.Title' => 'QA template analysis', 'System.Description' => 'SYNTHETIC PRIVATE TEMPLATE BODY'],
    ['System.Title' => 'QA template verification', 'Microsoft.VSTS.Scheduling.OriginalEstimate' => '1.5']];
$input = ['connections_id' => 8, 'name' => $name, 'itilcategories_id' => 0, 'request_type' => 2, 'is_active' => 1, 'draft' => $draft];
$id = NativeTemplateCatalog::save(0, $input);
$details = NativeTemplateCatalog::details($id);
$check((int) $details['version'] === 1 && $details['tasks'] === $draft, 'Native encrypted create/decode');
$row = $DB->request(['FROM' => TemplateSchema::TABLE, 'WHERE' => ['id' => $id]])->current();
$check(!str_contains($row['payload'], 'SYNTHETIC PRIVATE TEMPLATE BODY'), 'No plaintext definition in storage');
$updated = $input;
$updated['name'] .= ' revised';
$updated['version'] = 1;
$updated['draft'][0]['System.Title'] = 'QA revised template analysis';
NativeTemplateCatalog::save($id, $updated);
$check((int) NativeTemplateCatalog::details($id)['version'] === 2, 'Version advances on successful edit');
$reject(static fn() => NativeTemplateCatalog::save($id, $updated));
$check(NativeTemplateCatalog::details($id)['name'] === $updated['name'], 'Stale edit preserves latest state');
$reject(static fn() => NativeTemplateCatalog::save($id, array_replace($updated, ['version' => 2, 'connections_id' => 2147483647])));
$before = $DB->request(['FROM' => TemplateSchema::TABLE, 'WHERE' => ['id' => $id]])->current();
$beforeLogs = count($DB->request(['FROM' => 'glpi_logs', 'WHERE' => ['itemtype' => TaskTemplateRecord::class, 'items_id' => $id]]));
$originalQueue = Log::$use_queue;
try {
    Log::$use_queue = true;
    $reject(static fn() => NativeTemplateCatalog::save($id, array_replace($updated, ['version' => 2, 'name' => 'Audit must roll back'])));
    $reject(static fn() => NativeTemplateCatalog::save(0, array_replace($input, ['name' => $name . ' rejected audit'])));
} finally {
    Log::$use_queue = $originalQueue;
}
$after = $DB->request(['FROM' => TemplateSchema::TABLE, 'WHERE' => ['id' => $id]])->current();
$check($before === $after, 'Audit failure rolls back version/name/encrypted payload atomically');
$check(count($DB->request(['FROM' => TemplateSchema::TABLE, 'WHERE' => ['name' => $name . ' rejected audit']])) === 0,
    'Failed create audit leaves no template');
$check(count($DB->request(['FROM' => 'glpi_logs', 'WHERE' => ['itemtype' => TaskTemplateRecord::class, 'items_id' => $id]])) === $beforeLogs,
    'Failed audit has no phantom history');
$originalMetadataTime = (int) $connection->fields['metadata_imported_at'];
try {
    $DB->update(ConnectionRecord::getTable(), ['metadata_imported_at' => 0], ['id' => 8]);
    NativeTemplateCatalog::deactivate($id, 2);
    $check((int) NativeTemplateCatalog::details($id)['is_active'] === 0, 'Deactivation works without current metadata/network');
} finally {
    $DB->update(ConnectionRecord::getTable(), ['metadata_imported_at' => $originalMetadataTime], ['id' => 8, 'metadata_imported_at' => 0]);
}
$after = $DB->request(['FROM' => TemplateSchema::TABLE, 'WHERE' => ['id' => $id]])->current();
$check($after['payload'] === $before['payload'] && (int) $after['version'] === 3, 'Deactivation preserves ciphertext and advances version');
$reject(static fn() => NativeTemplateCatalog::deactivate($id, 2));
$logs = iterator_to_array($DB->request(['FROM' => 'glpi_logs', 'WHERE' => ['itemtype' => TaskTemplateRecord::class, 'items_id' => $id]]));
$check(count($logs) === 3 && !str_contains(json_encode($logs), 'SYNTHETIC PRIVATE TEMPLATE BODY'), 'Native audit stores action/version only');
$examples = NativeTemplateCatalog::examples(8);
$check(count($examples) === 6 && count(array_unique($examples)) === 6, 'All six optional examples created');
$check(NativeTemplateCatalog::examples(8) === $examples, 'Example installation is idempotent');
echo "PASS: $checks native template encryption/version/audit checks; local records only.\n";
