<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use RuntimeException;

/** Bounded GET-only project routing facts; never follows provider-supplied URLs. */
final readonly class ProjectCatalog
{
    /** @param array<string, mixed> $limits */
    public function __construct(
        private Connection $connection,
        private AuthenticationProviderInterface $authentication,
        private JsonTransportInterface $transport = new SecureTransport(),
        private array $limits = [],
    ) {
    }

    /** @return array{teams:list<array{id:string,name:string}>,areas:list<array{id:int,identifier:string,path:string}>,iterations:list<array{id:int,identifier:string,path:string}>} */
    public function discover(string $projectId, string $projectName): array
    {
        $projectId = self::guid($projectId);
        self::segment($projectName);
        $organization = 'https://dev.azure.com/' . rawurlencode($this->connection->organization);
        $project = $organization . '/' . $projectId;
        $teams = [];
        for ($page = 0; $page < 11; ++$page) {
            $data = $this->get($organization . '/_apis/projects/' . $projectId
                . '/teams?$top=100&$skip=' . ($page * 100) . '&api-version=7.1');
            $rows = $data['value'] ?? null;
            if (
                !is_array($rows) || !array_is_list($rows) || count($rows) > 100
                || (isset($data['count']) && $data['count'] !== count($rows))
            ) {
                throw new RuntimeException('Incomplete project team catalog.');
            }
            foreach ($rows as $row) {
                if (!is_array($row) || array_is_list($row)) {
                    throw new RuntimeException('Invalid project team record.');
                }
                $id = self::guid($row['id'] ?? null);
                if (isset($teams[$id]) || count($teams) >= 1000) {
                    throw new RuntimeException('Project team catalog exceeds its complete import budget.');
                }
                $teams[$id] = ['id' => $id, 'name' => self::text($row['name'] ?? null)];
            }
            if (count($rows) < 100) {
                break;
            }
        }
        ksort($teams);
        $catalog = ['teams' => array_values($teams)];
        foreach (['areas' => 'area', 'iterations' => 'iteration'] as $group => $type) {
            $tree = $this->get($project . '/_apis/wit/classificationnodes/' . $group . '?$depth=10&api-version=7.1');
            if (($tree['name'] ?? null) !== $projectName) {
                throw new RuntimeException('Classification tree does not match the verified project.');
            }
            $paths = [];
            $identifiers = [];
            $this->walk($tree, $type, '', 0, $paths, $identifiers);
            ksort($paths);
            $catalog[$group] = array_values($paths);
        }
        return $catalog;
    }

    /** @param array<string,mixed> $node
     * @param array<string,array{id:int,identifier:string,path:string}> $paths
     * @param array<string,bool> $identifiers
     */
    private function walk(array $node, string $type, string $parent, int $depth, array &$paths, array &$identifiers): void
    {
        if ($depth > 10 || count($paths) >= 1024 || ($node['structureType'] ?? null) !== $type) {
            throw new RuntimeException('Classification tree is incomplete or exceeds its import budget.');
        }
        $name = self::segment($node['name'] ?? null);
        $id = $node['id'] ?? null;
        $identifier = self::guid($node['identifier'] ?? null);
        $path = $parent === '' ? $name : $parent . '\\' . $name;
        $children = $node['children'] ?? [];
        if (
            !is_int($id) || $id < 1 || $id > 2147483647 || strlen($path) > 255
            || isset($paths[$path]) || isset($identifiers[$identifier]) || isset($identifiers['id:' . $id])
            || !is_bool($node['hasChildren'] ?? null)
            || !is_array($children) || !array_is_list($children) || count($children) > 1024
            || $node['hasChildren'] !== (count($children) > 0)
        ) {
            throw new RuntimeException('Invalid or truncated classification node.');
        }
        $paths[$path] = ['id' => $id, 'identifier' => $identifier, 'path' => $path];
        $identifiers[$identifier] = true;
        $identifiers['id:' . $id] = true;
        foreach ($children as $child) {
            if (!is_array($child) || array_is_list($child)) {
                throw new RuntimeException('Invalid classification child.');
            }
            $this->walk($child, $type, $path, $depth + 1, $paths, $identifiers);
        }
    }

    /** @return array<string,mixed> */
    private function get(string $url): array
    {
        return $this->transport->json($url, $this->authentication->authorizationHeader(), limits: $this->limits);
    }

    private static function guid(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}\z/D', $value)) {
            throw new RuntimeException('A verified project catalog identifier is required.');
        }
        return strtolower($value);
    }

    private static function text(mixed $value): string
    {
        if (
            !is_string($value) || trim($value) === '' || strlen($value) > 255
            || preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x1f\x7f]/', $value)
        ) {
            throw new RuntimeException('Invalid project catalog text.');
        }
        return $value;
    }

    private static function segment(mixed $value): string
    {
        $value = self::text($value);
        if (str_contains($value, '\\') || str_contains($value, '/') || in_array($value, ['.', '..'], true)) {
            throw new RuntimeException('Invalid classification path segment.');
        }
        return $value;
    }
}
