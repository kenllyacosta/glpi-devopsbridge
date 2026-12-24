<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use RuntimeException;

/** Read-only process discovery. Conditional rules still require remote validation. */
final readonly class MetadataClient
{
    /** @param array<string, mixed> $limits */
    public function __construct(
        private Connection $connection,
        private AuthenticationProviderInterface $authentication,
        private JsonTransportInterface $transport = new SecureTransport(),
        private array $limits = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function discover(string $parentType = 'User Story', string $childType = 'Task'): array
    {
        foreach ([$parentType, $childType] as $type) {
            self::text($type, 128);
            if (preg_match('/[\/\\\\]/', $type) || in_array($type, ['.', '..'], true)) {
                throw new RuntimeException('Invalid work item type name.');
            }
        }
        $project = (new ReadOnlyClient($this->connection, $this->authentication, $this->limits, $this->transport))->testConnection();
        $base = $this->connection->projectUrl() . '/_apis/wit/';
        $types = [];
        foreach ($this->collection($base . 'workitemtypes?api-version=7.1', 128) as $row) {
            $name = self::text($row['name'] ?? null, 128);
            if (isset($types[$name]) || !is_bool($row['isDisabled'] ?? false)) {
                throw new RuntimeException('Invalid work item type metadata.');
            }
            $types[$name] = ['name' => $name, 'enabled' => !($row['isDisabled'] ?? false)];
        }
        $definitions = [];
        foreach ($this->collection($base . 'fields?api-version=7.1', 4096) as $row) {
            $reference = self::reference($row['referenceName'] ?? null);
            if (isset($definitions[$reference]) || !is_bool($row['readOnly'] ?? null)) {
                throw new RuntimeException('Invalid field metadata.');
            }
            $definitions[$reference] = [
                'reference' => $reference,
                'name' => self::text($row['name'] ?? null, 255),
                'type' => self::text($row['type'] ?? null, 32),
                'read_only' => $row['readOnly'],
            ];
        }
        $selected = [];
        foreach (array_unique([$parentType, $childType]) as $type) {
            if (!($types[$type]['enabled'] ?? false)) {
                continue;
            }
            $typePath = $base . 'workitemtypes/' . rawurlencode($type);
            $fields = [];
            foreach ($this->collection($typePath . '/fields?$expand=All&api-version=7.1', 4096) as $row) {
                $reference = self::reference($row['referenceName'] ?? null);
                if (isset($fields[$reference]) || !is_bool($row['alwaysRequired'] ?? null)) {
                    throw new RuntimeException('Incomplete work item field metadata.');
                }
                $allowed = $row['allowedValues'] ?? [];
                if (!is_array($allowed) || !array_is_list($allowed) || count($allowed) > 1024) {
                    throw new RuntimeException('Invalid allowed-value metadata.');
                }
                $scalarValues = [];
                $structuredValues = false;
                foreach ($allowed as $value) {
                    if (is_scalar($value)) {
                        if (is_string($value) && strlen($value) > 4096) {
                            throw new RuntimeException('Oversized allowed value.');
                        }
                        $scalarValues[] = $value;
                    } else {
                        // Identity objects are not flattened into invented assignable identities.
                        $structuredValues = true;
                    }
                }
                $definition = $definitions[$reference] ?? [
                    'reference' => $reference, 'name' => self::text($row['name'] ?? $reference, 255),
                    'type' => 'unknown', 'read_only' => null,
                ];
                $default = $row['defaultValue'] ?? null;
                if ($default !== null && !is_scalar($default)) {
                    $default = null;
                }
                if (is_string($default) && strlen($default) > 4096) {
                    throw new RuntimeException('Oversized field default.');
                }
                $fields[$reference] = $definition + [
                    'definition_known' => isset($definitions[$reference]),
                    'writable' => isset($definitions[$reference]) && !$definition['read_only'],
                    'required' => $row['alwaysRequired'],
                    'default_value' => $default,
                    'allowed_values' => $scalarValues,
                    'structured_values' => $structuredValues,
                ];
            }
            $states = [];
            foreach ($this->collection($typePath . '/states?api-version=7.1', 256) as $row) {
                $states[] = ['name' => self::text($row['name'] ?? null, 128),
                    'category' => self::text($row['category'] ?? null, 128)];
            }
            $selected[$type] = ['fields' => array_values($fields), 'states' => $states];
        }
        $catalog = [
            'project' => $project,
            'types' => array_values($types),
            'parent_type' => $parentType,
            'child_type' => $childType,
            'parent_supported' => isset($selected[$parentType]),
            'child_supported' => isset($selected[$childType]),
            'selected_types' => $selected,
            'routing' => (new ProjectCatalog($this->connection, $this->authentication, $this->transport, $this->limits))
                ->discover($project['id'], $project['name']),
        ];
        $catalog['snapshot'] = hash('sha256', json_encode($catalog, JSON_THROW_ON_ERROR));
        return $catalog;
    }

    /** @return list<array<string, mixed>> */
    private function collection(string $url, int $limit): array
    {
        $data = $this->transport->json($url, $this->authentication->authorizationHeader(), limits: $this->limits);
        $rows = $data['value'] ?? null;
        if (
            !is_array($rows) || !array_is_list($rows) || count($rows) > $limit
            || (isset($data['count']) && $data['count'] !== count($rows))
        ) {
            throw new RuntimeException('Unexpected or incomplete metadata collection.');
        }
        foreach ($rows as $row) {
            if (!is_array($row) || array_is_list($row)) {
                throw new RuntimeException('Invalid metadata record.');
            }
        }
        return $rows;
    }

    private static function text(mixed $value, int $limit): string
    {
        if (!is_string($value) || trim($value) === '' || strlen($value) > $limit || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            throw new RuntimeException('Invalid metadata text.');
        }
        return $value;
    }

    private static function reference(mixed $value): string
    {
        $reference = self::text($value, 255);
        if (!preg_match('/\A[A-Za-z][A-Za-z0-9_.-]*\z/', $reference)) {
            throw new RuntimeException('Invalid field reference.');
        }
        return $reference;
    }
}
