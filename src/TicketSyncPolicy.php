<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use GlpiPlugin\Devopsbridge\Links\RemoteRoot;
use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\NativeLinkStore;
use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use RuntimeException;
use Session;
use Ticket;

/** Incoming observation only; no content-transfer, CREATE or configuration grant is inherited. */
final class TicketSyncPolicy
{
    private ?int $actor = null;
    private ?int $rootId = null;
    private ?string $fingerprint = null;

    public function __construct(private readonly int $ticketId, private readonly int $connectionId)
    {
    }

    public function connection(): ConnectionRecord
    {
        $ticket = TicketAccess::check($this->ticketId, Rights::SYNC, true);
        NativeExecutionState::check();
        $actor = (int) Session::getLoginUserID();
        $connection = new ConnectionRecord();
        if (
            $this->connectionId < 1 || ($this->actor !== null && $this->actor !== $actor)
            || !$connection->getFromDB($this->connectionId)
            || (int) $connection->fields['entities_id'] !== (int) $ticket->fields['entities_id']
            || (int) ($connection->fields['sync_enabled'] ?? 0) !== 1
            || ($catalog = $connection->cachedMetadata()) === null
            || !($catalog['parent_supported'] ?? false) || !($catalog['child_supported'] ?? false)
        ) {
            throw new RuntimeException('Manual observation is disabled or its connection/process requires review.');
        }
        $fingerprint = hash('sha256', $connection->fingerprint() . ':' . $catalog['snapshot']);
        if ($this->fingerprint !== null && !hash_equals($this->fingerprint, $fingerprint)) {
            throw new RuntimeException('The observation connection changed.');
        }
        $this->actor = $actor;
        $this->fingerprint = $fingerprint;
        return $connection;
    }

    public function scope(): WorkScope
    {
        $connection = $this->connection();
        $catalog = $connection->cachedMetadata();
        if ($catalog === null || $this->actor === null || $this->fingerprint === null) {
            throw new RuntimeException('Observation scope is unavailable.');
        }
        return new WorkScope(
            (int) $connection->fields['entities_id'],
            $this->connectionId,
            $this->ticketId,
            $this->actor,
            strtolower($catalog['project']['id']),
            $this->fingerprint
        );
    }

    /** @return array{root_id:int, identity:RemoteRoot, version:int} */
    public function target(): array
    {
        $scope = $this->scope();
        $target = (new NativeLinkStore($scope, function (): void {
            $this->connection();
        }))->linkedParent();
        if ($this->rootId !== null && $this->rootId !== $target['root_id']) {
            throw new RuntimeException('The observation parent association changed.');
        }
        global $DB;
        $root = $DB->request(['FROM' => LinkSchema::ROOTS,
            'WHERE' => ['id' => $target['root_id'], 'entities_id' => $scope->entityId]])->current();
        // Check only ownership facts; a reference technician need not read the owner's ticket body.
        $owner = $root ? $DB->request(['SELECT' => ['id', 'entities_id', 'is_deleted'], 'FROM' => Ticket::getTable(),
            'WHERE' => ['id' => (int) $root['owner_tickets_id']]])->current() : null;
        if (
            !$root || !$owner
            || (int) $owner['entities_id'] !== $scope->entityId || (int) $owner['is_deleted'] !== 0
            || count($DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => [
                'entities_id' => $scope->entityId, 'tickets_id' => (int) $root['owner_tickets_id'],
                'roots_id' => $target['root_id'], 'state' => 'linked'], 'LIMIT' => 1])) !== 1
        ) {
            throw new RuntimeException('The source owner moved, was deleted or detached; review is required.');
        }
        $this->rootId = $target['root_id'];
        return $target;
    }

    public function authorize(): void
    {
        $this->target();
    }
}
