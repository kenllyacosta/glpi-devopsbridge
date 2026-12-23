<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read-only evidence for fixed synthetic sandbox fixtures; never prints credentials/provider bodies.
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkSchema;
use GlpiPlugin\Devopsbridge\Rights;
use GlpiPlugin\Devopsbridge\TicketLinkPolicy;

Session::checkRight('config', UPDATE);
Session::checkRight(Rights::CONFIGURE, READ);
$checks = 0;
$check = static function (bool $condition, string $label) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($label);
    }
    ++$checks;
};
$check(in_array(Config::getConfigurationValues('plugin:devopsbridge')['schema_version'] ?? '', ['0.1.5', '0.1.6', '0.1.7', '0.1.8', '0.1.10'], true), 'Expected schema');
$fixtureFile = '/var/tmp/devopsbridge-qa-link-fixture.json';
$fixture = json_decode(file_get_contents($fixtureFile), true, 8, JSON_THROW_ON_ERROR);
$check(($fixture['ticket'] ?? null) === 9 && ($fixture['user'] ?? null) === 10, 'Expected dedicated synthetic role');
$rights = ProfileRight::getProfileRights((int) $fixture['profile']);
foreach ([Rights::VIEW => READ, Rights::LINK => READ, Rights::UNLINK => READ, Rights::CREATE => 0,
    Rights::CONFIGURE => 0, Rights::CATALOG => 0, 'config' => 0, 'profile' => 0, 'user' => 0] as $right => $value) {
    $check((int) ($rights[$right] ?? -1) === $value, 'Minimum role rights');
}
$check(count($DB->request(['FROM' => WorkSchema::OPERATIONS, 'WHERE' => ['tickets_id' => 9]])) === 0,
    'Link-only flow did not enqueue a remote creation');
$roots = iterator_to_array($DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => [
    'provider' => 'azure', 'organization' => 'kacosta', 'project_guid' => 'f38077f7-8b38-456c-b3f2-1c2fded79c65',
    'remote_id' => 2338,
]]));
$check(count($roots) === 1, 'One canonical root');
$root = reset($roots);
$check((int) $root['entities_id'] === 0 && (int) $root['owner_tickets_id'] === 6, 'Sharing preserved original field owner');
$guard = $DB->request(['FROM' => LinkSchema::GUARDS,
    'WHERE' => ['tickets_id' => 9, 'connections_id' => 8, 'entities_id' => 0]])->current();
$check($guard && $guard['state'] === 'detached' && (int) $guard['roots_id'] === (int) $root['id'],
    'Local unlink preserved canonical root');
$originalGuard = $DB->request(['FROM' => LinkSchema::GUARDS,
    'WHERE' => ['tickets_id' => 6, 'connections_id' => 8, 'entities_id' => 0]])->current();
$check($originalGuard && $originalGuard['state'] === 'linked'
    && (int) $originalGuard['roots_id'] === (int) $root['id'], 'Original ticket association unchanged');
$history = iterator_to_array($DB->request(['SELECT' => ['old_value', 'new_value'], 'FROM' => 'glpi_logs',
    'WHERE' => ['itemtype' => Ticket::class, 'items_id' => 9]]));
$encoded = json_encode($history, JSON_THROW_ON_ERROR);
$check(!str_contains($encoded, 'Synthetic minimum-privilege qualification.'), 'Ticket body absent from audit');
$check(substr_count($encoded, 'DevOps Bridge: linked work item 2338') === 1
    && substr_count($encoded, 'DevOps Bridge: unlinked local association') === 1, 'Exactly one successful link/unlink audit');
$connection = new ConnectionRecord();
$check($connection->getFromDB(8) && $connection->fields['organization'] === 'kacosta'
    && $connection->fields['project'] === 'Aslan-Backlog-Central'
    && (int) $connection->fields['allow_ticket_transfer'] === 0, 'Original transfer policy remains disabled');
$policy = new TicketLinkPolicy(9, 8);
$reader = $connection->readerForTicket($policy);
$item = $reader->get(2338);
$check($item->type === 'User Story' && ($item->fields['System.Title'] ?? '') === '[GLPI QA #6] Reviewed template hierarchy',
    'Original Azure parent unchanged');
foreach ([2339, 2340] as $id) {
    $task = $reader->get($id);
    $check($task->type === 'Task' && $task->parents === [2338], 'Original real child hierarchy unchanged');
}
$ticket = new Ticket();
foreach ([6, 9] as $id) {
    $check($ticket->getFromDB($id) && !in_array((int) $ticket->fields['status'], [Ticket::SOLVED, Ticket::CLOSED], true),
        'Ticket not automatically closed');
}
$flags = [];
foreach ($DB->request(['SELECT' => ['name', 'is_active'], 'FROM' => User::getTable(),
    'WHERE' => ['name' => ['glpi', 'normal', 'post-only', 'tech']]]) as $user) {
    $flags[$user['name']] = (int) $user['is_active'];
}
$check(($flags['glpi'] ?? 0) === 1 && ($flags['normal'] ?? 1) === 0
    && ($flags['post-only'] ?? 1) === 0 && ($flags['tech'] ?? 1) === 0, 'Authorized default-account policy preserved');
// Native API check with an isolated temporary interface value, not a separately authenticated helpdesk-profile acceptance.
$originalInterface = $_SESSION['glpiactiveprofile']['interface'] ?? null;
try {
    $_SESSION['glpiactiveprofile']['interface'] = 'helpdesk';
    $check((new GlpiPlugin\Devopsbridge\TicketTab())->getTabNameForItem($ticket) === '', 'Tab hidden outside central interface');
    $denied = false;
    try {
        GlpiPlugin\Devopsbridge\TicketTab::ticket(9);
    } catch (RuntimeException) {
        $denied = true;
    }
    $check($denied, 'Direct tab rendering denies a noncentral interface');
} finally {
    if ($originalInterface === null) {
        unset($_SESSION['glpiactiveprofile']['interface']);
    } else {
        $_SESSION['glpiactiveprofile']['interface'] = $originalInterface;
    }
}
echo "PASS: $checks native/live read-only association checks; no remote mutations.\n";
