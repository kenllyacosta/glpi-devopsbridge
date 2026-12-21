<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use GlpiPlugin\Devopsbridge\Contract\RepositoryServiceInterface;
use RuntimeException;

/** GET-only PR summary; no identities, comments, source contents or provider links. */
final readonly class RepositoryReader implements RepositoryServiceInterface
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

    /** @return array{id:int,repository_id:string,project_id:string,title:string,status:string,is_draft:bool,api_url:string} */
    public function getPullRequest(string $repositoryId, int $pullRequestId): array
    {
        $repositoryId = DeliveryValue::guid($repositoryId);
        DeliveryValue::id($pullRequestId);
        $url = 'https://dev.azure.com/' . rawurlencode($this->connection->organization) . '/' . $this->projectId
            . '/_apis/git/repositories/' . $repositoryId . '/pullrequests/' . $pullRequestId . '?api-version=7.1';
        $data = $this->transport->json($url, $this->authentication->authorizationHeader(), limits: $this->limits);
        if (
            ($data['pullRequestId'] ?? null) !== $pullRequestId
            || DeliveryValue::guid($data['repository']['id'] ?? null) !== $repositoryId
            || DeliveryValue::guid($data['repository']['project']['id'] ?? null) !== $this->projectId
            || !is_bool($data['isDraft'] ?? null)
        ) {
            throw new RuntimeException('Pull request scope mismatch.');
        }
        return ['id' => $pullRequestId, 'repository_id' => $repositoryId, 'project_id' => $this->projectId,
            'title' => DeliveryValue::text($data['title'] ?? null),
            'status' => DeliveryValue::enumeration($data['status'] ?? null, ['notSet', 'active', 'abandoned', 'completed']),
            'is_draft' => $data['isDraft'], 'api_url' => $url];
    }
}
