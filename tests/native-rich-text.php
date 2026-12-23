<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Read-only native HTML policy qualification; never fetches remote resources or changes records.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_DISPOSABLE_LAB') !== 'YES') exit(2);
$root = getenv('GLPI_ROOT');
if (!in_array($root, ['/var/www/devopsbridge-lab/glpi', '/var/www/glpi'], true)) exit(2);
$config = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/config' : $root . '/tests/config';
$files = $root === '/var/www/glpi' ? '/var/glpi/devopsbridge-qa/files' : $root . '/tests/files';
if (getenv('GLPI_CONFIG_DIR') !== $config || getenv('GLPI_VAR_DIR') !== $files) exit(2);
require $root . '/vendor/autoload.php';
global $kernel, $DB;
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
if (GLPI_VERSION !== '12.0.3' || !in_array($DB->dbdefault,
    ['devopsbridge_catalog_lifecycle', 'devopsbridge_ci', 'devopsbridge_container'], true)
    || getenv('DEVOPSBRIDGE_TEST_DATABASE') !== $DB->dbdefault) exit(2);

use GlpiPlugin\Devopsbridge\WorkItemHtml;
use GlpiPlugin\Devopsbridge\Work\WorkItemFields;

$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    ++$checks;
    if (!$ok) throw new RuntimeException('Native rich text policy invariant failed');
};
$reject = static function (callable $action) use ($check): void {
    try { $action(); } catch (InvalidArgumentException) { $check(true); return; }
    $check(false);
};
$check(realpath((new ReflectionClass(WorkItemHtml::class))->getFileName())
    === realpath(Plugin::getPhpDir('devopsbridge') . '/src/WorkItemHtml.php'));
$definition = [
    ['reference' => 'System.Description', 'type' => 'html', 'writable' => true],
    ['reference' => 'Custom.Plain', 'type' => 'plainText', 'writable' => true],
    ['reference' => 'Custom.ReadOnly', 'type' => 'html', 'writable' => false],
];
$catalog = ['selected_types' => ['User Story' => ['fields' => $definition], 'Task' => ['fields' => $definition]]];
foreach (['User Story', 'Task'] as $type) {
    $check(WorkItemHtml::references($catalog, $type) === ['System.Description']);
    $fields = ['System.Description' => '<p><strong>Reviewed text</strong></p><ul><li>Verified child</li></ul>',
        'Custom.Plain' => '<literal>', 'Custom.ReadOnly' => 'unchanged'];
    $safe = WorkItemHtml::normalize($catalog, $type, $fields);
    $check(str_contains($safe['System.Description'], '<strong>') && str_contains($safe['System.Description'], '<ul>'));
    $check($safe['Custom.Plain'] === '<literal>' && $safe['Custom.ReadOnly'] === 'unchanged');
    $check(WorkItemHtml::normalize($catalog, $type, $safe) === $safe);
    WorkItemHtml::assertCanonical($catalog, $type, $safe);
    $check(true);
    $reject(static fn() => WorkItemHtml::assertCanonical($catalog, $type, ['System.Description' => 'unreviewed plain input']));
    $reject(static fn() => WorkItemHtml::normalize($catalog, $type, ['System.Description' => false]));
}
foreach ([
    '<p onclick="bad()">Reviewed<img src="https://example.invalid/private.png" onerror="bad()"></p>',
    '<p style="background:url(https://example.invalid/private.png)" class="hidden">Reviewed</p>',
    '<p>Reviewed<script>bad()</script><iframe src="https://example.invalid/"></iframe><object data="file:///secret"></object></p>',
    '<p><a href="javascript:bad()">Reviewed</a><a href="data:text/html,bad">data</a><a href="/front/document.send.php?docid=1">private</a></p>',
    '<p><span data-user-id="1" contenteditable="false">Reviewed</span><svg onload="bad()"></svg></p>',
] as $html) {
    $safe = WorkItemHtml::sanitize($html);
    $check(preg_match('/<(?:script|iframe|img|object|svg|style)\b/i', $safe) !== 1);
    $check(preg_match('/\s(?:on[a-z]+|style|class|data-[a-z-]+|contenteditable)\s*=/i', $safe) !== 1);
    $check(!str_contains($safe, 'javascript:') && !str_contains($safe, 'data:text/html'));
    $check(WorkItemHtml::sanitize($safe) === $safe);
}
$safe = WorkItemHtml::sanitize('<p><em>Reviewed</em><a href="https://example.invalid/docs">Link</a></p>');
$check(str_contains($safe, '<em>') && str_contains($safe, 'href="https://example.invalid/docs"'));
$reject(static fn() => WorkItemHtml::sanitize(str_repeat('x', 32769)));
$reject(static fn() => WorkItemHtml::sanitize("\xff"));
$empty = WorkItemHtml::sanitize('<p><br>&nbsp;</p>');
$reject(static fn() => WorkItemFields::requireDescription(['System.Description' => $empty]));
$storyCatalog = ['selected_types' => ['User Story' => ['fields' => [
    ['reference' => 'System.Title', 'type' => 'string', 'writable' => true],
    ['reference' => 'System.Description', 'type' => 'html', 'writable' => true],
]]]];
$ticket = ['name' => 'Synthetic ticket title', 'content' => '<p><strong>Authored description</strong><img src="private.png"></p>',
    'private_followup' => 'Never included'];
$initial = GlpiPlugin\Devopsbridge\WorkItemForm::initialDraft([], false, $storyCatalog, 'User Story', $ticket);
$check($initial[0]['System.Title'] === $ticket['name']);
$check(str_contains($initial[0]['System.Description'], '<strong>Authored description</strong>'));
$check(!str_contains($initial[0]['System.Description'], 'private.png') && count($initial[0]) === 2);
$edited = [['System.Title' => 'Edited title', 'System.Description' => '']];
$check(GlpiPlugin\Devopsbridge\WorkItemForm::initialDraft($edited, false, $storyCatalog, 'User Story', $ticket) === $edited);
$check(GlpiPlugin\Devopsbridge\WorkItemForm::initialDraft([], true, $storyCatalog, 'User Story', $ticket) === [[]]);
$storyCatalog['selected_types']['User Story']['fields'][1]['writable'] = false;
$check(GlpiPlugin\Devopsbridge\WorkItemForm::initialDraft([], false, $storyCatalog, 'User Story', $ticket)
    === [['System.Title' => $ticket['name']]]);
$storyCatalog['selected_types']['User Story']['fields'][1]['writable'] = true;
$ticket['content'] = str_repeat('x', 32769);
$check(GlpiPlugin\Devopsbridge\WorkItemForm::initialDraft([], false, $storyCatalog, 'User Story', $ticket)[0]['System.Description'] === '');

echo "PASS: $checks native formatting/canonicality/XSS/media/privacy/default checks; installed candidate only; no HTTP or data writes.\n";
