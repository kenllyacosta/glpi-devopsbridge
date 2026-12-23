<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use CommonDBTM;
use Config;
use Entity;
use GLPIKey;
use GlpiPlugin\Devopsbridge\Authentication\EnvironmentToken;
use GlpiPlugin\Devopsbridge\Authentication\ServicePrincipal;
use GlpiPlugin\Devopsbridge\Configuration\ConnectionSettings;
use GlpiPlugin\Devopsbridge\Provider\Azure\Connection;
use GlpiPlugin\Devopsbridge\Provider\Azure\ReadOnlyClient;
use GlpiPlugin\Devopsbridge\Provider\Azure\SecureTransport;
use GlpiPlugin\Devopsbridge\Provider\Azure\MetadataClient;
use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use InvalidArgumentException;
use RuntimeException;
use Session;

/** Administrative model. Secrets are never included in history or rendered fields. */
final class ConnectionRecord extends CommonDBTM
{
    public static string $rightname = 'config';

    protected static function itemTypeRequiresReauthentication(): bool
    {
        return true;
    }

    public static function canView(): bool
    {
        return Session::haveRight('config', UPDATE) && Rights::allowed(Rights::CONFIGURE);
    }

    public static function canCreate(): bool
    {
        return self::canView();
    }

    public static function canUpdate(): bool
    {
        return self::canView();
    }

    public static function canDelete(): bool
    {
        return false;
    }

    public static function canPurge(): bool
    {
        return false;
    }

    public static function getTypeName($nb = 0)
    {
        return _n('Connection', 'Connections', $nb, 'devopsbridge');
    }

    public function prepareInputForAdd($input)
    {
        return $this->validatedInput($input, false);
    }

    public function prepareInputForUpdate($input)
    {
        return $this->validatedInput($input, true);
    }

    private function validatedInput(array $input, bool $update): array|false
    {
        if (!Session::haveRight('config', UPDATE) || !Rights::allowed(Rights::CONFIGURE)) {
            return false;
        }
        try {
            if (
                $update && (!$this->getFromDB((int) ($input['id'] ?? 0))
                || !Session::haveAccessToEntity((int) $this->fields['entities_id']))
            ) {
                throw new InvalidArgumentException('Connection scope is not accessible.');
            }
            $values = ConnectionSettings::validate($input);
            $entity = new Entity();
            if (!Session::haveAccessToEntity($values['entities_id']) || !$entity->getFromDB($values['entities_id'])) {
                throw new InvalidArgumentException('Connection scope is not accessible.');
            }
            $secret = $input['credential'] ?? '';
            if (!is_string($secret) || strlen($secret) > 4096 || preg_match('/[\x00-\x20\x7f]/', $secret)) {
                throw new InvalidArgumentException('Invalid credential.');
            }
            $changedIdentity = !$update;
            foreach (['entities_id', 'organization', 'project', 'auth_type', 'tenant_id', 'client_id'] as $field) {
                $changedIdentity = $changedIdentity || (string) ($this->fields[$field] ?? '') !== (string) $values[$field];
            }
            if ($secret === '' && ($changedIdentity || empty($this->fields['credential']))) {
                throw new InvalidArgumentException('New credentials are required for this connection identity.');
            }
            if ($secret !== '') {
                $key = new GLPIKey();
                if ($key->get() === null) {
                    throw new RuntimeException('GLPI encryption key is unavailable.');
                }
                $encrypted = $key->encrypt($secret);
                if ($encrypted === '' || hash_equals($secret, $encrypted)) {
                    throw new RuntimeException('Credential encryption failed.');
                }
                $values['credential'] = $encrypted;
            }
            if ($update) {
                $values['id'] = (int) $this->fields['id'];
            }
            return $values;
        } catch (InvalidArgumentException | RuntimeException) {
            Session::addMessageAfterRedirect(__('Check connection settings, entity access and credentials.', 'devopsbridge'), false, ERROR);
            return false;
        }
    }

