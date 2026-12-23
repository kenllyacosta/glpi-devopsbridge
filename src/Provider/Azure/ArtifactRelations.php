<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use RuntimeException;

/** Native PR artifact references are identifiers, never HTTP request destinations. */
final readonly class ArtifactRelations
{
    private string $projectId;

    public function __construct(string $projectId)
    {
        $this->projectId = DeliveryValue::guid($projectId);
    }

    /** @param array<mixed> $relations
     * @return list<array{repository_id:string,pull_request_id:int}>
     */
    public function pullRequests(array $relations): array
    {
        if (!array_is_list($relations) || count($relations) > 1024) {
            throw new RuntimeException('Work item relation budget exceeded.');
        }
        $references = [];
        foreach ($relations as $relation) {
            if (!is_array($relation) || !is_string($relation['rel'] ?? null)) {
                throw new RuntimeException('Invalid work item relation.');
            }
            if ($relation['rel'] !== 'ArtifactLink') {
                continue;
            }
            $url = $relation['url'] ?? null;
            if (!is_string($url) || strlen($url) > 2048) {
                throw new RuntimeException('Invalid artifact reference.');
            }
            $prefix = 'vstfs:///Git/PullRequestId/';
            if (!str_starts_with($url, $prefix)) {
                continue;
            }
            // Azure supplies either literal or percent-encoded separators; never recursively decode.
            $reference = str_ireplace('%2f', '/', substr($url, strlen($prefix)));
            $parts = explode('/', $reference);
            if (count($parts) !== 3 || !preg_match('/\A[1-9][0-9]{0,9}\z/', $parts[2])) {
                throw new RuntimeException('Invalid pull request artifact reference.');
            }
            $project = DeliveryValue::guid($parts[0]);
            $repository = DeliveryValue::guid($parts[1]);
            $id = DeliveryValue::id((int) $parts[2]);
            if ($project !== $this->projectId) {
                throw new RuntimeException('Pull request artifact is outside the authorized project.');
            }
            $references[$repository . ':' . $id] = ['repository_id' => $repository, 'pull_request_id' => $id];
            if (count($references) > 64) {
                throw new RuntimeException('Pull request observation budget exceeded.');
            }
        }
        ksort($references);
        return array_values($references);
    }
}
