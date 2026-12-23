<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use Closure;
use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use RuntimeException;

/** Discloses a run only after Azure confirms its association with the authorized story. */
final readonly class LinkedPipelineRun
{
    private string $projectId;
    private Closure $authorize;

    /** @param callable():void $authorize Fresh native ticket and connection authorization.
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

    /** @return array{work_item_id:int,revision:int,run:array<string,mixed>} */
    public function observe(int $workItemId, string $parentType, int $pipelineId, int $runId): array
    {
        DeliveryValue::id($workItemId);
        DeliveryValue::id($pipelineId);
        DeliveryValue::id($runId);
        DeliveryValue::text($parentType);
        $project = $this->get('https://dev.azure.com/' . rawurlencode($this->connection->organization)
            . '/_apis/projects/' . $this->projectId . '?api-version=7.1');
        if (DeliveryValue::guid($project['id'] ?? null) !== $this->projectId || ($project['name'] ?? null) !== $this->projectName) {
            throw new RuntimeException('Delivery project identity changed.');
        }
        $revision = $this->root($workItemId, $parentType);
        $references = $this->references($runId, $workItemId);
        ($this->authorize)();
        $run = (new PipelineReader($this->connection, $this->projectId, $this->authentication, $this->transport, $this->limits))
            ->getRun($pipelineId, $runId);
        ($this->authorize)();
        if ($this->references($runId, $workItemId) !== $references || $this->root($workItemId, $parentType) !== $revision) {
            throw new RuntimeException('Pipeline association changed during the observation.');
        }
        // Construct the web destination locally; never follow provider-supplied URLs.
        unset($run['api_url']);
        $run['web_url'] = 'https://dev.azure.com/' . rawurlencode($this->connection->organization) . '/' . $this->projectId
            . '/_build/results?buildId=' . $runId;
        ($this->authorize)();
        return ['work_item_id' => $workItemId, 'revision' => $revision, 'run' => $run];
    }

    private function root(int $id, string $parentType): int
    {
        $data = $this->get($this->connection->workItemUrl($id) . '?api-version=7.1');
        if (
            ($data['id'] ?? null) !== $id || ($data['fields']['System.TeamProject'] ?? null) !== $this->projectName
            || ($data['fields']['System.WorkItemType'] ?? null) !== $parentType
        ) {
            throw new RuntimeException('Pipeline story scope mismatch.');
        }
        return DeliveryValue::id($data['rev'] ?? null);
    }

    /** @return list<int> */
    private function references(int $runId, int $rootId): array
    {
        $data = $this->get('https://dev.azure.com/' . rawurlencode($this->connection->organization) . '/' . $this->projectId
            . '/_apis/build/builds/' . $runId . '/workitems?$top=201&api-version=7.1');
        $values = $data['value'] ?? null;
        if (!is_array($values) || !array_is_list($values) || count($values) > 200 || ($data['count'] ?? null) !== count($values)) {
            throw new RuntimeException('Pipeline association budget or schema mismatch.');
        }
        $ids = [];
        foreach ($values as $value) {
            $id = is_array($value) ? ($value['id'] ?? null) : null;
            if (!is_string($id) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $id)) {
                throw new RuntimeException('Invalid pipeline work item reference.');
            }
            $id = DeliveryValue::id((int) $id);
            if (isset($ids[$id])) {
                throw new RuntimeException('Duplicate pipeline work item reference.');
            }
            $ids[$id] = $id;
        }
        if (!isset($ids[$rootId])) {
            throw new RuntimeException('Pipeline run is not associated with the authorized story.');
        }
        sort($ids, SORT_NUMERIC);
        return $ids;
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
