<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use RuntimeException;
use Session;

/** Fresh interactive actor/profile/entity checks for pages without a single source ticket. */
final class ActorAccess
{
    /** Preserve GLPI's server-side full-structure selection while refreshing grants. */
    public static function selectedEntity(): int|string
    {
        return ($_SESSION['glpientity_fullstructure'] ?? false) === true ? 'all' : (int) Session::getActiveEntity();
    }

    public static function check(string $right = Rights::VIEW): int
    {
        Session::checkValidSessionId();
        $actor = (int) Session::getLoginUserID();
        $profile = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        $entity = self::selectedEntity();
        $recursive = Session::getIsActiveEntityRecursive();
        if ($actor < 1 || Session::getCurrentInterface() !== 'central') {
            throw new RuntimeException('Integration access is not authorized.');
        }
        Session::initEntityProfiles($actor);
        if (!isset($_SESSION['glpiprofiles'][$profile])) {
            throw new RuntimeException('The active profile has been revoked.');
        }
        Session::changeProfile($profile);
        if (!Session::changeActiveEntities($entity, $recursive)) {
            throw new RuntimeException('The active entity has been revoked.');
        }
        Session::loadGroups();
        NativeExecutionState::check();
        if (!Rights::allowed(Rights::VIEW) || !Rights::allowed($right)) {
            throw new RuntimeException('Integration access is not authorized.');
        }
        return $actor;
    }
}
