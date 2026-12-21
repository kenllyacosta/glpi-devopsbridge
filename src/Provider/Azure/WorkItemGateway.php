<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use Closure;
use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\WorkItemGatewayInterface;
use GlpiPlugin\Devopsbridge\Contract\WorkItemTransportInterface;
use GlpiPlugin\Devopsbridge\Contract\RemoteOperationException;
use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use InvalidArgumentException;
use RuntimeException;

final class WorkItemGateway implements WorkItemGatewayInterface
{
    private bool $projectVerified = false;

    /** Connection must use the discovered canonical project GUID, never a mutable name.
     * @param array<string, mixed> $limits
     * @param null|Closure(string, array<string, scalar>): void $fieldGuard
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly string $projectName,
        private readonly AuthenticationProviderInterface $authentication,
        private readonly WorkItemTransportInterface $transport = new SecureTransport(),
        private readonly array $limits = [],
        private readonly ?Closure $fieldGuard = null,
    ) {
        if (!preg_match('/\A[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}\z/', $connection->project)) {
            throw new InvalidArgumentException('A canonical project GUID is required before remote writes.');
        }
        new Connection($connection->organization, $projectName);
    }

    public function validate(string $type, array $fields, string $correlation, ?int $parentId = null): void
    {
        if ($this->fieldGuard !== null) {
            ($this->fieldGuard)($type, $fields);
        }
        $url = $this->createUrl($type, true);
        $document = $this->document($fields, $correlation, $parentId);
        $this->verifyProject();
        $response = $this->postPatch(
            $url,
            $document,
        );
        $actual = $this->responseFields($response);
        if (
            ($actual['System.WorkItemType'] ?? null) !== $type || !is_string($actual['System.Title'] ?? null)
            || trim($actual['System.Title']) === ''
        ) {
            throw new RuntimeException('Remote validation returned an unexpected work item.');
        }
    }

    public function create(string $type, array $fields, string $correlation, ?int $parentId = null): CreatedWorkItem
    {
        if ($this->fieldGuard !== null) {
            ($this->fieldGuard)($type, $fields);
        }
        $url = $this->createUrl($type, false);
        $document = $this->document($fields, $correlation, $parentId);
        $this->verifyProject();
        $response = $this->postPatch(
            $url,
            $document,
        );
        if (!is_int($response['id'] ?? null)) {
            throw new RuntimeException('Create response has no trustworthy remote ID. Reconciliation is required.');
        }
        // Persist a known ID even when revision/fields require a subsequent read.
        return new CreatedWorkItem($response['id'], is_int($response['rev'] ?? null) ? $response['rev'] : 0);
    }

    public function get(int $id): RemoteWorkItem
    {
        return $this->read($id, false);
    }

    /** Existing creation/link reads do not acquire child traversal semantics. */
    public function getObserved(int $id): RemoteWorkItem
    {
        return $this->read($id, true);
    }

    private function read(int $id, bool $children): RemoteWorkItem
    {
        new CreatedWorkItem($id);
        $this->verifyProject();
        $response = $this->transport->json(
            $this->connection->workItemUrl($id) . '?$expand=relations&api-version=7.1',
            $this->authentication->authorizationHeader(),
            limits: $this->limits,
        );
        return $this->readResponse($response, $id, $children);
    }

    /** @param list<int> $ids
     * @return list<RemoteWorkItem>
     */
    public function getMany(array $ids): array
    {
        if (count($ids) > 200 || count(array_unique($ids, SORT_REGULAR)) !== count($ids)) {
            throw new InvalidArgumentException('Invalid observation batch.');
        }
        foreach ($ids as $id) {
            if ($id < 1 || $id > 2147483647) {
                throw new InvalidArgumentException('Invalid observation Work Item ID.');
            }
        }
        if ($ids === []) {
            return [];
        }
        $this->verifyProject();
        // Azure rejects fields + expand together (verified sandbox HTTP 400). Bound the
        // response and let the observation capability discard all non-allowlisted fields.
        $response = $this->transport->json(
            $this->connection->projectUrl() . '/_apis/wit/workitems?ids=' . implode(',', $ids)
                . '&$expand=relations&errorPolicy=Fail&api-version=7.1',
            $this->authentication->authorizationHeader(),
            limits: $this->limits,
        );
        $values = $response['value'] ?? null;
        if (
            !is_array($values) || !array_is_list($values) || count($values) !== count($ids)
            || ($response['count'] ?? null) !== count($ids)
        ) {
            throw new RuntimeException('Incomplete observation batch.');
        }
        $found = [];
        foreach ($values as $value) {
            $id = is_array($value) ? ($value['id'] ?? null) : null;
            if (!is_int($id) || !in_array($id, $ids, true) || isset($found[$id])) {
                throw new RuntimeException('Unexpected or duplicated observation Work Item.');
            }
            $found[$id] = $this->readResponse($value, $id, true);
        }
        return array_map(static fn(int $id): RemoteWorkItem => $found[$id], $ids);
    }

