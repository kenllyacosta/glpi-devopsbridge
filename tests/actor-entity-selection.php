<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Isolated native-policy regression; real GLPI scope derivation is tested separately.
namespace {
    const READ = 1;
    const UPDATE = 2;
    final class Session
    {
        public static array $grants = [0, 7];
        public static array $active = [0, 7];
        public static int $selected = 0;
        public static bool $recursive = true;
        public static bool $profile = true;
        public static bool $right = true;
        public static int|string $lastSelection = -1;
        public static function checkValidSessionId(): void {}
        public static function getLoginUserID(): int { return 42; }
        public static function getCurrentInterface(): string { return 'central'; }
        public static function getActiveEntity(): int { return self::$selected; }
        public static function getIsActiveEntityRecursive(): bool { return self::$recursive; }
        public static function haveRight(string $right, int $level): bool { return self::$right; }
        public static function haveAccessToEntity(int $id): bool { return in_array($id, self::$active, true); }
        public static function initEntityProfiles(int $id): void { $_SESSION['glpiprofiles'] = self::$profile ? [4 => []] : []; }
        public static function changeProfile(int $id): void {
            self::$selected = 0;
            self::$recursive = false;
            $_SESSION['glpientity_fullstructure'] = false;
        }
        public static function changeActiveEntities(int|string $id, bool $recursive): bool {
            self::$lastSelection = $id;
            if ($id === 'all') {
                self::$active = self::$grants;
                $_SESSION['glpientity_fullstructure'] = true;
                return self::$active !== [];
            }
            // Explicit nonrecursive grants must never become inherited grants.
            if ($recursive || !in_array($id, self::$grants, true)) return false;
            self::$selected = $id;
            self::$active = [$id];
            return true;
        }
        public static function loadGroups(): void {}
    }
    final class Plugin { public static function isPluginActive(string $name): bool { return true; } }
    final class User {
        public static function isValidUserForEntity(int $actor, int $entity): bool { return in_array($entity, Session::$grants, true); }
    }
    final class Ticket {
        public array $fields = ['entities_id' => 7, 'is_deleted' => 0];
        public function getFromDB(int $id): bool { return $id === 1; }
        public function can(int $id, int $right): bool { return Session::haveAccessToEntity(7); }
    }
}
namespace GlpiPlugin\Devopsbridge {
    final class NativeExecutionState { public static function check(): void {} }
}
namespace {
    require dirname(__DIR__) . '/tools/bootstrap.php';
    use GlpiPlugin\Devopsbridge\ActorAccess;
    use GlpiPlugin\Devopsbridge\TicketAccess;
    $_SESSION = ['glpiactiveprofile' => ['id' => 4], 'glpientity_fullstructure' => true];
    $count = 0;
    $check = static function (bool $result) use (&$count): void {
        ++$count;
        if (!$result) throw new RuntimeException('Entity selection invariant failed: ' . $count);
    };
    $denied = static function (callable $call) use ($check): void {
        try { $call(); } catch (RuntimeException) { $check(true); return; }
        $check(false);
    };
    $check(ActorAccess::check() === 42 && Session::$lastSelection === 'all');
    $check(Session::$active === [0, 7]);
    $check(TicketAccess::check(1) instanceof Ticket && Session::$lastSelection === 'all');
    Session::$grants = [0];
    $denied(static fn() => TicketAccess::check(1));
    Session::$profile = false;
    $denied(static fn() => ActorAccess::check());
    Session::$profile = true;
    Session::$right = false;
    $denied(static fn() => ActorAccess::check());
    Session::$right = true;
    Session::$grants = [0, 7];
    $_SESSION['glpientity_fullstructure'] = false;
    Session::$selected = 7;
    Session::$recursive = false;
    $check(ActorAccess::check() === 42 && Session::$lastSelection === 7 && Session::$active === [7]);
    Session::$selected = 7;
    Session::$grants = [0];
    $denied(static fn() => ActorAccess::check());
    Session::$selected = 0;
    Session::$recursive = true;
    $denied(static fn() => ActorAccess::check());
    Session::$recursive = false;
    $check(ActorAccess::check() === 42 && Session::$lastSelection === 0);
    echo "PASS: $count isolated native entity-selection/revocation checks.\n";
}
