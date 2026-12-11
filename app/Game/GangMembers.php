<?php

/**
 * Bij een bende komen en weggaan: oprichten, solliciteren, verlaten en opheffen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class GangMembers
{
    /** Richt een bende op; de stichter wordt leider. */
    public static function found(Player $actor, string $name, string $tag, string $description): string
    {
        [$name, $tag] = GangLeadership::names($name, $tag);

        return Player::act($actor->id, static function (Player $player) use ($name, $tag, $description): string {
            $price = (int) config('bendes.price');
            if ($player->gangId !== null) {
                throw new GangRefusal('Je zit al in een bende.');
            }
            GangLeadership::free($name);
            if (!$player->pay($price)) {
                throw new GangRefusal('Een bende oprichten kost ' . cash($price) . '. Je hebt ' . cash($player->cash) . ' op zak.');
            }
            $id = Db::insert(
                'INSERT INTO gangs (name, tag, description, respect, capacity, leader_id, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
                [$name, $tag, mb_substr($description, 0, (int) config('bendes.description_max')), config('bendes.respect_start'), config('bendes.capacity_start'), $player->id],
            );
            self::join($player, $id);
            Gang::log($id, 'settings', 'flag', "{$player->name} heeft {$name} opgericht.");

            return "{$name} is opgericht voor " . cash($price) . '. Jij bent de leider.';
        });
    }

    public static function apply(Player $actor, int $gangId, string $motivation): string
    {
        return Gang::locked($gangId, static fn (Gang $gang): string => Player::act($actor->id, static function (Player $player) use ($gang, $motivation): string {
            if ($player->gangId !== null) {
                throw new GangRefusal('Je zit al in een bende. Verlaat die eerst.');
            }
            $mine = array_column(self::applicationsOf($player->id), 'gang_id');
            if (in_array($gang->id, $mine, true)) {
                throw new GangRefusal("Je hebt al gesolliciteerd bij {$gang->name}.");
            }
            $max = (int) config('bendes.max_applications');
            if (count($mine) >= $max) {
                throw new GangRefusal("Je mag maar {$max} sollicitaties tegelijk hebben. Trek er eerst een in.");
            }
            Db::run('INSERT INTO gang_applications (gang_id, user_id, motivation, created_at) VALUES (?, ?, ?, NOW())', [$gang->id, $player->id, mb_substr($motivation, 0, (int) config('bendes.motivation_max'))]);
            Gang::log($gang->id, 'members', 'user-plus', "{$player->name} wil bij de bende.");
            foreach ($gang->members() as $member) {
                if ($gang->isBoss($member['id']) || in_array(GangRight::Applications, $member['rights'], true)) {
                    Player::event($member['id'], 'user-plus', "{$player->name} heeft gesolliciteerd bij {$gang->name}.");
                }
            }

            return "Je sollicitatie ligt bij de leiding van {$gang->name}.";
        }));
    }

    public static function withdraw(Player $actor, int $applicationId): string
    {
        if (Db::run('DELETE FROM gang_applications WHERE id = ? AND user_id = ?', [$applicationId, $actor->id])->rowCount() === 0) {
            throw new GangRefusal('Die sollicitatie bestaat niet meer.');
        }

        return 'Je sollicitatie is ingetrokken.';
    }

    public static function accept(Player $actor, int $applicationId): string
    {
        return Gang::act($actor, GangRight::Applications, static function (Gang $gang) use ($actor, $applicationId): string {
            $application = self::application($gang, $applicationId);
            if ($gang->full()) {
                throw new GangRefusal("De bende zit vol ({$gang->size} van {$gang->capacity} plaatsen). Koop eerst een plaats bij.");
            }

            return Player::act($application['user_id'], static function (Player $player) use ($gang, $actor): string {
                if ($player->gangId !== null) {
                    throw new GangRefusal("{$player->name} zit al in een andere bende.");
                }
                self::join($player, $gang->id);
                Gang::log($gang->id, 'members', 'user-plus', "{$player->name} is nu lid, aangenomen door {$actor->name}.");
                Player::event($player->id, 'users', "Je bent aangenomen bij {$gang->name}.");

                return "{$player->name} is nu lid van {$gang->name}.";
            });
        });
    }

    public static function decline(Player $actor, int $applicationId): string
    {
        return Gang::act($actor, GangRight::Applications, static function (Gang $gang) use ($actor, $applicationId): string {
            $application = self::application($gang, $applicationId);
            Db::run('DELETE FROM gang_applications WHERE id = ?', [$applicationId]);
            Gang::log($gang->id, 'members', 'user-minus', "{$actor->name} heeft {$application['username']} geweigerd.");
            Player::event($application['user_id'], 'user-minus', "{$gang->name} heeft je sollicitatie geweigerd.");

            return "Je hebt {$application['username']} geweigerd.";
        });
    }

    public static function leave(Player $actor): string
    {
        return Gang::act($actor, null, static function (Gang $gang) use ($actor): string {
            if ($actor->id === $gang->leaderId) {
                if ($gang->size > 1) {
                    throw new GangRefusal('Jij bent de leider. Draag eerst de leiding over, of hef de bende op.');
                }

                return self::dissolve($gang, $actor);
            }
            $bill = Player::act($actor->id, static fn (Player $player): int => self::remove($gang, $player, false));
            Gang::log($gang->id, 'members', 'user-minus', "{$actor->name} heeft de bende verlaten.");

            return "Je zit niet meer in {$gang->name}." . ($bill > 0 ? ' Voor wat je niet kon teruggeven, betaalde je ' . cash($bill) . '.' : '');
        });
    }

    public static function kick(Player $actor, int $targetId): string
    {
        return Gang::act($actor, GangRight::Members, static function (Gang $gang) use ($actor, $targetId): string {
            if (!$gang->has($targetId)) {
                throw new GangRefusal('Die speler zit niet in je bende.');
            }
            if ($targetId === $actor->id) {
                throw new GangRefusal('Jezelf verwijderen kan niet. Je kan de bende wel verlaten.');
            }
            if ($gang->isBoss($targetId)) {
                throw new GangRefusal($targetId === $gang->leaderId ? 'De leider kan je niet verwijderen.' : 'Neem de onderbaas eerst zijn rol af.');
            }

            return Player::act($targetId, static function (Player $player) use ($gang, $actor): string {
                self::remove($gang, $player, true);
                Gang::log($gang->id, 'members', 'user-minus', "{$actor->name} heeft {$player->name} uit de bende gezet.");
                Player::event($player->id, 'user-minus', "{$actor->name} heeft je uit {$gang->name} gezet.");

                return "{$player->name} zit niet meer in de bende.";
            });
        });
    }

    public static function disband(Player $actor): string
    {
        return Gang::act($actor, null, static function (Gang $gang) use ($actor): string {
            $gang->leaderOnly($actor);

            return self::dissolve($gang, $actor);
        });
    }

    /** Een bende zonder respect valt uiteen; de kas en de wapenkamer zijn weg. */
    public static function collapse(Gang $gang): void
    {
        foreach (self::rivals($gang) as $rival) {
            Gang::log($rival->id, 'war', 'trophy', "{$gang->name} heeft geen respect meer over en is uiteengevallen. De oorlog is gewonnen.");
            $rival->tell('trophy', "Jullie hebben de oorlog gewonnen: {$gang->name} is uiteengevallen.");
        }
        foreach ($gang->memberIds() as $id) {
            Player::act($id, static function (Player $player) use ($gang): void {
                $player->gangId = $player->gangJoinedAt = null;
                Player::event($player->id, 'skull', "{$gang->name} heeft geen respect meer over en is uiteengevallen. Je zit niet meer in een bende.");
            });
        }
        Db::run('DELETE FROM gangs WHERE id = ?', [$gang->id]);
    }

    /** Geeft bendes zonder leider een nieuwe, en ruimt lege bendes op. */
    public static function repair(): void
    {
        $ids = array_column(Db::all('SELECT g.id FROM gangs g LEFT JOIN players p ON p.user_id = g.leader_id WHERE p.gang_id IS NULL OR p.gang_id <> g.id'), 'id');
        foreach ($ids as $id) {
            Gang::locked((int) $id, static function (Gang $gang): void {
                $leader = array_find($gang->members(), static fn (array $m): bool => $m['role'] === 'Leider');
                $heir = array_find($gang->members(), static fn (array $m): bool => $m['role'] === 'Onderbaas')
                    ?? array_reduce($gang->members(), static fn (?array $best, array $m): array => $best === null || $m['days'] > $best['days'] ? $m : $best);
                if ($leader !== null) {
                    return;
                }
                if ($heir === null) {
                    Db::run('DELETE FROM gangs WHERE id = ?', [$gang->id]);

                    return;
                }
                Db::run('UPDATE gangs SET leader_id = ?, underboss_id = IF(underboss_id = ?, NULL, underboss_id) WHERE id = ?', [$heir['id'], $heir['id'], $gang->id]);
                Gang::log($gang->id, 'settings', 'crown', "{$heir['name']} is de nieuwe leider.");
                Player::event($heir['id'], 'crown', "Je bent nu de leider van {$gang->name}.");
            });
        }
    }

    /** @return list<array{id: int, gang_id: int, name: string, created_at: string}> */
    public static function applicationsOf(int $userId): array
    {
        return array_map(
            static fn (array $r): array => ['id' => (int) $r['id'], 'gang_id' => (int) $r['gang_id']] + $r,
            Db::all('SELECT a.id, a.gang_id, a.created_at, g.name FROM gang_applications a JOIN gangs g ON g.id = a.gang_id WHERE a.user_id = ? ORDER BY a.id', [$userId]),
        );
    }

    /** @return list<array> Openstaande sollicitaties bij een bende. */
    public static function applicationsFor(int $gangId): array
    {
        return Db::all('SELECT a.id, a.motivation, a.created_at, u.username, u.avatar, p.level FROM gang_applications a JOIN users u ON u.id = a.user_id JOIN players p ON p.user_id = a.user_id WHERE a.gang_id = ? ORDER BY a.id', [$gangId]);
    }

    private static function application(Gang $gang, int $id): array
    {
        $row = Db::row('SELECT a.user_id, u.username FROM gang_applications a JOIN users u ON u.id = a.user_id WHERE a.id = ? AND a.gang_id = ?', [$id, $gang->id])
            ?? throw new GangRefusal('Die sollicitatie bestaat niet meer.');

        return ['user_id' => (int) $row['user_id'], 'username' => $row['username']];
    }

    private static function join(Player $player, int $gangId): void
    {
        $player->gangId = $gangId;
        $player->gangJoinedAt = date('Y-m-d H:i:s');
        Db::run('DELETE FROM gang_applications WHERE user_id = ?', [$player->id]);
        Db::run('DELETE FROM gang_rights WHERE user_id = ?', [$player->id]);
    }

    /** Haalt een lid uit de bende; geleende voorwerpen gaan terug. Geeft de betaalde vergoeding. */
    private static function remove(Gang $gang, Player $player, bool $force): int
    {
        $bill = GangArmory::settle($gang, $player, $force);
        Db::run('UPDATE gangs SET underboss_id = NULL WHERE id = ? AND underboss_id = ?', [$gang->id, $player->id]);
        Db::run('DELETE FROM gang_rights WHERE gang_id = ? AND user_id = ?', [$gang->id, $player->id]);
        $player->gangId = $player->gangJoinedAt = null;

        return $bill;
    }

    /** Heft de bende op: de kas wordt verdeeld, de wapenkamer gaat naar de leider. */
    private static function dissolve(Gang $gang, Player $leader): string
    {
        foreach (self::rivals($gang) as $rival) {
            Gang::log($rival->id, 'war', 'flag', "{$gang->name} is opgeheven. De oorlog is voorbij.");
            $rival->tell('flag', "{$gang->name} is opgeheven. Jullie oorlog is voorbij.");
        }
        $items = Db::all('SELECT item_id, quantity FROM gang_items WHERE gang_id = ?', [$gang->id]);
        $ids = $gang->memberIds();
        [$cash, $crystals] = [intdiv($gang->cash, count($ids)), intdiv($gang->crystals, count($ids))];
        $got = GangVault::text($gang->cash - $cash * (count($ids) - 1), $gang->crystals - $crystals * (count($ids) - 1));
        foreach ($ids as $id) {
            Player::act($id, static function (Player $player) use ($gang, $leader, $ids, $cash, $crystals): void {
                $isLeader = $player->id === $leader->id;
                $player->cash += $cash + ($isLeader ? $gang->cash - $cash * count($ids) : 0);
                $player->crystals += $crystals + ($isLeader ? $gang->crystals - $crystals * count($ids) : 0);
                $player->gangId = $player->gangJoinedAt = null;
                if (!$isLeader) {
                    $share = GangVault::text($cash, $crystals);
                    Player::event($player->id, 'flag', "{$leader->name} heeft {$gang->name} opgeheven." . ($share === '' ? '' : " Je deel uit de kas: {$share}."));
                }
            });
        }
        foreach ($items as $item) {
            Inventory::add($leader->id, (int) $item['item_id'], (int) $item['quantity']);
        }
        Db::run('DELETE FROM gangs WHERE id = ?', [$gang->id]);

        return "{$gang->name} is opgeheven." . ($got === '' ? '' : " Je deel uit de kas: {$got}.") . ($items === [] ? '' : ' De wapenkamer is nu van jou.');
    }

    /** @return list<Gang> Bendes waarmee deze bende in oorlog is. */
    private static function rivals(Gang $gang): array
    {
        return Gang::where('g.id IN (SELECT IF(attacker_id = ?, defender_id, attacker_id) FROM gang_wars WHERE ? IN (attacker_id, defender_id))', [$gang->id, $gang->id]);
    }
}
