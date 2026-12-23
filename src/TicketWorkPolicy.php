<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use Plugin;
use RuntimeException;
use Session;
use Ticket;
use User;

/** Interactive creation only. No system impersonation or inherited worker grants. */
final class TicketWorkPolicy
{
    private ?string $boundFingerprint = null;
    private ?int $boundActor = null;

    public function __construct(private readonly int $ticketId, private readonly int $connectionId)
    {
    }

    public function connection(): ConnectionRecord
    {
        Session::checkValidSessionId();
        $userId = (int) Session::getLoginUserID();
        $ticket = new Ticket();
        if (
            $userId < 1 || $this->ticketId < 1 || $this->connectionId < 1
            || !Plugin::isPluginActive('devopsbridge') || Session::getCurrentInterface() !== 'central'
            || !$ticket->getFromDB($this->ticketId)
            || !User::isValidUserForEntity($userId, (int) $ticket->fields['entities_id'])
            || ($this->boundActor !== null && $userId !== $this->boundActor)
        ) {
            throw new RuntimeException('Ticket creation is not authorized.');
        }
        // Reload profile assignments and native rights, preserving the selected scope.
        $profileId = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        $entity = ActorAccess::selectedEntity();
        $recursive = Session::getIsActiveEntityRecursive();
        Session::initEntityProfiles($userId);
        if (!isset($_SESSION['glpiprofiles'][$profileId])) {
            throw new RuntimeException('The active profile has been revoked.');
        }
        Session::changeProfile($profileId);
        if (!Session::changeActiveEntities($entity, $recursive)) {
            throw new RuntimeException('The active entity has been revoked.');
        }
        Session::loadGroups();
        if (
            !Rights::allowed(Rights::VIEW) || !Rights::allowed(Rights::CREATE)
            || !$ticket->can($this->ticketId, READ) || !$ticket->can($this->ticketId, UPDATE)
        ) {
            throw new RuntimeException('Ticket creation is not authorized.');
        }
        $connection = new ConnectionRecord();
        if (
            !$connection->getFromDB($this->connectionId)
            || (int) $connection->fields['entities_id'] !== (int) $ticket->fields['entities_id']
            || !Session::haveAccessToEntity((int) $ticket->fields['entities_id'])
        ) {
            throw new RuntimeException('Ticket creation is not authorized.');
        }
        if ((int) $connection->fields['is_active'] !== 1) {
            throw new ConnectionReadinessException('This connection is inactive. Ask an administrator to activate it.');
        }
        if ((int) $connection->fields['allow_ticket_transfer'] !== 1) {
            throw new ConnectionReadinessException(
                'Ticket transfer is not authorized for this connection. Ask an administrator to enable ticket transfer.'
            );
        }
        $catalog = $connection->cachedMetadata();
        if ($catalog === null) {
            throw new ConnectionReadinessException(
                'Project metadata is unavailable or expired. Ask an administrator to check metadata refresh.'
            );
        }
        if (!($catalog['parent_supported'] ?? false) || !($catalog['child_supported'] ?? false)) {
            throw new ConnectionReadinessException(
                'The configured parent or Task type is unavailable in this project. '
                . 'Ask an administrator to review the work item types.'
            );
        }
        $fingerprint = hash('sha256', $connection->fingerprint() . ':' . $catalog['snapshot']);
        if ($this->boundFingerprint !== null && !hash_equals($this->boundFingerprint, $fingerprint)) {
            throw new RuntimeException('Connection or process changed after approval.');
        }
        $this->boundFingerprint = $fingerprint;
        $this->boundActor = $userId;
        return $connection;
    }

    public function scope(): WorkScope
    {
        $connection = $this->connection();
        $catalog = $connection->cachedMetadata();
        if ($catalog === null || $this->boundFingerprint === null || $this->boundActor === null) {
            throw new RuntimeException('Provider metadata is unavailable.');
        }
        return new WorkScope(
            (int) $connection->fields['entities_id'],
            $this->connectionId,
            $this->ticketId,
            $this->boundActor,
            strtolower($catalog['project']['id']),
            $this->boundFingerprint
        );
    }

    public function authorize(): void
    {
        $this->connection();
    }
}
