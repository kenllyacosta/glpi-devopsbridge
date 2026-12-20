<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Configuration\HttpSettings;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemPreview;

$count = 0;
function check(bool $condition, string $label): void
{
    global $count;
    if (!$condition) {
        throw new RuntimeException($label);
    }
    ++$count;
}

function rejects(callable $operation, string $label): void
{
    try {
        $operation();
    } catch (InvalidArgumentException) {
        check(true, $label);
        return;
    }
    check(false, $label);
}

$connection = new Connection('sandbox-org', 'Demo Project');
check($connection->projectUrl() === 'https://dev.azure.com/sandbox-org/Demo%20Project', 'Encode project');
foreach (['http://localhost', '../org', 'user@host', "org\r\nX: y", ''] as $organization) {
    rejects(fn () => new Connection($organization, 'demo'), 'Reject destination injection');
}
foreach (['..', '../project', 'project\\path', "test\n", ''] as $project) {
    rejects(fn () => new Connection('org', $project), 'Reject path injection');
}
rejects(fn () => $connection->workItemUrl(0), 'Reject invalid parent');
$preview = new WorkItemPreview($connection);
$fields = ['System.Title' => '[GLPI #1234] Example', 'System.Description' => 'Approved synthetic content'];
$allowed = array_keys($fields);
$story = $preview->preview($fields, $allowed);
check(count($story) === 2, 'Story has no fabricated fields or relations');
$task = $preview->preview(['System.Title' => 'QA'], $allowed, 42);
check($task[1]['value']['rel'] === 'System.LinkTypes.Hierarchy-Reverse', 'Real hierarchy');
check($task[1]['value']['url'] === 'https://dev.azure.com/sandbox-org/_apis/wit/workItems/42', 'Explicit parent');
check($task === $preview->preview(['System.Title' => 'QA'], $allowed, 42), 'Deterministic preview');
rejects(fn () => $preview->preview(['System.Title' => ' '], $allowed), 'Empty title');
rejects(fn () => $preview->preview(['System.Title' => str_repeat('x', 256)], $allowed), 'Title length');
rejects(fn () => $preview->preview(['System.Title' => 'x', 'Custom.Unknown' => 'x'], $allowed), 'Unknown field');
rejects(fn () => $preview->preview(['System.Title' => 'x', 'System/Injected' => 'x'], ['System.Title', 'System/Injected']), 'JSON pointer injection');
rejects(fn () => $preview->preview(['System.Title' => ['nested']], $allowed), 'Invalid value');
rejects(fn () => new EnvironmentToken('entra', "token\r\nX: y"), 'Header injection');
rejects(fn () => new EnvironmentToken('unknown', 'synthetic'), 'Unknown auth');
rejects(fn () => new EnvironmentToken('entra', ''), 'Empty credential');
$auth = new EnvironmentToken('entra', 'synthetic');
check($auth->authorizationHeader() === 'Bearer synthetic', 'Entra bearer');
check((new EnvironmentToken('pat', 'synthetic'))->authorizationHeader() === 'Basic ' . base64_encode(':synthetic'), 'PAT basic');
check($auth->__debugInfo()['token'] === '[REDACTED]', 'Redacted debug');
check(HttpSettings::validate([]) === HttpSettings::DEFAULTS, 'Safe HTTP defaults');
check(HttpSettings::validate(['connect_timeout' => '15', 'request_timeout' => '60'])['connect_timeout'] === 15, 'Native form strings');
check(!array_key_exists('token', HttpSettings::validate(['token' => 'synthetic'])), 'No mass assignment or secret persistence');
foreach ([-1, 0, 31, '1e1', '10.0', ['10'], true, '99999999999999'] as $invalid) {
    rejects(fn () => HttpSettings::validate(['connect_timeout' => $invalid]), 'Invalid HTTP limit');
}
rejects(fn () => HttpSettings::validate(['connect_timeout' => 30, 'request_timeout' => 5]), 'Inconsistent timeouts');
rejects(fn () => HttpSettings::validate(['response_limit_kib' => 4097]), 'Response limit');
echo "PASS: $count checks (offline; no live GLPI/Azure integration).\n";
