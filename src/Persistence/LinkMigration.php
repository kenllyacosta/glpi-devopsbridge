<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Persistence;

use GLPIKey;
use GlpiPlugin\Devopsbridge\ConnectionRecord;
use GlpiPlugin\Devopsbridge\Links\RemoteRoot;
use GlpiPlugin\Devopsbridge\Links\WorkItemSnapshot;
use RuntimeException;
use Throwable;

/** Additive/idempotent local backfill. No provider request and no guess after connection identity changes. */
final class LinkMigration
{
    public static function run(): void
    {
        global $DB;
        foreach ($DB->request(['FROM' => WorkSchema::OPERATIONS, 'ORDER' => ['id ASC']]) as $operation) {
            if (($operation['kind'] ?? 'create') !== 'create') {
                continue;
            }
            $criteria = array_intersect_key($operation, array_flip(['entities_id', 'connections_id', 'tickets_id']));
            if (count($DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => $criteria])) > 0) {
                continue;
            }
            $connection = new ConnectionRecord();
            $catalog = null;
            if ($connection->getFromDB((int) $operation['connections_id'])) {
                try {
                    $catalog = json_decode((string) $connection->fields['metadata_json'], true, 32, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    // Missing trustworthy historical origin is a review hold, never a new creation authorization.
                }
            }
            $trusted = is_array($catalog) && is_string($catalog['snapshot'] ?? null)
                && (int) ($connection->fields['entities_id'] ?? -1) === (int) $operation['entities_id']
                && strtolower((string) ($catalog['project']['id'] ?? '')) === $operation['project_guid']
                && hash_equals($connection->fingerprint(), (string) ($connection->fields['metadata_fingerprint'] ?? ''))
                && hash_equals(
                    $operation['connection_fingerprint'],
                    hash('sha256', $connection->fingerprint() . ':' . $catalog['snapshot'])
                );
            $parent = $DB->request(['FROM' => WorkSchema::NODES,
                'WHERE' => ['operations_id' => $operation['id'], 'sequence' => 0]])->current();
            $state = $trusted ? 'reserved' : 'review';
            $organization = $trusted ? strtolower($connection->fields['organization']) : '';
            $DB->beginTransaction();
            try {
                $rootId = 0;
                if ($trusted && $parent && $parent['state'] === 'completed' && (int) $parent['remote_id'] > 0) {
                    $root = new RemoteRoot(
                        'azure',
                        $organization,
                        $operation['project_guid'],
                        (int) $parent['remote_id'],
                        (int) $operation['entities_id'],
                        $parent['type']
                    );
                    $row = $DB->request(['FROM' => LinkSchema::ROOTS, 'WHERE' => $root->identity()])->current();
                    if ($row && ((int) $row['entities_id'] !== $root->entityId || $row['remote_type'] !== $root->type)) {
                        $state = 'review';
                    } elseif ($row) {
                        $rootId = (int) $row['id'];
                        $state = 'linked';
                    } else {
                        $key = new GLPIKey();
                        if ($key->get() === null) {
                            throw new RuntimeException('Migration requires the original GLPI encryption key.');
                        }
                        // Historical outbox did not retain remote title/state. Do not fabricate a display snapshot.
                        $plain = json_encode((new WorkItemSnapshot((int) $parent['remote_revision'], '', ''))->data(), JSON_THROW_ON_ERROR);
                        $cipher = $key->encrypt($plain);
                        if ($cipher === '' || hash_equals($plain, $cipher)) {
                            throw new RuntimeException('Migration snapshot encryption failed.');
                        }
                        $DB->insert(LinkSchema::ROOTS, $root->identity() + ['entities_id' => $root->entityId,
                            'remote_type' => $root->type, 'owner_tickets_id' => (int) $operation['tickets_id'],
                            'users_id' => (int) $operation['users_id'], 'remote_revision' => (int) $parent['remote_revision'],
                            'payload' => $cipher, 'created_at' => (int) $operation['created_at'], 'updated_at' => time()]);
                        $rootId = (int) $DB->insertId();
                        $state = 'linked';
                    }
                }
                $DB->insert(LinkSchema::GUARDS, $criteria + ['users_id' => (int) $operation['users_id'],
                    'creation_operations_id' => (int) $operation['id'], 'roots_id' => $rootId,
                    'organization' => $organization, 'project_guid' => $operation['project_guid'], 'state' => $state,
                    'version' => 1, 'created_at' => (int) $operation['created_at'], 'updated_at' => time()]);
                $DB->commit();
            } catch (Throwable $error) {
                $DB->rollBack();
                throw $error;
            }
        }
    }
}