    /** @return array{id: string, name: string} */
    public function testConnection(): array
    {
        return (new ReadOnlyClient(
            new Connection($this->fields['organization'], $this->fields['project']),
            $this->authentication(),
            Config::getConfigurationValues('plugin:devopsbridge'),
        ))->testConnection();
    }

    /** @return array<string, mixed> */
    public function discoverMetadata(): array
    {
        Session::checkRight(Rights::CATALOG, READ);
        $this->authentication();
        return $this->refreshCatalog(function (): void {
            Session::checkRight(Rights::CATALOG, READ);
            $this->authentication();
        }, microtime(true) + 60);
    }

    /** Purpose-bound native scheduler entry; never grants interactive configuration rights. */
    public static function refreshScheduled(\CronTask $task, int $connectionId, float $deadline): bool
    {
        MetadataRefresh::assertRunning($task);
        $record = new self();
        if (
            !$record->getFromDB($connectionId)
            || !\GlpiPlugin\Devopsbridge\Configuration\MetadataFreshness::needsRefresh($record->fields, $record->fingerprint(), time())
        ) {
            return false;
        }
        $record->refreshCatalog(static function () use ($task): void {
            MetadataRefresh::assertRunning($task);
        }, $deadline);
        return true;
    }

    /** @return array<string, mixed> */
    private function refreshCatalog(\Closure $authorize, float $deadline): array
    {
        global $DB;
        $lock = \GlpiPlugin\Devopsbridge\Persistence\NativeTicketMutex::acquireMetadata((int) $this->fields['id']);
        try {
            $fingerprint = $this->fingerprint();
            $guard = function () use ($authorize, $lock, $fingerprint): void {
                $authorize();
                NativeExecutionState::check();
                $lock->assertHeld();
                $current = new self();
                if (
                    !$current->getFromDB((int) $this->fields['id'])
                    || (int) $current->fields['is_active'] !== 1
                    || !hash_equals($fingerprint, $current->fingerprint())
                ) {
                    throw new RuntimeException('Connection changed during discovery.');
                }
            };
            $guard();
            $where = array_intersect_key($this->fields, array_flip([
                'id', 'entities_id', 'organization', 'project', 'auth_type', 'tenant_id', 'client_id', 'credential', 'is_active',
                'parent_type', 'child_type',
            ]));
            if (!$DB->update(static::getTable(), ['metadata_attempted_at' => time()], $where)) {
                throw new RuntimeException('Unable to record metadata refresh attempt.');
            }
            $transport = new \GlpiPlugin\Devopsbridge\Provider\Azure\MetadataTransport($guard, $deadline);
            $catalog = (new MetadataClient(
                new Connection($this->fields['organization'], $this->fields['project']),
                $this->credentialAuthentication($transport),
                $transport,
                Config::getConfigurationValues('plugin:devopsbridge'),
            ))->discover($this->fields['parent_type'], $this->fields['child_type']);
            // Reimporting identical process metadata must not revoke already approved operations.
            $previous = json_decode((string) ($this->fields['metadata_json'] ?? ''), true, 32);
            if (is_array($previous) && hash_equals($fingerprint, (string) ($this->fields['metadata_fingerprint'] ?? ''))) {
                $snapshot = $previous['snapshot'] ?? '';
                $comparison = $catalog;
                unset($previous['snapshot'], $comparison['snapshot']);
                if ($previous == $comparison && is_string($snapshot) && preg_match('/\A[0-9a-f]{64}\z/', $snapshot)) {
                    $catalog['snapshot'] = $snapshot;
                }
            }
            $json = json_encode($catalog, JSON_THROW_ON_ERROR);
            if (strlen($json) > 1048576) {
                throw new RuntimeException('Metadata exceeds the cache budget.');
            }
            $guard();
            $imported = time();
            if (
                !$DB->update(static::getTable(), [
                'metadata_json' => $json, 'metadata_fingerprint' => $fingerprint, 'metadata_imported_at' => $imported,
                ], $where)
            ) {
                throw new RuntimeException('Unable to cache provider metadata.');
            }
            $guard();
            if (
                !$this->getFromDB((int) $this->fields['id'])
                || (int) $this->fields['metadata_imported_at'] !== $imported
                || !hash_equals((string) $this->fields['metadata_json'], $json)
            ) {
                throw new RuntimeException('Connection changed during discovery.');
            }
            return $catalog;
        } finally {
            $lock->release();
        }
    }

