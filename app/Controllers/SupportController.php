<?php

/**
 * Contactformulier en het meldpunt voor spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, Flash, View};
use App\Game\{CrewDesk, Markup};

final class SupportController
{
    public function contact(): void
    {
        $player = Auth::player();
        View::page('gemeenschap/contact', [
            'title' => 'Contact',
            'name' => $player?->name ?? '',
            'email' => $player === null ? '' : (string) Db::value('SELECT email FROM users WHERE id = ?', [$player->id]),
        ]);
    }

    public function send(): void
    {
        // Een robot vult ook het verborgen veld in: die krijgt een bedankje en meer niet.
        $error = input('website') !== '' ? null : CrewDesk::contact(
            Auth::player()?->id,
            Markup::clean(str_replace("\n", ' ', input('name')), 60),
            strtolower(input('email')),
            Markup::clean(str_replace("\n", ' ', input('subject')), 120),
            Markup::clean(input('body'), 3000),
            $_SERVER['REMOTE_ADDR'] ?? '',
        );
        if ($error !== null) {
            Flash::keepInput('name', 'email', 'subject', 'body');
            flash_to('/contact', 'info', $error . '.');
        }
        flash_to('/contact', 'good', 'Je bericht is verstuurd. De crew antwoordt via e-mail.');
    }

    public function reportForm(): void
    {
        $player = Auth::player();
        $name = is_string($_GET['naam'] ?? null) ? mb_scrub($_GET['naam']) : '';
        View::page('gemeenschap/meldpunt', [
            'title' => 'Meldpunt',
            'name' => $name,
            'post' => CrewDesk::reportedPost($player, (int) ($_GET['bericht'] ?? 0), $name),
            'reports' => CrewDesk::reportsBy($player->id),
        ]);
    }

    public function report(): void
    {
        $name = Markup::clean(input('name'), 20);
        $post = (int) input('post');
        $error = CrewDesk::report(Auth::player(), $name, Markup::clean(input('body'), 3000), $post);
        if ($error !== null) {
            Flash::keepInput('body');
            flash_to('/meldpunt?' . http_build_query(['naam' => $name] + ($post > 0 ? ['bericht' => $post] : [])), 'info', $error . '.');
        }
        flash_to('/meldpunt', 'good', 'Je melding is bij de crew. Bedankt om het spel eerlijk te houden.');
    }
}
