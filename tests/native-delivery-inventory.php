<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Trusted operator QA only. Read approved sandbox metadata; never output tokens or bodies.
if (getenv('DEVOPSBRIDGE_ASSIGNED_PIPELINE_QA') !== 'YES') exit(2);
require __DIR__ . '/native-qa-bootstrap.php';
Session::checkRight('config', UPDATE);
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CONFIGURE, READ);
$stage = 'scope';
set_exception_handler(static function (Throwable $error) use (&$stage): void {
    $status = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException ? $error->httpStatus : 0;
    $reason = in_array($error->getMessage(), ['Unbounded metadata.', 'Member enumeration needs pagination.',
        'Unsupported identity.', 'Approved identity not uniquely resolved.', 'Foreign repository.', 'Connection changed.'], true)
        ? $error->getMessage() : 'Details withheld.';
    echo "FAIL: inventory stage=$stage HTTP=$status; $reason\n";
    exit(1);
});
$connection = new GlpiPlugin\Devopsbridge\ConnectionRecord();
if (!$connection->getFromDB(16) || !str_starts_with($connection->fields['name'], 'QA Entra writes ')
    || $connection->fields['organization'] !== 'kacosta' || $connection->fields['project'] !== 'Aslan-Backlog-Central'
    || $connection->fields['auth_type'] !== 'entra' || (int) $connection->fields['entities_id'] !== 0
    || $connection->fields['client_id'] !== 'f30f523f-dddd-4dce-ba1b-51cb1187a5ec'
    || $connection->fields['tenant_id'] !== '4f5c5665-c239-4ed1-81fc-7190afb76cf3') exit(2);
$before = $connection->fields;
$project = 'f38077f7-8b38-456c-b3f2-1c2fded79c65';
$base = 'https://dev.azure.com/kacosta/';
$transport = new GlpiPlugin\Devopsbridge\Provider\Azure\SecureTransport();
$key = new GLPIKey();
$secret = $key->decrypt($connection->fields['credential']);
if (!is_string($secret) || $secret === '' || $secret === $connection->fields['credential']) exit(2);
$auth = new GlpiPlugin\Devopsbridge\Authentication\ServicePrincipal($connection->fields['tenant_id'],
    $connection->fields['client_id'], $secret, $transport);
unset($secret);
$get = static fn(string $path): array => $transport->json($base . $path, $auth->authorizationHeader(), limits: ['response_limit_kib' => 512]);
$stage = 'project';
$verified = $get('_apis/projects/' . $project . '?api-version=7.1');
if (strtolower($verified['id'] ?? '') !== $project || ($verified['name'] ?? '') !== 'Aslan-Backlog-Central') exit(2);
$rows = static function (array $data): array {
    if (!is_array($data['value'] ?? null) || !array_is_list($data['value']) || count($data['value']) > 100
        || (isset($data['count']) && $data['count'] !== count($data['value']))) throw new RuntimeException('Unbounded metadata.');
    return $data['value'];
};
$stage = 'teams';
$teams = $rows($get('_apis/projects/' . $project . '/teams?$top=100&api-version=7.1'));
$identities = [];
foreach ($teams as $team) {
    $teamId = GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::guid($team['id'] ?? null);
    $stage = 'members';
    $members = $rows($get('_apis/projects/' . $project . '/teams/' . $teamId . '/members?$top=100&api-version=7.1'));
    if (count($members) === 100) throw new RuntimeException('Member enumeration needs pagination.');
    foreach ($members as $member) {
        $identity = $member['identity'] ?? [];
        if (strcasecmp(preg_replace('/\s+/u', ' ', trim($identity['displayName'] ?? '')), 'Kenlly Acosta') !== 0) continue;
        $id = GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::guid($identity['id'] ?? null);
        if (!is_string($identity['uniqueName'] ?? null) || $identity['uniqueName'] === ''
            || ($identity['isContainer'] ?? false) !== false) throw new RuntimeException('Unsupported identity.');
        $identities[$id] = ['id' => $id, 'display_name' => $identity['displayName'], 'unique_name' => $identity['uniqueName']];
    }
}
$stage = 'repositories';
$repositories = [];
foreach ($rows($get($project . '/_apis/git/repositories?api-version=7.1')) as $repo) {
    if (strtolower($repo['project']['id'] ?? '') !== $project) throw new RuntimeException('Foreign repository.');
    $repositories[] = ['id' => GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::guid($repo['id'] ?? null),
        'name' => GlpiPlugin\Devopsbridge\Provider\Azure\DeliveryValue::text($repo['name'] ?? null),
        'default_branch' => $repo['defaultBranch'] ?? null, 'disabled' => $repo['isDisabled'] ?? false];
}
$stage = 'queues';
$queues = [];
foreach ($rows($get($project . '/_apis/distributedtask/queues?api-version=7.1')) as $queue) {
    $queues[] = ['id' => $queue['id'], 'name' => $queue['name']];
}
$identity = count($identities) === 1 ? array_values($identities)[0] : null;
umask(0077);
$record = ['version' => 1, 'project' => $project, 'identity' => $identity, 'repositories' => $repositories, 'queues' => $queues];
file_put_contents('/var/tmp/devopsbridge-delivery-inventory.json', json_encode($record, JSON_THROW_ON_ERROR), LOCK_EX);
chmod('/var/tmp/devopsbridge-delivery-inventory.json', 0600);
if (!$connection->getFromDB(16) || $connection->fields !== $before) throw new RuntimeException('Connection changed.');
echo json_encode(['result' => 'PASS', 'identity_match_count' => count($identities), 'team_count' => count($teams),
    'repository_count' => count($repositories), 'queue_count' => count($queues), 'remote_writes' => 0], JSON_THROW_ON_ERROR) . "\n";
