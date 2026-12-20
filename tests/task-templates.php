<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Templates\TaskTemplate;
use GlpiPlugin\Devopsbridge\Templates\TemplateExamples;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException('Task template policy failed');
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
$guid = '11111111-1111-4111-8111-111111111111';
$tasks = [['System.Title' => 'Approved analysis', 'System.Description' => 'Literal reviewed content']];
$template = new TaskTemplate(0, 8, $guid, 'Task', 0, 0, true, $tasks);
$check($template->matches(0, 8, $guid, 'Task', 7, 2));
foreach ([[1, 8, $guid, 'Task', 7, 2], [0, 9, $guid, 'Task', 7, 2],
    [0, 8, '22222222-2222-4222-8222-222222222222', 'Task', 7, 2], [0, 8, $guid, 'Custom Task', 7, 2]] as $scope) {
    $check(!$template->matches(...$scope));
}
$specific = new TaskTemplate(0, 8, $guid, 'Task', 7, 2, true, $tasks);
$check($specific->matches(0, 8, $guid, 'Task', 7, 2));
$check(!$specific->matches(0, 8, $guid, 'Task', 8, 2));
$check(!$specific->matches(0, 8, $guid, 'Task', 7, 1));
$inactive = new TaskTemplate(0, 8, $guid, 'Task', 0, 0, false, $tasks);
$check(!$inactive->matches(0, 8, $guid, 'Task', 7, 2));
$draft = [['System.Title' => 'Human-authored parent', 'System.Description' => 'Untouched'], ['System.Title' => 'Existing child']];
$appended = $template->appendTo($draft);
$check(count($appended) === 3 && $appended[0] === $draft[0] && $appended[1] === $draft[1]);
$check($appended[2] === $tasks[0] && count($draft) === 2);
$reject(static fn() => $template->appendTo([]));
$reject(static fn() => $template->appendTo(array_fill(0, 51, ['System.Title' => 'Existing'])));
$check($template->appendTasksTo([]) === $tasks);
$check($template->appendTasksTo([['System.Title' => 'Existing child']])[0]['System.Title'] === 'Existing child');
$check(count($template->appendTasksTo(array_fill(0, 49, ['System.Title' => 'Existing']))) === 50);
$reject(static fn() => $template->appendTasksTo(array_fill(0, 50, ['System.Title' => 'Existing'])));
foreach ([[], ['bad'], [1 => $tasks[0]], array_fill(0, 51, $tasks[0]),
    [['System.Title' => '']], [['System.Title' => str_repeat('x', 256)]], [['System.Title' => []]],
    [['System.Title' => 'Synthetic', 'System.Id' => '42']], [['System.Title' => 'Synthetic', 'System.AreaId' => '1']],
    [['System.Title' => 'Synthetic', 'Custom.Invalid/Path' => 'x']],
    [['System.Title' => 'Synthetic', 'System.Description' => str_repeat('x', 32769)]]] as $invalid) {
    $reject(static fn() => new TaskTemplate(0, 8, $guid, 'Task', 0, 0, true, $invalid));
}
$literal = new TaskTemplate(0, 8, $guid, 'Task', 0, 0, true, [['System.Title' => '{{ ticket.secret }}']]);
$check($literal->appendTo([['System.Title' => 'Parent']])[1]['System.Title'] === '{{ ticket.secret }}');
$check(!str_contains(json_encode($template->__debugInfo()), 'Literal reviewed content'));
$examples = TemplateExamples::all();
$check(count($examples) === 6);
foreach ($examples as $example) {
    $sample = new TaskTemplate(0, 8, $guid, 'Task', 0, 0, true, $example['tasks']);
    $check(count($sample->tasks) > 0 && count($sample->tasks) <= 50);
    foreach ($sample->tasks as $task) {
        $check(array_keys($task) === ['System.Title']);
    }
}
echo "PASS: $checks literal task-template/scope/privacy checks (offline).\n";
