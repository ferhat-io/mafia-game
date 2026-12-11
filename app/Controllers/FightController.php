<?php

/**
 * Spelers aanvallen en het verslag van een gevecht.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Hooks, View};
use App\Game\{Combat, Fight, Fighter, Finish, Player, Target};

final class FightController
{
    public function index(): void
    {
        $player = Auth::player();
        [$targets, $pager] = Target::inCity($player);
        // Wie je nu kan pakken, staat bovenaan.
        usort($targets, static fn (Target $a, Target $b): int => ($a->attackLock($player) !== null) <=> ($b->attackLock($player) !== null));
        View::page('straat/aanvallen', [
            'title' => 'Aanvallen',
            'targets' => $targets,
            'pager' => $pager,
            'pending' => Fight::pending($player->id),
            'cost' => Fight::energyCost($player),
            'me' => Fighter::fromPlayer($player),
            'recent' => Fight::recent($player->id),
        ]);
    }

    public function show(string $name): void
    {
        $player = Auth::player();
        $target = $this->target($name, $player);
        $them = Player::load($target->id);
        $me = Fighter::fromPlayer($player);
        View::page('straat/doelwit', [
            'title' => $target->name,
            'target' => $target,
            'lock' => $target->attackLock($player),
            'me' => $me,
            'estimate' => Combat::estimate($me, Fighter::fromPlayer($them)),
            'cost' => Fight::energyCost($player),
            'pending' => Fight::pending($player->id),
            'protected' => Target::named($player->name, $player)->newbieSeconds,
        ]);
    }

    public function attack(string $name): void
    {
        $player = Auth::player();
        $target = $this->target($name, $player);
        if ($target->id === $player->id) {
            flash_to('/aanvallen', 'info', 'Jezelf aanvallen heeft weinig zin.');
        }

        $fight = Player::actBoth($player->id, $target->id, static function (Player $me, Player $them): ?array {
            $lock = Target::locked($them->id, $me)->attackLock($me);
            if ($lock === null && Fight::pending($me->id) !== null) {
                $lock = 'Kies eerst wat je met je vorige tegenstander doet';
            }
            if ($lock !== null) {
                Flash::add('info', "{$them->name} aanvallen kan nu niet: " . lcfirst($lock) . '.');

                return null;
            }

            return Fight::attack($me, $them);
        });

        if ($fight === null) {
            redirect('/aanvallen/' . rawurlencode($target->name));
        }
        if ($fight['winner'] !== null) {
            Hooks::fire('fight.won', $fight['winner'], $fight['loser']);
        }
        redirect("/gevecht/{$fight['id']}");
    }

    public function report(string $id): void
    {
        $player = Auth::player();
        $fight = Fight::find((int) $id);
        if ($fight === null || (!in_array($player->id, [(int) $fight['attacker_id'], (int) $fight['defender_id']], true) && !$player->role->isStaff())) {
            $this->missing();
        }
        $pending = Fight::pending($player->id);
        View::page('straat/verslag', [
            'title' => 'Gevecht',
            'fight' => $fight,
            'report' => json_decode($fight['report'], true),
            // Vanuit wie we kijken: 0 is de aanvaller, 1 de verdediger.
            'side' => $player->id === (int) $fight['defender_id'] ? 1 : 0,
            'choices' => $pending !== null && (int) $pending['id'] === (int) $fight['id'] ? Finish::cases() : [],
            'pending' => $pending,
        ]);
    }

    public function finish(string $id): void
    {
        $finish = Finish::tryFrom(input('keuze'));
        $pending = Fight::pending(Auth::player()->id);
        if ($finish === null || $pending === null || (int) $pending['id'] !== (int) $id) {
            flash_to('/aanvallen', 'info', 'Je was te laat. Je tegenstander is al weg.');
        }

        Player::actBoth(Auth::player()->id, (int) $pending['defender_id'], static function (Player $me, Player $loser) use ($id, $finish): void {
            if ((int) (Fight::pending($me->id)['id'] ?? 0) !== (int) $id) {
                Flash::add('info', 'Je hebt al gekozen.');
            } elseif ($loser->hospitalSeconds === 0 && $finish !== Finish::Leave) {
                Flash::add('info', "{$loser->name} is al ontslagen uit het ziekenhuis. Je kan alleen nog voor achterlaten kiezen.");
            } else {
                Flash::add('good', Fight::finish($me, $loser, (int) $id, $finish));
            }
        });
        redirect("/gevecht/{$id}");
    }

    private function target(string $name, Player $player): Target
    {
        return Target::named($name, $player) ?? $this->missing();
    }

    private function missing(): never
    {
        http_response_code(404);
        View::page('not-found', ['title' => 'Niet gevonden']);
        exit;
    }
}
