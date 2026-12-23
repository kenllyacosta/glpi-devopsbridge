<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Work\FieldValidationException;
use GlpiPlugin\Devopsbridge\Work\OperationProgress;
use GlpiPlugin\Devopsbridge\Work\WorkItemDraft;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) throw new RuntimeException('Ticket flow invariant failed');
};
$nodes = [['sequence' => 0, 'state' => 'completed'], ['sequence' => 1, 'state' => 'ready']];
$progress = OperationProgress::summarize($nodes);
$check($progress['total'] === 2 && $progress['completed'] === 1 && $progress['percent'] === 50 && !$progress['finished']);
$progress = OperationProgress::summarize($nodes, true);
$check($progress['total'] === 1 && $progress['completed'] === 0 && $progress['percent'] === 0);
$nodes[1]['state'] = 'uncertain';
$check(OperationProgress::summarize($nodes)['uncertain']);
$nodes[1]['state'] = 'blocked';
$check(OperationProgress::summarize($nodes)['blocked']);
$nodes[1]['state'] = 'completed';
$check(OperationProgress::summarize($nodes)['finished'] && OperationProgress::summarize($nodes)['percent'] === 100);
$check(!OperationProgress::summarize([])['finished']);
$definitions = [];
foreach (['System.Title' => 'string', 'System.Description' => 'html', 'System.Tags' => 'string',
    'System.State' => 'string', 'Custom.Required' => 'string', 'Custom.Estimate' => 'double', 'Custom.Priority' => 'integer'] as $ref => $type) {
    $definitions[] = ['reference' => $ref, 'type' => $type, 'writable' => true, 'required' => $ref === 'Custom.Required',
        'default_value' => null, 'allowed_values' => $ref === 'Custom.Priority' ? [1, 2, 3] : []];
}
$catalog = ['parent_type' => 'User Story', 'child_type' => 'Task', 'selected_types' => [
    'User Story' => ['fields' => $definitions, 'states' => [['name' => 'New'], ['name' => 'Active']]],
    'Task' => ['fields' => $definitions, 'states' => [['name' => 'New'], ['name' => 'Active']]]]];
$row = ['System.Title' => 'Synthetic', 'System.Description' => '<p>Synthetic description</p>', 'Custom.Required' => 'Authored'];
$approved = WorkItemDraft::approve($catalog, [$row, $row]);
$check($approved[0]['fields']['System.State'] === 'New' && $approved[1]['fields']['System.State'] === 'New');
$check(WorkItemDraft::approve($catalog, [$row + ['System.State' => 'Active']])[0]['fields']['System.State'] === 'Active');
foreach ([['System.Title' => '', 'reference' => 'System.Title'], ['System.Description' => '', 'reference' => 'System.Description'],
    ['Custom.Required' => '', 'reference' => 'Custom.Required'], ['Custom.Estimate' => 'secret-value', 'reference' => 'Custom.Estimate'],
    ['Custom.Priority' => '9', 'reference' => 'Custom.Priority'], ['System.State' => 'Unknown', 'reference' => 'System.State']] as $change) {
    $reference = $change['reference']; unset($change['reference']);
    $error = null;
    try { WorkItemDraft::approve($catalog, [$row, array_replace($row, $change)]); }
    catch (FieldValidationException $caught) { $error = $caught; }
    $check($error !== null && $error->row === 1 && $error->reference === $reference);
    $check(!str_contains($error->getMessage(), 'secret-value'));
}
$catalog['selected_types']['User Story']['states'] = [['name' => 'To Do'], ['name' => 'Done']];
$error = null;
try { WorkItemDraft::approve($catalog, [$row]); } catch (FieldValidationException $caught) { $error = $caught; }
$check($error !== null && $error->reference === 'System.State');
$check(WorkItemDraft::approve($catalog, [$row + ['System.State' => 'To Do']])[0]['fields']['System.State'] === 'To Do');
echo "PASS: $checks flow progress, field validation and explicit process-state checks\n";