    public function fingerprint(): string
    {
        $identity = array_intersect_key($this->fields, array_flip([
            'id', 'entities_id', 'organization', 'project', 'auth_type', 'tenant_id', 'client_id', 'credential', 'is_active',
            'parent_type', 'child_type',
        ]));
        ksort($identity);
        return hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed>|null */
    public function cachedMetadata(): ?array
    {
        if (
            !Session::haveAccessToEntity((int) ($this->fields['entities_id'] ?? -1))
            || (!Rights::allowed(Rights::VIEW) && !Rights::allowed(Rights::CATALOG))
            || (int) ($this->fields['is_active'] ?? 0) !== 1
            || !hash_equals($this->fingerprint(), (string) ($this->fields['metadata_fingerprint'] ?? ''))
            || (int) ($this->fields['metadata_imported_at'] ?? 0) < time() - \GlpiPlugin\Devopsbridge\Configuration\MetadataFreshness::TTL
        ) {
            return null;
        }
        try {
            $catalog = json_decode((string) $this->fields['metadata_json'], true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        return is_array($catalog) && !array_is_list($catalog) ? $catalog : null;
    }

    private function authentication(): AuthenticationProviderInterface
    {
        Session::checkRight('config', UPDATE);
        Session::checkRight(Rights::CONFIGURE, READ);
        if (
            Session::getCurrentInterface() !== 'central'
            || !Session::haveAccessToEntity((int) ($this->fields['entities_id'] ?? -1))
            || (int) ($this->fields['is_active'] ?? 0) !== 1
        ) {
            throw new RuntimeException('Connection is inactive or inaccessible.');
        }
        return $this->credentialAuthentication();
    }

    public function gatewayForTicket(TicketWorkPolicy $policy): \GlpiPlugin\Devopsbridge\Contract\WorkItemGatewayInterface
    {
        $authorized = $policy->connection();
        if ((int) $authorized->fields['id'] !== (int) ($this->fields['id'] ?? 0)) {
            throw new RuntimeException('Connection does not match ticket authorization.');
        }
        $catalog = $authorized->cachedMetadata();
        if ($catalog === null) {
            throw new RuntimeException('Provider metadata needs review.');
        }
        return new \GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemGateway(
            new Connection($authorized->fields['organization'], $catalog['project']['id']),
            $catalog['project']['name'],
            $authorized->credentialAuthentication(),
            limits: Config::getConfigurationValues('plugin:devopsbridge'),
            fieldGuard: static function (string $type, array $fields) use ($catalog): void {
                WorkItemHtml::assertCanonical($catalog, $type, $fields);
            },
        );
    }

    public function readerForTicket(TicketLinkPolicy|TicketWorkPolicy $policy): \GlpiPlugin\Devopsbridge\Contract\WorkItemReaderInterface
    {
        $authorized = $policy->connection();
        if ((int) $authorized->fields['id'] !== (int) ($this->fields['id'] ?? 0)) {
            throw new RuntimeException('Connection does not match ticket authorization.');
        }
        $catalog = $authorized->cachedMetadata();
        if ($catalog === null) {
            throw new RuntimeException('Provider metadata needs review.');
        }
        return new \GlpiPlugin\Devopsbridge\Provider\Azure\WorkItemReader(
            new Connection($authorized->fields['organization'], $catalog['project']['id']),
            $catalog['project']['name'],
            $authorized->credentialAuthentication(),
            limits: Config::getConfigurationValues('plugin:devopsbridge'),
        );
    }

    public function observationReaderForTicket(TicketSyncPolicy $policy): \GlpiPlugin\Devopsbridge\Contract\ObservationReaderInterface
    {
        $policy->authorize();
        $authorized = $policy->connection();
        if ((int) $authorized->fields['id'] !== (int) ($this->fields['id'] ?? 0)) {
            throw new RuntimeException('Connection does not match observation authorization.');
        }
        $catalog = $authorized->cachedMetadata();
        if ($catalog === null) {
            throw new RuntimeException('Provider metadata needs review.');
        }
        return new \GlpiPlugin\Devopsbridge\Provider\Azure\ObservationReader(
            new Connection($authorized->fields['organization'], $catalog['project']['id']),
            $catalog['project']['name'],
            $authorized->credentialAuthentication(),
            limits: Config::getConfigurationValues('plugin:devopsbridge'),
        );
    }

    public function deliveryReaderForTicket(TicketSyncPolicy $policy): \GlpiPlugin\Devopsbridge\Provider\Azure\LinkedPullRequests
    {
        $target = $policy->target();
        $authorized = $policy->connection();
        if ((int) $authorized->fields['id'] !== (int) ($this->fields['id'] ?? 0)) {
            throw new RuntimeException('Connection does not match delivery authorization.');
        }
        $catalog = $authorized->cachedMetadata();
        if ($catalog === null) {
            throw new RuntimeException('Provider metadata needs review.');
        }
        return new \GlpiPlugin\Devopsbridge\Provider\Azure\LinkedPullRequests(
            new Connection($authorized->fields['organization'], $catalog['project']['id']),
            $catalog['project']['id'],
            $catalog['project']['name'],
            $authorized->credentialAuthentication(),
            static function () use ($policy, $target): void {
                $current = $policy->target();
                if (
                    $current['root_id'] !== $target['root_id'] || $current['version'] !== $target['version']
                    || $current['identity'] != $target['identity']
                ) {
                    throw new RuntimeException('The delivery association changed.');
                }
            },
            limits: Config::getConfigurationValues('plugin:devopsbridge'),
        );
    }

    public function pipelineReaderForTicket(TicketSyncPolicy $policy): \GlpiPlugin\Devopsbridge\Provider\Azure\LinkedPipelineRun
    {
        $target = $policy->target();
        $authorized = $policy->connection();
        if ((int) $authorized->fields['id'] !== (int) ($this->fields['id'] ?? 0)) {
            throw new RuntimeException('Connection does not match pipeline authorization.');
        }
        $catalog = $authorized->cachedMetadata();
        if ($catalog === null) {
            throw new RuntimeException('Provider metadata needs review.');
        }
        return new \GlpiPlugin\Devopsbridge\Provider\Azure\LinkedPipelineRun(
            new Connection($authorized->fields['organization'], $catalog['project']['id']),
            $catalog['project']['id'],
            $catalog['project']['name'],
            $authorized->credentialAuthentication(),
            static function () use ($policy, $target): void {
                $current = $policy->target();
                if (
                    $current['root_id'] !== $target['root_id'] || $current['version'] !== $target['version']
                    || $current['identity'] != $target['identity']
                ) {
                    throw new RuntimeException('The pipeline association changed.');
                }
            },
            limits: Config::getConfigurationValues('plugin:devopsbridge'),
        );
    }

    private function credentialAuthentication(
        ?\GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface $transport = null,
    ): AuthenticationProviderInterface {
        $key = new GLPIKey();
        if ($key->get() === null) {
            throw new RuntimeException('GLPI encryption key is unavailable.');
        }
        $encrypted = (string) $this->fields['credential'];
        $secret = $key->decrypt($encrypted);
        if (!$secret || hash_equals($encrypted, $secret)) {
            throw new RuntimeException('Credential decryption failed.');
        }
        $limits = Config::getConfigurationValues('plugin:devopsbridge');
        return $this->fields['auth_type'] === 'entra'
            ? new ServicePrincipal(
                $this->fields['tenant_id'],
                $this->fields['client_id'],
                $secret,
                $transport ?? new SecureTransport(),
                $limits
            )
            : new EnvironmentToken('pat', $secret);
    }
}
