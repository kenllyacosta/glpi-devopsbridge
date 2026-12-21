<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Work\WorkItemDraft;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException('Draft policy check failed');
    }
};
$reject = static function (callable $action) use ($check): void {
    try {
        $action();
    } catch (InvalidArgumentException) {
        $check(true);
        return;
    }
    $check(false);
};
$definitions = [];
foreach (['System.Title' => 'string', 'System.Tags' => 'string', 'Custom.Required' => 'string',
    'Custom.Estimate' => 'double', 'Custom.Priority' => 'integer', 'Custom.Boolean' => 'boolean', 'System.Id' => 'integer',
    'System.Description' => 'html'] as $name => $type) {
    $definitions[] = ['reference' => $name, 'type' => $type, 'writable' => true, 'required' => $name === 'Custom.Required',
        'default_value' => null, 'allowed_values' => $name === 'Custom.Priority' ? [1, 2, 3] : []];
}
$catalog = ['parent_type' => 'User Story', 'child_type' => 'Task', 'selected_types' => [
    'User Story' => ['fields' => $definitions], 'Task' => ['fields' => $definitions]]];
$row = ['System.Title' => 'Synthetic', 'Custom.Required' => 'Approved', 'Custom.Estimate' => '1.5',
    'Custom.Priority' => '2', 'Custom.Boolean' => 'false', 'System.Description' => 'Explicit synthetic QA description'];
$approved = WorkItemDraft::approve($catalog, [$row, $row]);
$check(count($approved) === 2 && $approved[0]['type'] === 'User Story' && $approved[1]['type'] === 'Task');
$check($approved[0]['fields']['Custom.Estimate'] === 1.5 && $approved[0]['fields']['Custom.Priority'] === 2);
$check($approved[0]['fields']['Custom.Boolean'] === false);
$check($approved[0]['correlation'] !== $approved[1]['correlation']);
$check($approved[0]['fields']['System.Tags'] === $approved[0]['correlation']);
$check($approved[0]['fields']['System.Description'] === $row['System.Description']);
foreach ([[], [0 => $row, 2 => $row], ['bad'], array_fill(0, 52, $row)] as $rows) {
    $reject(static fn() => WorkItemDraft::approve($catalog, $rows));
}
foreach ([['System.Title' => ''], ['System.Title' => str_repeat('x', 256)], ['System.Title' => []],
    ['Unknown.Field' => 'x'], ['System.Id' => '123'], ['Custom.Estimate' => 'nan'], ['Custom.Priority' => '9'],
    ['Custom.Boolean' => 'maybe'], ['Custom.Required' => ''], ['System.Tags' => 'DBRIDGE-' . str_repeat('0', 32)]] as $change) {
    $reject(static fn() => WorkItemDraft::approve($catalog, [array_replace($row, $change)]));
}
$disabled = $catalog;
$disabled['selected_types']['Task']['fields'][1]['writable'] = false;
$reject(static fn() => WorkItemDraft::approve($disabled, [$row, $row]));
$missing = $catalog;
unset($missing['selected_types']['User Story']);
$reject(static fn() => WorkItemDraft::approve($missing, [$row]));
$derived = $catalog;
foreach (['System.AreaId', 'System.IterationId'] as $reference) {
    $derived['selected_types']['User Story']['fields'][] = ['reference' => $reference, 'type' => 'integer',
        'writable' => true, 'required' => true, 'default_value' => null, 'allowed_values' => []];
}
$check(count(WorkItemDraft::approve($derived, [$row])) === 1);
$reject(static fn() => WorkItemDraft::approve($derived, [$row + ['System.AreaId' => '1']]));
foreach ([['picklistString', ['Approved', 'Other'], 'Approved', 'Approved'],
    ['picklistInteger', ['1', '2', '3'], '2', 2], ['integer', ['1', '2'], '2', 2],
    ['picklistDouble', [1, '1.5', 2], '2', 2.0], ['double', ['1.5'], '1.5', 1.5],
    ['boolean', ['true', 'false'], 'false', false]] as [$type, $values, $raw, $expected]) {
    $custom = $catalog;
    $custom['selected_types']['User Story']['fields'][] = ['reference' => 'Custom.Choice', 'type' => $type,
        'writable' => true, 'required' => false, 'default_value' => null, 'allowed_values' => $values];
    $result = WorkItemDraft::approve($custom, [$row + ['Custom.Choice' => $raw]]);
    $check($result[0]['fields']['Custom.Choice'] === $expected);
    $reject(static fn() => WorkItemDraft::approve($custom, [$row + ['Custom.Choice' => 'Unlisted']]));
}
$tasks = WorkItemDraft::approveTasks($catalog, [$row, $row]);
$check(count($tasks) === 2 && $tasks[0]['type'] === 'Task' && $tasks[1]['type'] === 'Task');
$check($tasks[0]['correlation'] !== $tasks[1]['correlation']);
$check($tasks[0]['fields']['Custom.Estimate'] === 1.5 && $tasks[0]['fields']['Custom.Boolean'] === false);
$check($tasks[0]['fields']['System.Description'] === $row['System.Description'] && !isset($tasks[0]['fields']['System.TeamProject']));
$check(count(WorkItemDraft::approveTasks($catalog, array_fill(0, 50, $row))) === 50);
$reject(static fn() => WorkItemDraft::approveTasks($catalog, array_fill(0, 51, $row)));
$reject(static fn() => WorkItemDraft::approveTasks($catalog, []));
$reject(static fn() => WorkItemDraft::approveTasks($disabled, [$row]));
$reject(static fn() => WorkItemDraft::approveTasks($catalog, [array_replace($row, ['System.Id' => '2338'])]));
$childOnly = $catalog;
unset($childOnly['selected_types']['User Story']);
$check(WorkItemDraft::approveTasks($childOnly, [$row])[0]['type'] === 'Task');

foreach (['', '   ', "\t\r\n", '<p><br></p>', '<p>&nbsp;</p>', "\u{200B}", "\u{FEFF}", "\xff"] as $empty) {
    $invalid = array_replace($row, ['System.Description' => $empty]);
    $reject(static fn() => WorkItemDraft::approve($catalog, [$invalid, $row]));
    $reject(static fn() => WorkItemDraft::approve($catalog, [$row, $invalid]));
    $reject(static fn() => WorkItemDraft::approveTasks($catalog, [$invalid]));
}
$missingDescription = $row;
unset($missingDescription['System.Description']);
$reject(static fn() => WorkItemDraft::approve($catalog, [$missingDescription]));
$reject(static fn() => WorkItemDraft::approveTasks($catalog, [$missingDescription]));
$check(WorkItemDraft::approveTasks($catalog, [array_replace($row, ['System.Description' => '<p>Reviewed QA text</p>'])])[0]['fields']['System.Description'] === '<p>Reviewed QA text</p>');
echo "PASS: $checks explicit draft/metadata/privacy checks (offline).\n";
