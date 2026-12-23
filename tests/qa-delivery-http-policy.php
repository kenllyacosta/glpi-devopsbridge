<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';
require __DIR__ . '/qa-delivery-http.php';
final class QaForbiddenAuthentication implements GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface
{
    public function authorizationHeader(): string { throw new LogicException('Network/authentication must not be reached.'); }
}
$client = new QaDeliveryHttp(new QaForbiddenAuthentication());
$checks = 0;
foreach ([['DELETE', 'build/definitions/1?api-version=7.1'], ['PATCH', 'build/definitions/1?api-version=7.1'],
    ['GET', 'https://attacker.invalid/'], ['GET', '../private?api-version=7.1'],
    ['GET', 'pipelines/1/runs/2?api-version=7.0'], ['GET', 'pipelines/0/runs/2?api-version=7.1'],
    ['GET', 'pipelines/1/runs/2?api-version=7.1#fragment'], ['GET', "pipelines/1/runs/2?x=bad\nvalue&api-version=7.1"],
    ['POST', 'git/repositories?api-version=7.1'],
    ['POST', 'git/repositories/11111111-1111-4111-8111-111111111111/pushes?api-version=7.1']] as [$method, $path]) {
    try { $client->call($method, $path); } catch (RuntimeException) { ++$checks; continue; }
    throw new RuntimeException('Unsafe QA request accepted.');
}
foreach (['Kenlly', 'Other Person', 'Kenlly Acosta?extra=1', 'https://attacker.invalid'] as $name) {
    try { $client->call('GET', $name, identity: true); } catch (RuntimeException) { ++$checks; continue; }
    throw new RuntimeException('Broader identity request accepted.');
}
$validRef = [['name' => QaApprovedBranch::BRANCH, 'oldObjectId' => str_repeat('0', 40), 'newObjectId' => str_repeat('a', 40)]];
QaApprovedBranch::check('git/repositories/' . QaApprovedBranch::REPOSITORY . '/refs?api-version=7.1', $validRef); ++$checks;
$badRef = $validRef; $badRef[0]['name'] = 'refs/heads/main';
$rejected = false;
try { QaApprovedBranch::check('git/repositories/' . QaApprovedBranch::REPOSITORY . '/refs?api-version=7.1', $badRef); }
catch (RuntimeException) { $rejected = true; }
if (!$rejected) throw new RuntimeException('Main mutation accepted.');
++ $checks;
$yaml = file_get_contents(__DIR__ . '/fixtures/azure-pipelines-qa.yml');
$validPush = ['refUpdates' => [['name' => QaApprovedBranch::BRANCH, 'oldObjectId' => str_repeat('a', 40)]],
    'commits' => [['comment' => 'Synthetic QA', 'changes' => [['changeType' => 'add', 'item' => ['path' => QaApprovedBranch::PATH],
        'newContent' => ['content' => $yaml, 'contentType' => 'rawtext']]]]]];
QaApprovedBranch::check('git/repositories/' . QaApprovedBranch::REPOSITORY . '/pushes?api-version=7.1', $validPush); ++$checks;
foreach (['main', 'path', 'content', 'extra-change'] as $kind) {
    $bad = $validPush;
    if ($kind === 'main') $bad['refUpdates'][0]['name'] = 'refs/heads/main';
    if ($kind === 'path') $bad['commits'][0]['changes'][0]['item']['path'] = '/other.yml';
    if ($kind === 'content') $bad['commits'][0]['changes'][0]['newContent']['content'] .= "\n# altered";
    if ($kind === 'extra-change') $bad['commits'][0]['changes'][] = $bad['commits'][0]['changes'][0];
    try { QaApprovedBranch::check('git/repositories/' . QaApprovedBranch::REPOSITORY . '/pushes?api-version=7.1', $bad); }
    catch (RuntimeException) { ++$checks; continue; }
    throw new RuntimeException('Unapproved source mutation accepted.');
}
echo "PASS: $checks operator QA endpoint, exact branch/YAML and identity boundary checks; zero network calls.\n";
