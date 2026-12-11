<?php

/**
 * De krant: lezen, adverteren en artikels plaatsen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Pager, View};
use App\Game\{Markup, Newspaper, Player};

final class NewspaperController
{
    public function index(): void
    {
        $pager = new Pager(Newspaper::countArticles(), 5);
        View::page('gemeenschap/krant', [
            'title' => 'Krant',
            'articles' => Newspaper::articles($pager->limit()),
            'pager' => $pager,
            'ads' => Newspaper::ads(),
            'report' => Newspaper::policeReport(),
        ]);
    }

    public function article(string $id): void
    {
        $article = Newspaper::article((int) $id) ?? flash_to('/krant', 'info', 'Dit artikel bestaat niet meer.');
        View::page('gemeenschap/krant-artikel', ['title' => $article['title'], 'article' => $article]);
    }

    public function publish(): void
    {
        $result = Newspaper::publish(Auth::player()->id, Markup::clean(str_replace("\n", ' ', input('title')), 120), Markup::clean(input('body'), 8000), input('image'));
        if (is_string($result)) {
            Flash::keepInput('title', 'body', 'image');
            flash_to('/krant#crew', 'info', $result . '.');
        }
        flash_to("/krant/artikel/{$result}", 'good', 'Het artikel staat in de krant.');
    }

    public function removeArticle(string $id): void
    {
        Newspaper::removeArticle((int) $id);
        flash_to('/krant', 'good', 'Het artikel is weg uit de krant.');
    }

    public function advertise(): void
    {
        View::page('gemeenschap/krant-adverteren', ['title' => 'Adverteren', 'locked' => Newspaper::adLocked(Auth::player())]);
    }

    public function placeAd(): void
    {
        $title = Markup::clean(str_replace("\n", ' ', input('title')), 60);
        $body = Markup::clean(input('body'), 400);
        $error = Player::act(Auth::player()->id, static fn (Player $p): ?string => Newspaper::placeAd($p, $title, $body));
        if ($error !== null) {
            Flash::keepInput('title', 'body');
            flash_to('/krant/adverteren', 'info', 'Je advertentie is niet geplaatst: ' . lcfirst($error) . '.');
        }
        flash_to('/krant#zoekertjes', 'good', 'Je advertentie staat in de krant. Je betaalde ' . cash(config('gemeenschap.ad_price')) . '.');
    }

    public function removeAd(string $id): void
    {
        $done = Newspaper::removeAd(Auth::player(), (int) $id);
        flash_to('/krant#zoekertjes', $done ? 'good' : 'info', $done ? 'De advertentie is weg uit de krant.' : 'Deze advertentie kan je niet weghalen.');
    }
}
