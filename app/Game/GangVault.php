<?php

/**
 * De kas van een bende: storten, uitbetalen en verdelen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class GangVault
{
    public static function donate(Player $actor, int $cash, int $crystals): string
    {
        self::some($cash, $crystals);

        return Gang::act($actor, null, static fn (Gang $gang): string => Player::act($actor->id, static function (Player $player) use ($gang, $cash, $crystals): string {
            if ($crystals > $player->crystals) {
                throw new GangRefusal('Je hebt maar ' . self::text(0, $player->crystals, '0 kristallen') . '.');
            }
            if (!$player->pay($cash)) {
                throw new GangRefusal('Je hebt maar ' . cash($player->cash) . ' op zak.');
            }
            $player->crystals -= $crystals;
            self::add($gang->id, $cash, $crystals);
            Gang::log($gang->id, 'vault', 'hand-coins', "{$player->name} stortte " . self::text($cash, $crystals) . ' in de kas.');

            return 'Je stort ' . self::text($cash, $crystals) . " in de kas van {$gang->name}.";
        }));
    }

    public static function payOut(Player $actor, int $targetId, int $cash, int $crystals): string
    {
        self::some($cash, $crystals);

        return Gang::act($actor, GangRight::Vault, static function (Gang $gang) use ($actor, $targetId, $cash, $crystals): string {
            if (!$gang->has($targetId)) {
                throw new GangRefusal('Uitbetalen kan alleen aan een lid van je bende.');
            }
            self::take($gang, $cash, $crystals);

            return Player::act($targetId, static function (Player $player) use ($gang, $actor, $cash, $crystals): string {
                $player->cash += $cash;
                $player->crystals += $crystals;
                $text = self::text($cash, $crystals);
                Gang::log($gang->id, 'vault', 'banknote', "{$actor->name} betaalde {$text} aan {$player->name}.");
                if ($player->id !== $actor->id) {
                    Player::event($player->id, 'banknote', "{$actor->name} gaf je {$text} uit de kas van {$gang->name}.");
                }

                return ($player->id === $actor->id ? 'Je nam ' : "{$player->name} kreeg ") . "{$text} uit de kas.";
            });
        });
    }

    /** Geeft elk lid hetzelfde bedrag. */
    public static function share(Player $actor, int $cash, int $crystals): string
    {
        self::some($cash, $crystals);

        return Gang::act($actor, GangRight::Vault, static function (Gang $gang) use ($actor, $cash, $crystals): string {
            $ids = $gang->memberIds();
            self::take($gang, $cash * count($ids), $crystals * count($ids));
            $text = self::text($cash, $crystals);
            foreach ($ids as $id) {
                Player::act($id, static function (Player $player) use ($gang, $actor, $cash, $crystals, $text): void {
                    $player->cash += $cash;
                    $player->crystals += $crystals;
                    if ($player->id !== $actor->id) {
                        Player::event($player->id, 'banknote', "{$actor->name} verdeelde de kas van {$gang->name}. Jij kreeg {$text}.");
                    }
                });
            }
            Gang::log($gang->id, 'vault', 'banknote', "{$actor->name} gaf elk lid {$text} uit de kas.");

            return "Elk lid kreeg {$text}. Samen is dat " . self::text($cash * count($ids), $crystals * count($ids)) . '.';
        });
    }

    public static function add(int $gangId, int $cash, int $crystals = 0): void
    {
        Db::run('UPDATE gangs SET cash = cash + ?, crystals = crystals + ? WHERE id = ?', [$cash, $crystals, $gangId]);
    }

    /** "$5.000 en 3 kristallen", of $none als er niets is. */
    public static function text(int $cash, int $crystals, string $none = ''): string
    {
        $parts = [];
        if ($cash > 0) {
            $parts[] = cash($cash);
        }
        if ($crystals > 0) {
            $parts[] = $crystals === 1 ? '1 kristal' : num($crystals) . ' kristallen';
        }

        return $parts === [] ? $none : implode(' en ', $parts);
    }

    private static function take(Gang $gang, int $cash, int $crystals): void
    {
        if ($cash > $gang->cash || $crystals > $gang->crystals) {
            throw new GangRefusal('Dat is meer dan er in de kas zit: ' . self::text($cash, $crystals) . ' gevraagd, ' . self::text($gang->cash, $gang->crystals, 'niets') . ' in de kas.');
        }
        Db::run('UPDATE gangs SET cash = cash - ?, crystals = crystals - ? WHERE id = ?', [$cash, $crystals, $gang->id]);
    }

    private static function some(int $cash, int $crystals): void
    {
        if ($cash < 1 && $crystals < 1) {
            throw new GangRefusal('Vul een bedrag of een aantal kristallen in.');
        }
    }
}
