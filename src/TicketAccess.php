<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use Plugin;
use RuntimeException;
use Session;
use Ticket;
use User;

/** Native interactive access; no inherited worker identity or permission cache assumption. */
final class TicketAccess
{
    public static function check(int $ticketId, ?string $actionRight = null, bool $update = false): Ticket
    {
        Session::checkValidSessionId();
        $actor = (int) Session::getLoginUserID();
        $ticket = new Ticket();
        if (
            min($actor, $ticketId) < 1 || !Plugin::isPluginActive('devopsbridge')
            || Session::getCurrentInterface() !== 'central' || !$ticket->getFromDB($ticketId)
            || !User::isValidUserForEntity($actor, (int) $ticket->fields['entities_id'])
        ) {
            throw new RuntimeException('Ticket integration access is not authorized.');
        }
        $profile = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        $entity = ActorAccess::selectedEntity();
        $recursive = Session::getIsActiveEntityRecursive();
        Session::initEntityProfiles($actor);
        if (!isset($_SESSION['glpiprofiles'][$profile])) {
            throw new RuntimeException('The active profile has been revoked.');
        }
        Session::changeProfile($profile);
        if (!Session::changeActiveEntities($entity, $recursive)) {
            throw new RuntimeException('The active entity has been revoked.');
        }
        Session::loadGroups();
        if (
            !Rights::allowed(Rights::VIEW) || ($actionRight !== null && !Rights::allowed($actionRight))
            || !Session::haveAccessToEntity((int) $ticket->fields['entities_id']) || !$ticket->can($ticketId, READ)
            || ($update && (!$ticket->can($ticketId, UPDATE) || (int) $ticket->fields['is_deleted'] !== 0))
        ) {
            throw new RuntimeException('Ticket integration access is not authorized.');
        }
        return $ticket;
    }
}
