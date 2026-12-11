<?php

/**
 * Wat elk lid van de crew mag, volgens de tabel in config/beheer.php.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Game\{Player, Role};

final class Rights
{
    public static function can(Player $player, string $right): bool
    {
        return $player->role->isStaff() && self::rank($player->role) >= self::rank(self::lowest($right));
    }

    public static function need(Player $player, string $right): void
    {
        if (!self::can($player, $right)) {
            throw new Refusal(self::closed($right) . '.');
        }
    }

    /** Waarom een recht ontbreekt: "Dat mag alleen een beheerder". */
    public static function closed(string $right): string
    {
        return self::lowest($right) === Role::Admin ? 'Dat mag alleen een beheerder' : 'Dat mag alleen vanaf ' . lcfirst(self::label(self::lowest($right)));
    }

    /** Mag dit crewlid iets doen met die speler? Alleen wie lager staat, en een beheerder ook met zichzelf. */
    public static function over(Player $actor, int $id, Role $role): bool
    {
        return $id === $actor->id ? $actor->role === Role::Admin : self::rank($role) < self::rank($actor->role);
    }

    public static function needOver(Player $actor, Player $target): void
    {
        if (!self::over($actor, $target->id, $target->role)) {
            throw new Refusal($target->id === $actor->id ? 'Bij jezelf kan dat niet.' : "{$target->name} heeft dezelfde of een hogere rol. Daar kan je niet aan.");
        }
    }

    public static function label(Role $role): string
    {
        return config('beheer.roles')[$role->value];
    }

    private static function lowest(string $right): Role
    {
        return Role::from(config('beheer.rights')[$right][0] ?? 'admin');
    }

    private static function rank(Role $role): int
    {
        return (int) array_search($role, Role::cases(), true);
    }
}
