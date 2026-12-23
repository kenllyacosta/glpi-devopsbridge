<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use GlpiPlugin\Devopsbridge\Contract\PipelineServiceInterface;
use RuntimeException;

/** GET-only run summary. Caller must freshly authorize the verified project GUID. */
final readonly class PipelineReader implements PipelineServiceInterface
{
    private string $projectId;

    /** @param array<string,mixed> $limits */
    public function __construct(
        private Connection $connection,
        string $projectId,
        private AuthenticationProviderInterface $authentication,
        private JsonTransportInterface $transport = new SecureTransport(),
        private array $limits = [],
    ) {
        $this->projectId = DeliveryValue::guid($projectId);
    }

    /** @return array{id:int,pipeline_id:int,name:string,state:string,result:?string,created_at:string,finished_at:?string,api_url:string} */
    public function getRun(int $pipelineId, int $runId): array
    {
        DeliveryValue::id($pipelineId);
        DeliveryValue::id($runId);
        $url = 'https://dev.azure.com/' . rawurlencode($this->connection->organization) . '/' . $this->projectId
            . '/_apis/pipelines/' . $pipelineId . '/runs/' . $runId . '?api-version=7.1';
        $data = $this->transport->json($url, $this->authentication->authorizationHeader(), limits: $this->limits);
        if (($data['id'] ?? null) !== $runId || ($data['pipeline']['id'] ?? null) !== $pipelineId) {
            throw new RuntimeException('Pipeline run scope mismatch.');
        }
        $state = DeliveryValue::enumeration($data['state'] ?? null, ['unknown', 'inProgress', 'canceling', 'completed']);
        $result = isset($data['result'])
            ? DeliveryValue::enumeration($data['result'], ['unknown', 'succeeded', 'failed', 'canceled']) : null;
        $created = DeliveryValue::date($data['createdDate'] ?? null);
        $finished = isset($data['finishedDate']) ? DeliveryValue::date($data['finishedDate']) : null;
        if (
            ($finished !== null && $finished < $created)
            || ($state !== 'completed' && (($result !== null && $result !== 'unknown') || $finished !== null))
            || ($state === 'completed' && ($finished === null || $result === null || $result === 'unknown'))
        ) {
            throw new RuntimeException('Inconsistent pipeline run state.');
        }
        return ['id' => $runId, 'pipeline_id' => $pipelineId, 'name' => DeliveryValue::text($data['name'] ?? null),
            'state' => $state, 'result' => $result, 'created_at' => $created, 'finished_at' => $finished, 'api_url' => $url];
    }
}
