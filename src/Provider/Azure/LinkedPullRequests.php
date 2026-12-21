<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use Closure;
use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use RuntimeException;

/** Bounded reads of PRs actually linked to the authorized story; no arbitrary PR selection. */
final readonly class LinkedPullRequests
{
    private string $projectId;
    private Closure $authorize;

    /** @param callable():void $authorize Fresh native ticket/association/connection authorization.
     * @param array<string,mixed> $limits
     */
    public function __construct(
        private Connection $connection,
        string $projectId,
        private string $projectName,
        private AuthenticationProviderInterface $authentication,
        callable $authorize,
        private JsonTransportInterface $transport = new SecureTransport(),
        private array $limits = [],
    ) {
        $this->projectId = DeliveryValue::guid($projectId);
        DeliveryValue::text($projectName);
        $this->authorize = Closure::fromCallable($authorize);
    }

    /** @return array{work_item_id:int,revision:int,pull_requests:list<array<string,mixed>>} */
    public function observe(int $workItemId, string $parentType): array
    {
        DeliveryValue::id($workItemId);
        DeliveryValue::text($parentType);
        $project = $this->get('https://dev.azure.com/' . rawurlencode($this->connection->organization)
            . '/_apis/projects/' . $this->projectId . '?api-version=7.1');
        if (DeliveryValue::guid($project['id'] ?? null) !== $this->projectId || ($project['name'] ?? null) !== $this->projectName) {
            throw new RuntimeException('Delivery project identity changed.');
        }
        $root = $this->root($workItemId, $parentType);
        $prs = [];
        $reader = new RepositoryReader($this->connection, $this->projectId, $this->authentication, $this->transport, $this->limits);
        foreach ($root['references'] as $reference) {
            ($this->authorize)();
            $prs[] = $reader->getPullRequest($reference['repository_id'], $reference['pull_request_id']);
            ($this->authorize)();
        }
        if ($this->root($workItemId, $parentType) !== $root) {
            throw new RuntimeException('Delivery links changed during the observation.');
        }
        ($this->authorize)();
        return ['work_item_id' => $workItemId, 'revision' => $root['revision'], 'pull_requests' => $prs];
    }

    /** @return array{revision:int,references:list<array{repository_id:string,pull_request_id:int}>} */
    private function root(int $id, string $parentType): array
    {
        $data = $this->get($this->connection->workItemUrl($id) . '?$expand=relations&api-version=7.1');
        if (
            ($data['id'] ?? null) !== $id || ($data['fields']['System.TeamProject'] ?? null) !== $this->projectName
            || ($data['fields']['System.WorkItemType'] ?? null) !== $parentType
            || (array_key_exists('relations', $data) && !is_array($data['relations']))
        ) {
            throw new RuntimeException('Delivery story scope mismatch.');
        }
        $references = (new ArtifactRelations($this->projectId))->pullRequests($data['relations'] ?? []);
        if (count($references) > 8) {
            throw new RuntimeException('Linked pull requests exceed the interactive observation budget.');
        }
        return ['revision' => DeliveryValue::id($data['rev'] ?? null), 'references' => $references];
    }

    /** @return array<string,mixed> */
    private function get(string $url): array
    {
        ($this->authorize)();
        $data = $this->transport->json($url, $this->authentication->authorizationHeader(), limits: $this->limits);
        ($this->authorize)();
        return $data;
    }
}
