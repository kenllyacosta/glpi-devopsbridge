<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Configuration;

use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use InvalidArgumentException;

final class ConnectionSettings
{
    /** @param array<string, mixed> $input
     * @return array<string, string|int>
     */
    public static function validate(array $input): array
    {
        $result = [];
        $defaults = ['parent_type' => 'User Story', 'child_type' => 'Task'];
        foreach (
            ['name', 'organization', 'project', 'team', 'area_path', 'iteration_path', 'tenant_id', 'client_id',
            'parent_type', 'child_type'] as $key
        ) {
            $value = $input[$key] ?? ($defaults[$key] ?? '');
            if (!is_string($value) || strlen($value) > 255 || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                throw new InvalidArgumentException('Invalid connection field.');
            }
            $result[$key] = trim($value);
        }
        if ($result['name'] === '') {
            throw new InvalidArgumentException('A connection name is required.');
        }
        new Connection($result['organization'], $result['project']);
        foreach (array_keys($defaults) as $key) {
            if (
                $result[$key] === '' || strlen($result[$key]) > 128 || preg_match('/[\/\\\\]/', $result[$key])
                || in_array($result[$key], ['.', '..'], true)
            ) {
                throw new InvalidArgumentException('Invalid configured work item type.');
            }
        }
        $entity = filter_var($input['entities_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($entity === false || is_bool($input['entities_id'] ?? null)) {
            throw new InvalidArgumentException('An explicit entity is required.');
        }
        $result['entities_id'] = $entity;
        $result['auth_type'] = $input['auth_type'] ?? 'entra';
        if (!in_array($result['auth_type'], ['entra', 'pat'], true)) {
            throw new InvalidArgumentException('Unsupported authentication.');
        }
        foreach (['tenant_id', 'client_id'] as $key) {
            $validGuid = preg_match('/\A[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}\z/', $result[$key]);
            if ($result['auth_type'] === 'entra' && !$validGuid) {
                throw new InvalidArgumentException('Entra tenant and client GUIDs are required.');
            }
            if ($result['auth_type'] === 'pat') {
                $result[$key] = '';
            }
        }
        foreach (['is_active', 'allow_ticket_transfer', 'sync_enabled'] as $flag) {
            if (!in_array($input[$flag] ?? '0', [0, 1, '0', '1'], true)) {
                throw new InvalidArgumentException('Invalid connection state.');
            }
            $result[$flag] = (int) ($input[$flag] ?? 0);
        }
        return $result;
    }
}
