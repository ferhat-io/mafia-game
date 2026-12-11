<?php

/**
 * Wat de leiding van een bende regelt: rollen, rechten, namen, teksten en plaatsen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class GangLeadership
{
    /**
     * Naam en teken, nagekeken en netjes gezet.
     *
     * @return array{string, string}
     */
    public static function names(string $name, string $tag): array
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $max = (int) config('bendes.name_max');
        if (!preg_match("/^\\p{L}[\\p{L}\\p{N} _!'-]{2," . ($max - 1) . '}$/u', $name)) {
            throw new GangRefusal("Kies een naam van 3 tot {$max} tekens die met een letter begint. Letters, cijfers, spaties, _ en ! mogen.");
        }
        $tagMax = (int) config('bendes.tag_max');
        if (!preg_match("/^[a-z0-9]{0,{$tagMax}}$/i", $tag)) {
            throw new GangRefusal("Het teken is hoogstens {$tagMax} letters of cijfers.");
        }

        return [$name, strtoupper($tag)];
    }

    /** Weigert een naam die al bestaat. */
    public static function free(string $name, int $except = 0): void
    {
        if (Db::value('SELECT id FROM gangs WHERE name = ? AND id <> ?', [$name, $except]) !== null) {
            throw new GangRefusal("Er is al een bende met de naam {$name}.");
        }
    }

    public static function rename(Player $actor, string $name, string $tag): string
    {
        [$name, $tag] = self::names($name, $tag);

        return Gang::act($actor, null, static function (Gang $gang) use ($actor, $name, $tag): string {
            if (!$gang->isBoss($actor->id)) {
                throw new GangRefusal('De naam veranderen kan alleen de leider of de onderbaas.');
            }
            self::free($name, $gang->id);
            Db::run('UPDATE gangs SET name = ?, tag = ? WHERE id = ?', [$name, $tag, $gang->id]);
            if ($name !== $gang->name) {
                Gang::log($gang->id, 'settings', 'pencil', "{$actor->name} heeft de naam veranderd in {$name}.");
            }

            return "De bende heet nu {$name}" . ($tag === '' ? '.' : ", met het teken {$tag}.");
        });
    }

    public static function texts(Player $actor, string $announcement, string $description): string
    {
        return Gang::act($actor, GangRight::Texts, static function (Gang $gang) use ($actor, $announcement, $description): string {
            $announcement = mb_substr($announcement, 0, (int) config('bendes.announcement_max'));
            $description = mb_substr($description, 0, (int) config('bendes.description_max'));
            Db::run('UPDATE gangs SET announcement = ?, description = ? WHERE id = ?', [$announcement, $description, $gang->id]);
            if ($announcement !== $gang->announcement) {
                Gang::log($gang->id, 'settings', 'megaphone', "{$actor->name} heeft de mededeling aangepast.");
            }

            return 'De teksten zijn bewaard.';
        });
    }

    /** Stuurt alle leden een bericht in hun gebeurtenissen. */
    public static function broadcast(Player $actor, string $message): string
    {
        $message = trim(preg_replace('/\s+/u', ' ', $message) ?? '');
        if ($message === '') {
            throw new GangRefusal('Schrijf eerst een bericht.');
        }

        return Gang::act($actor, GangRight::Texts, static function (Gang $gang) use ($actor, $message): string {
            $gang->tell('megaphone', "Bericht van {$actor->name} aan de bende: " . mb_substr($message, 0, (int) config('bendes.broadcast_max')));
            Gang::log($gang->id, 'settings', 'megaphone', "{$actor->name} heeft iedereen een bericht gestuurd.");

            return 'Je bericht staat bij de gebeurtenissen van ' . ($gang->size === 1 ? 'het enige lid, jijzelf.' : "alle {$gang->size} leden.");
        });
    }

    /** Koopt plaatsen voor leden met geld uit de kas. */
    public static function expand(Player $actor, int $slots): string
    {
        if ($slots < 1) {
            throw new GangRefusal('Kies hoeveel plaatsen je erbij wil.');
        }

        return Gang::act($actor, GangRight::Capacity, static function (Gang $gang) use ($actor, $slots): string {
            $room = (int) config('bendes.capacity_max') - $gang->capacity;
            if ($slots > $room) {
                throw new GangRefusal($room === 0 ? 'Je bende heeft al het hoogste aantal plaatsen.' : 'Er kunnen nog hoogstens ' . num($room) . ' plaatsen bij.');
            }
            $price = $slots * (int) config('bendes.slot_price');
            if ($price > $gang->cash) {
                throw new GangRefusal('Dat kost ' . cash($price) . '. In de kas zit ' . cash($gang->cash) . '.');
            }
            $capacity = $gang->capacity + $slots;
            Db::run('UPDATE gangs SET cash = cash - ?, capacity = ? WHERE id = ?', [$price, $capacity, $gang->id]);
            Gang::log($gang->id, 'vault', 'users', "{$actor->name} kocht plaats bij: nu {$capacity} leden, voor " . cash($price) . '.');

            return "Er is nu plaats voor {$capacity} leden. Dat kostte de kas " . cash($price) . '.';
        });
    }

    /**
     * Zet de rol en de rechten van een lid.
     *
     * @param list<string> $permissions
     */
    public static function setRole(Player $actor, int $targetId, bool $underboss, array $permissions): string
    {
        return Gang::act($actor, null, static function (Gang $gang) use ($actor, $targetId, $underboss, $permissions): string {
            $gang->leaderOnly($actor);
            $name = self::member($gang, $targetId);
            if ($targetId === $gang->leaderId) {
                throw new GangRefusal('Als leider heb je alle rechten.');
            }
            $was = $gang->underbossId === $targetId;
            if ($underboss && !$was) {
                if ($gang->underbossId !== null) {
                    Player::event($gang->underbossId, 'user-minus', "Je bent geen onderbaas meer van {$gang->name}. {$name} neemt het over.");
                }
                Db::run('UPDATE gangs SET underboss_id = ? WHERE id = ?', [$targetId, $gang->id]);
                Gang::log($gang->id, 'settings', 'crown', "{$name} is nu onderbaas.");
                Player::event($targetId, 'crown', "Je bent nu onderbaas van {$gang->name}. Je hebt alle rechten.");
            } elseif (!$underboss && $was) {
                Db::run('UPDATE gangs SET underboss_id = NULL WHERE id = ?', [$gang->id]);
                Gang::log($gang->id, 'settings', 'user-minus', "{$name} is geen onderbaas meer.");
                Player::event($targetId, 'user-minus', "Je bent geen onderbaas meer van {$gang->name}.");
            }
            Db::run('DELETE FROM gang_rights WHERE gang_id = ? AND user_id = ?', [$gang->id, $targetId]);
            $rights = $underboss ? [] : array_filter(array_map(GangRight::tryFrom(...), array_unique($permissions)));
            foreach ($rights as $right) {
                Db::run('INSERT INTO gang_rights (gang_id, user_id, permission) VALUES (?, ?, ?)', [$gang->id, $targetId, $right->value]);
            }
            $count = count($rights);

            return match (true) {
                $underboss => "{$name} is onderbaas en heeft alle rechten.",
                $count === 0 => "{$name} is een gewoon lid, zonder rechten.",
                $count === 1 => "{$name} heeft nu 1 recht: " . lcfirst(array_first($rights)->label()) . '.',
                default => "{$name} heeft nu {$count} rechten.",
            };
        });
    }

    public static function transfer(Player $actor, int $targetId): string
    {
        return Gang::act($actor, null, static function (Gang $gang) use ($actor, $targetId): string {
            $gang->leaderOnly($actor);
            $name = self::member($gang, $targetId);
            if ($targetId === $actor->id) {
                throw new GangRefusal('Je bent al de leider.');
            }
            Db::run('UPDATE gangs SET leader_id = ?, underboss_id = IF(underboss_id = ?, NULL, underboss_id) WHERE id = ?', [$targetId, $targetId, $gang->id]);
            Db::run('DELETE FROM gang_rights WHERE gang_id = ? AND user_id IN (?, ?)', [$gang->id, $targetId, $actor->id]);
            Gang::log($gang->id, 'settings', 'crown', "{$actor->name} heeft de leiding overgedragen aan {$name}.");
            $gang->tell('crown', "{$name} is nu de leider van {$gang->name}.", $actor->id);

            return "{$name} is nu de leider. Jij bent een gewoon lid.";
        });
    }

    private static function member(Gang $gang, int $id): string
    {
        return $gang->has($id)
            ? (string) Db::value('SELECT username FROM users WHERE id = ?', [$id])
            : throw new GangRefusal('Die speler zit niet in je bende.');
    }
}
