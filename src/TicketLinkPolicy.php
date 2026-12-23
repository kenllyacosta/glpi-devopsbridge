<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use GlpiPlugin\Devopsbridge\Persistence\LinkSchema;
use GlpiPlugin\Devopsbridge\Persistence\WorkScope;
use Plugin;
use RuntimeException;
use Session;
use Ticket;
use User;

/** Link reads provider data; unlink is local and remains possible without working credentials. */
final class TicketLinkPolicy
{
    private ?int $actor = null;
    private ?string $fingerprint = null;

    public function __construct(
        private readonly int $ticketId,
        private readonly int $connectionId,
        private readonly bool $unlink = false,
    ) {
    }

    private function ticket(): Ticket
    {
        Session::checkValidSessionId();
        $userId = (int) Session::getLoginUserID();
        $ticket = new Ticket();
        if (
            min($userId, $this->ticketId, $this->connectionId) < 1
            || ($this->actor !== null && $this->actor !== $userId)
            || !Plugin::isPluginActive('devopsbridge') || Session::getCurrentInterface() !== 'central'
            || !$ticket->getFromDB($this->ticketId)
            || !User::isValidUserForEntity($userId, (int) $ticket->fields['entities_id'])
        ) {
            throw new RuntimeException('Ticket association is not authorized.');
        }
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
            !Rights::allowed(Rights::VIEW) || !Rights::allowed($this->unlink ? Rights::UNLINK : Rights::LINK)
            || !Session::haveAccessToEntity((int) $ticket->fields['entities_id'])
            || !$ticket->can($this->ticketId, READ) || !$ticket->can($this->ticketId, UPDATE)
        ) {
            throw new RuntimeException('Ticket association is not authorized.');
        }
        $this->actor = $userId;
        return $ticket;
    }

    public function connection(): ConnectionRecord
    {
        if ($this->unlink) {
            throw new RuntimeException('Unlinking does not grant provider access.');
        }
        $ticket = $this->ticket();
        $connection = new ConnectionRecord();
        if (
            !$connection->getFromDB($this->connectionId)
            || (int) $connection->fields['entities_id'] !== (int) $ticket->fields['entities_id']
            || ($catalog = $connection->cachedMetadata()) === null || !($catalog['parent_supported'] ?? false)
        ) {
            throw new RuntimeException('The connection or configured parent type requires review.');
        }
        $fingerprint = hash('sha256', $connection->fingerprint() . ':' . $catalog['snapshot']);
        if ($this->fingerprint !== null && !hash_equals($this->fingerprint, $fingerprint)) {
            throw new RuntimeException('Connection or process changed after preview.');
        }
        $this->fingerprint = $fingerprint;
        return $connection;
    }

    public function scope(): WorkScope
    {
        if (!$this->unlink) {
            $connection = $this->connection();
            $catalog = $connection->cachedMetadata();
            if ($catalog === null || $this->actor === null || $this->fingerprint === null) {
                throw new RuntimeException('Provider metadata is unavailable.');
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
        $ticket = $this->ticket();
        global $DB;
        $row = $DB->request(['FROM' => LinkSchema::GUARDS, 'WHERE' => [
            'tickets_id' => $this->ticketId, 'connections_id' => $this->connectionId,
            'entities_id' => (int) $ticket->fields['entities_id'],
        ]])->current();
        if (!$row || $this->actor === null) {
            throw new RuntimeException('The association is unavailable.');
        }
        return new WorkScope(
            (int) $ticket->fields['entities_id'],
            $this->connectionId,
            $this->ticketId,
            $this->actor,
            $row['project_guid'],
            str_repeat('0', 64)
        );
    }

    public function authorize(): void
    {
        $this->scope();
    }
}
