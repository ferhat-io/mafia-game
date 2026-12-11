<?php

/**
 * Startpagina: de voorpagina voor gasten, het overzicht voor spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, View};
use App\Game\{Crime, Player, World};

final class HomeController
{
    public function index(): void
    {
        $player = Auth::player();
        $player === null
            ? View::page('front', ['title' => 'Online maffiaspel', 'counts' => World::counts()], 'bare')
            : View::page('home', self::data($player));
    }

    private static function data(Player $player): array
    {
        $open = array_filter(Crime::all(), static fn (Crime $c): bool => $c->locked($player) === null);
        // Beste klus: de hoogste opbrengst waarvan je meestal slaagt, anders de grootste kans.
        $worth = static fn (Crime $c): array => [$c->chance($player) >= 40 ? $c->chance($player) * $c->cash : 0, $c->chance($player)];
        usort($open, static fn (Crime $a, Crime $b): int => $worth($b) <=> $worth($a));

        return [
            'title' => 'Home',
            'counts' => World::counts(),
            'openCrimes' => count($open),
            'bestCrime' => array_first($open),
            'record' => Db::row("SELECT COUNT(*) AS total, COALESCE(SUM(outcome = 'success'), 0) AS won, COALESCE(SUM(cash), 0) AS cash FROM crime_attempts WHERE user_id = ?", [$player->id]),
            'skills' => array_map(static fn (array $s): array => [...$s, $player->{$s[2]}, $player->rank($s[2])], [
                ['Kracht', 'dumbbell', 'strength'],
                ['Snelheid', 'zap', 'agility'],
                ['Verdediging', 'shield', 'guardSkill'],
                ['Werkkracht', 'hammer', 'labour'],
                ['IQ', 'brain', 'iq'],
                ['Roofkunst', 'hand-coins', 'robSkill'],
            ]),
            'top' => World::top(),
            'news' => World::news(),
            'events' => World::events($player->id),
        ];
    }
}
