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
echo "PASS: $checks operator QA endpoint, identity and no-repository-write boundary checks; zero network calls.\n";
