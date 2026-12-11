<?php

/**
 * Opleidingen bekijken en beginnen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Game\{Player, School};

final class SchoolController
{
    use RunsRule;

    public function index(): void
    {
        $player = Auth::player();
        if ($player->courseUntil !== null && strtotime($player->courseUntil) <= time()) {
            $player = Player::act($player->id, static function (Player $p): Player {
                School::finish($p);

                return $p;
            });
        }
        View::page('werk/school', [
            'title' => 'School',
            'player' => $player,
            'courses' => School::all(),
            'current' => $player->courseId === null ? null : School::find($player->courseId),
            'completed' => School::completed($player->id),
        ]);
    }

    public function start(string $id): void
    {
        $course = School::find((int) $id);
        $course === null ? redirect('/school') : $this->run($course->start(...), '/school');
    }
}