    /** @param array<string, mixed> $response */
    private function readResponse(array $response, int $id, bool $includeChildren): RemoteWorkItem
    {
        if (($response['id'] ?? null) !== $id || !is_int($response['rev'] ?? null)) {
            throw new RuntimeException('Unexpected work item read response.');
        }
        $fields = $this->responseFields($response);
        $type = $fields['System.WorkItemType'] ?? null;
        if (!is_string($type) || $type === '') {
            throw new RuntimeException('Missing work item type.');
        }
        $relations = $response['relations'] ?? [];
        if (!is_array($relations) || !array_is_list($relations) || count($relations) > 1024) {
            throw new RuntimeException('Invalid work item relations.');
        }
        $parents = [];
        $children = [];
        foreach ($relations as $relation) {
            if (!is_array($relation) || !is_string($relation['rel'] ?? null)) {
                throw new RuntimeException('Invalid work item relation.');
            }
            if ($relation['rel'] === 'System.LinkTypes.Hierarchy-Reverse') {
                $parents[] = $this->parentId($relation['url'] ?? null);
            } elseif ($includeChildren && $relation['rel'] === 'System.LinkTypes.Hierarchy-Forward') {
                $children[] = $this->parentId($relation['url'] ?? null);
            }
        }
        return new RemoteWorkItem(
            $id,
            $response['rev'],
            $type,
            $fields,
            $parents,
            Correlation::extract($fields),
            is_string($fields['System.State'] ?? null) ? $fields['System.State'] : '',
            $children
        );
    }

    public function findCorrelation(string $correlation): array
    {
        Correlation::validate($correlation);
        $this->verifyProject();
        $response = $this->transport->postQuery(
            $this->connection->projectUrl() . '/_apis/wit/wiql?$top=3&api-version=7.1',
            ['query' => "SELECT [System.Id] FROM WorkItems WHERE [System.TeamProject] = @project"
                . " AND [System.Tags] CONTAINS '$correlation'"],
            $this->authentication->authorizationHeader(),
            $this->limits,
        );
        $items = $response['workItems'] ?? null;
        if (!is_array($items) || !array_is_list($items) || count($items) > 3) {
            throw new RuntimeException('Unexpected reconciliation query response.');
        }
        $ids = [];
        foreach ($items as $item) {
            if (!is_array($item) || !is_int($item['id'] ?? null)) {
                throw new RuntimeException('Invalid reconciliation candidate.');
            }
            new CreatedWorkItem($item['id']);
            $ids[] = $item['id'];
        }
        return $ids;
    }

    /** @param array<string, scalar> $fields
     * @return list<array<string, mixed>>
     */
    private function document(array $fields, string $correlation, ?int $parentId): array
    {
        \GlpiPlugin\Devopsbridge\Work\WorkItemFields::requireDescription($fields);
        $forbiddenFields = \GlpiPlugin\Devopsbridge\Work\WorkItemFields::SERVER_CONTROLLED;
        foreach ($forbiddenFields as $forbidden) {
            if (array_key_exists($forbidden, $fields)) {
                throw new InvalidArgumentException('A server-controlled field cannot be included in a create payload.');
            }
        }
        $fields = Correlation::apply($fields, $correlation);
        return (new WorkItemPreview($this->connection))->preview($fields, array_keys($fields), $parentId);
    }

    /** @param list<array<string, mixed>> $document
     * @return array<string, mixed>
     */
    private function postPatch(string $url, array $document): array
    {
        try {
            return $this->transport->postJsonPatch($url, $document, $this->authentication->authorizationHeader(), $this->limits);
        } catch (RemoteRequestException $error) {
            throw new RemoteOperationException('http_' . $error->httpStatus, $error->definitelyRejected(), $error->retryAfter);
        }
    }

    private function createUrl(string $type, bool $validateOnly): string
    {
        if (
            trim($type) === '' || strlen($type) > 128 || preg_match('/[\x00-\x1f\x7f\/\\\\]/', $type)
            || in_array($type, ['.', '..'], true)
        ) {
            throw new InvalidArgumentException('Invalid work item type.');
        }
        return $this->connection->projectUrl() . '/_apis/wit/workitems/$' . rawurlencode($type)
            . '?validateOnly=' . ($validateOnly ? 'true' : 'false') . '&bypassRules=false&api-version=7.1';
    }

    private function verifyProject(): void
    {
        if ($this->projectVerified) {
            return;
        }
        $project = (new ReadOnlyClient($this->connection, $this->authentication, $this->limits, $this->transport))->testConnection();
        if (strcasecmp($project['id'], $this->connection->project) !== 0 || $project['name'] !== $this->projectName) {
            throw new RuntimeException('The approved project identity changed. Reimport metadata.');
        }
        $this->projectVerified = true;
    }

    /** @param array<string, mixed> $response
     * @return array<string, mixed>
     */
    private function responseFields(array $response): array
    {
        $fields = $response['fields'] ?? null;
        if (!is_array($fields) || array_is_list($fields) || ($fields['System.TeamProject'] ?? null) !== $this->projectName) {
            throw new RuntimeException('Remote work item belongs to an unexpected project.');
        }
        return $fields;
    }

    private function parentId(mixed $url): int
    {
        if (!is_string($url) || strlen($url) > 1024) {
            throw new RuntimeException('Invalid hierarchy URL.');
        }
        $parts = parse_url($url);
        if (
            !is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'dev.azure.com'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || isset($parts['query']) || isset($parts['fragment'])
            || !preg_match('~\A/([^/]+)/(?:([a-f0-9-]{36})/)?_apis/wit/workitems/([1-9][0-9]{0,9})\z~i', $parts['path'] ?? '', $match)
            || strcasecmp(rawurldecode($match[1]), $this->connection->organization) !== 0
            || ($match[2] !== '' && strcasecmp($match[2], $this->connection->project) !== 0)
        ) {
            throw new RuntimeException('Hierarchy relation is outside the approved connection.');
        }
        $id = (int) $match[3];
        new CreatedWorkItem($id);
        return $id;
    }
}
